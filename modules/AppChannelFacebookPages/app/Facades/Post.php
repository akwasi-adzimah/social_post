<?php

namespace Modules\AppChannelFacebookPages\Facades;

use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\DB;
use JanuSoftware\Facebook\Facebook;
use Media;

class Post extends Facade
{
    protected static function getFacadeAccessor()
    {
        return ex_str(__NAMESPACE__);
    }

    /**
     * Validate post data for Facebook-specific requirements.
     */
    public static function validator($post)
    {
        $errors = [];
        $data = json_decode($post->data, false);
        $medias = $data->medias ?? [];
        $options = $data->options ?? null;

        if ($options && ($options->fb_type ?? null) === 'reels') {
            if (empty($medias) || !Media::isVideo($medias[0])) {
                $errors[] = __("Facebook Reels only supports posting videos (3–90 seconds).");
            }
        }

        if ($options && ($options->fb_type ?? null) === 'stories') {
            if (empty($medias)) {
                $errors[] = __("Facebook Stories require image or video.");
            }

            if (count($medias) > 1) {
                $errors[] = __("Facebook Stories support only one media.");
            }
        }

        return $errors;
    }

    /**
     * Main post entry point.
     */
    public static function post($post)
    {
        $FB = new Facebook([
            'app_id'              => get_option("facebook_app_id", ""),
            'app_secret'          => get_option("facebook_app_secret", ""),
            'default_graph_version' => get_option("facebook_graph_version", "v21.0"),
        ]);

        $data = json_decode($post->data);
        $medias = $data->medias ?? [];
        $endpoint = "/" . $post->account->pid . "/";
        $caption = spintax($data->caption ?? '');
        $postType = $data->options->fb_type ?? "default";

        try {
            if ($post->account->login_type != 1) {
                return [
                    "status" => 0,
                    "message" => __("Unsupported account login type"),
                    "type" => $post->type,
                ];
            }

            return match ($postType) {
                'reels'   => self::handleReels($FB, $post, $data, $medias, $endpoint, $caption),
                'stories' => self::handleStories($FB, $post, $data, $medias, $endpoint, $caption),
                default   => self::handleDefault($FB, $post, $data, $medias, $endpoint, $caption),
            };
        } catch (\Exception $e) {
            if ($e->getCode() == 190) {
                DB::table("accounts")
                    ->where("id", $post->account->id)
                    ->update(["status" => 0]);
            }

            $response = method_exists($e, 'getResponseData') ? $e->getResponseData() : null;
            if (is_array($response['error'] ?? null)) {
                $fbErr = $response['error'];
                $msg = $fbErr['error_user_msg'] ?? $fbErr['message'] ?? $e->getMessage();
                $title = $fbErr['error_user_title'] ?? null;

                return [
                    "status" => 0,
                    "message" => $title ? "$title: $msg" : $msg,
                    "type" => $post->type,
                ];
            }

            return [
                "status" => 0,
                "message" => $e->getMessage(),
                "type" => $post->type,
            ];
        }
    }

    protected static function handleStories($FB, $post, $data, $medias, $endpoint, $caption)
    {
        if (empty($medias)) {
            return [
                "status" => 0,
                "message" => __("Story requires a photo or video."),
                "type" => $post->type,
            ];
        }

        $pageId = $post->account->pid;
        $token  = $post->account->token;
        $media  = $medias[0];
        $mediaUrl = Media::url($media);
        $storyPostId = null;

        try {
            /*
            |--------------------------------------------------------------------------
            | XỬ LÝ PHOTO STORY
            |--------------------------------------------------------------------------
            */
            if (Media::isImg($media)) {
                // Bước 1: Upload ảnh dưới dạng chưa công khai (unpublished)
                $upload = $FB->post("/{$pageId}/photos", [
                    'url' => $mediaUrl,
                    'published' => false,
                ], $token)->getDecodedBody();

                if (empty($upload['id'])) {
                    throw new \Exception("Photo upload failed: ID not returned.");
                }

                // Bước 2: Publish vào Story
                $publish = $FB->post("/{$pageId}/photo_stories", [
                    'photo_id' => $upload['id'],
                ], $token)->getDecodedBody();

                if (empty($publish['success'])) {
                    throw new \Exception("Photo story publish failed.");
                }

                $storyPostId = $publish['post_id'] ?? $publish['id'] ?? null;
            }

            /*
            |--------------------------------------------------------------------------
            | XỬ LÝ VIDEO STORY
            |--------------------------------------------------------------------------
            */
            elseif (Media::isVideo($media)) {
                // Bước 1: Khởi tạo phiên upload
                $start = $FB->post("/{$pageId}/video_stories", [
                    'upload_phase' => 'start',
                ], $token)->getDecodedBody();

                if (empty($start['video_id']) || empty($start['upload_url'])) {
                    throw new \Exception("Video story session init failed.");
                }

                $videoId   = $start['video_id'];
                $uploadUrl = $start['upload_url'];

                // Bước 2: Upload file qua rupload (Sử dụng cURL chuẩn Facebook)
                $ch = curl_init($uploadUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Authorization: OAuth ' . $token,
                    'file_url: ' . $mediaUrl
                ]);
                // Body để trống vì đã truyền file_url qua header
                curl_setopt($ch, CURLOPT_POSTFIELDS, ""); 
                
                $uploadResponse = curl_exec($ch);
                $curlError = curl_error($ch);
                curl_close($ch);

                if ($curlError) {
                    throw new \Exception("cURL Error: " . $curlError);
                }

                $uploadResult = json_decode($uploadResponse, true);
                if (empty($uploadResult['success'])) {
                    throw new \Exception("Video upload failed: " . ($uploadResponse ?: "Unknown error"));
                }

                // Bước 3: Hoàn tất (Finish)
                $finish = $FB->post("/{$pageId}/video_stories", [
                    'video_id'     => $videoId,
                    'upload_phase' => 'finish',
                ], $token)->getDecodedBody();

                if (empty($finish['success'])) {
                    throw new \Exception("Video story finish phase failed.");
                }

                $storyPostId = $finish['post_id'] ?? $finish['id'] ?? $videoId;

                // Chờ video xử lý xong (Optional nhưng nên có)
                self::waitForVideoProcessing($FB, $videoId, $token);
            }

            else {
                throw new \Exception("Unsupported media type for story.");
            }

            /*
            |--------------------------------------------------------------------------
            | LẤY URL STORY (NẾU CẦN)
            |--------------------------------------------------------------------------
            */
            $finalUrl = null;
            if ($storyPostId) {
                // Đợi 2s để Facebook index story
                sleep(2);
                try {
                    $stories = $FB->get("/{$pageId}/stories", $token)->getDecodedBody();
                    foreach ($stories['data'] ?? [] as $s) {
                        if (($s['post_id'] ?? '') == $storyPostId || ($s['id'] ?? '') == $storyPostId) {
                            $finalUrl = $s['url'] ?? null;
                            break;
                        }
                    }
                } catch (\Exception $ex) {
                    // Không lấy được URL cũng không sao, đã post thành công
                }
            }

            return [
                "status"  => 1,
                "message" => __("Story published successfully."),
                "id"      => $storyPostId,
                "url"     => $finalUrl ?: "https://www.facebook.com/{$pageId}/stories",
                "type"    => "stories",
            ];

        } catch (\Exception $e) {
            return [
                "status"  => 0,
                "message" => "Story Error: " . $e->getMessage(),
                "type"    => "stories",
            ];
        }
    }

    protected static function waitForVideoProcessing($FB, $videoId, $token)
    {
        $attempts = 0;
        $maxAttempts = 15;

        while ($attempts < $maxAttempts) {

            $status = $FB->get("/{$videoId}?fields=status", $token)
                ->getDecodedBody();

            $videoStatus = $status['status']['video_status'] ?? null;

            if ($videoStatus === 'ready') {
                return true;
            }

            if ($videoStatus === 'error') {
                return false;
            }

            sleep(2);
            $attempts++;
        }

        return false;
    }

    /**
     * Handle Facebook Reels posts.
     */
    protected static function handleReels($FB, $post, $data, $medias, $endpoint, $caption)
    {
        if (empty($medias) || !Media::isVideo($medias[0])) {
            return [
                "status" => 0,
                "message" => __("Facebook Reels only support video posts."),
                "type" => $post->type,
            ];
        }

        $token = $post->account->token;
        $pageId = $post->account->pid;

        try {
            // Bước 1: Khởi tạo phiên Upload Reels
            $response = $FB->post("/{$pageId}/video_reels", [
                'upload_phase' => 'start',
            ], $token)->getDecodedBody();

            if (empty($response['video_id'])) {
                throw new \Exception(__("Could not create upload session for Reels."));
            }

            return self::completeReelsUpload($FB, $post, $response, $caption, Media::url($medias[0]), $pageId);

        } catch (\Exception $e) {
            return [
                "status" => 0,
                "message" => "Reels Error: " . $e->getMessage(),
                "type" => "reels",
            ];
        }
    }

    /**
     * Complete the upload for a Reels video.
     */
    protected static function completeReelsUpload($FB, $post, $uploadSession, $caption, $mediaUrl, $pageId)
    {
        $videoId = $uploadSession['video_id'];
        $token = $post->account->token;

        try {
            /* | STEP 2: UPLOAD (Sử dụng rupload.facebook.com) 
            |--------------------------------------------------------------------------
            */
            $uploadUrl = "https://rupload.facebook.com/video-upload/v21.0/{$videoId}";
            
            $ch = curl_init($uploadUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: OAuth ' . $token,
                'file_url: ' . $mediaUrl // Tải từ CDN/Server public
            ]);
            
            $uploadResponse = curl_exec($ch);
            $uploadResult = json_decode($uploadResponse, true);
            curl_close($ch);

            if (empty($uploadResult['success'])) {
                throw new \Exception("Upload failed: " . ($uploadResponse ?: "Unknown error"));
            }

            /* | STEP 3: PUBLISH (Sử dụng graph.facebook.com)
            |--------------------------------------------------------------------------
            */
            // Meta yêu cầu tham số video_state=PUBLISHED để công khai reel
            $finish = $FB->post("/{$pageId}/video_reels", [
                'video_id'     => $videoId,
                'upload_phase' => 'finish',
                'video_state'  => 'PUBLISHED', 
                'description'  => $caption, // Tài liệu dùng 'description'
            ], $token)->getDecodedBody();

            if (!empty($finish['success'])) {
                return [
                    "status" => 1,
                    "message" => __("Success"),
                    "id" => $videoId,
                    "url" => "https://www.facebook.com/reel/$videoId",
                    "type" => "reels",
                ];
            }

            throw new \Exception("Publish phase failed.");

        } catch (\Exception $e) {
            return [
                "status" => 0,
                "message" => "Reels Error: " . $e->getMessage(),
                "type" => "reels",
            ];
        }
    }

    /**
     * Handle default Facebook post types (media, link, text).
     */
    protected static function handleDefault($FB, $post, $data, $medias, $endpoint, $caption)
    {
        [$endpoint, $params] = self::handleDefaultPost($FB, $post, $data, $medias, $caption, $endpoint);

        if (empty($endpoint) || !is_string($endpoint)) {
            return [
                "status" => 0,
                "message" => __("Media not found or unsupported media type."),
                "type" => $post->type,
            ];
        }

        $response = $FB->post($endpoint, $params, $post->account->token)->getDecodedBody();
        $postId = $response['id'] ?? null;

        return [
            "status" => 1,
            "message" => __("Success"),
            "id" => $postId,
            "url" => $postId ? "https://fb.com/$postId" : null,
            "type" => $post->type,
        ];
    }

    /**
     * Map post type to Facebook endpoint/parameters.
     */
    protected static function handleDefaultPost($FB, $post, $data, $medias, $caption, $endpoint)
    {
        $params = [];
        switch ($post->type) {
            case 'media':
                return self::handleMediaPost($FB, $post, $medias, $caption, $endpoint);
            case 'link':
                return [$endpoint . "feed", [
                    'message' => $caption,
                    'link'    => $data->link,
                ]];
            case 'text':
                return [$endpoint . "feed", [
                    'message' => $caption,
                ]];
            default:
                return [null, []];
        }
    }

    /**
     * Handle media uploads for single/multiple images or videos.
     */
    protected static function handleMediaPost($FB, $post, $medias, $caption, $endpoint)
    {
        if (count($medias) === 1) {
            $media = $medias[0];
            if (Media::isImg($media)) {
                return [$endpoint . "photos", [
                    'message' => $caption,
                    'url' => Media::url($media),
                ]];
            }
            if (Media::isVideo($media)) {
                return [$endpoint . "videos", [
                    'description' => $caption,
                    'file_url' => Media::url($media),
                ]];
            }
            return [null, []];
        }

        // Multiple images
        $mediaIds = [];
        $count = 0;
        foreach ($medias as $media) {
            if (Media::isImg($media)) {
                $upload = $FB->post($endpoint . 'photos', [
                    'url' => Media::url($media),
                    'published' => false,
                ], $post->account->token)->getDecodedBody();
                if (!empty($upload['id'])) {
                    $mediaIds['attached_media[' . $count . ']'] = '{"media_fbid":"' . $upload['id'] . '"}';
                    $count++;
                }
            }
        }
        $params = ['message' => $caption] + $mediaIds;
        return [$endpoint . "feed", $params];
    }
}
