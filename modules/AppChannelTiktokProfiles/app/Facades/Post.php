<?php
namespace Modules\AppChannelTiktokProfiles\Facades;

use Illuminate\Support\Facades\Facade;
use Modules\AppChannels\Models\Accounts;
use Media;
use gimucco\TikTokLoginKit\Connector;
use gimucco\TikTokLoginKit\response\PublishStatus;
use gimucco\TikTokLoginKit\uploads\VideoFromUrl;
use gimucco\TikTokLoginKit\uploads\ImagesFromUrls;
use getID3;

class Post extends Facade
{
    protected static $tiktok;

    protected static function getFacadeAccessor()
    {
        return ex_str(__NAMESPACE__);
    }

    protected static function initTikTok($account)
    {
        $app_id = get_option("tiktok_app_id", "");
        $app_secret = get_option("tiktok_app_secret", "");
        $callback_url = module_url();

        self::$tiktok = new Connector($app_id, $app_secret, $callback_url);

        if ($account && $account->token) {
            $token = json_decode($account->token, true);
            if (!empty($token['access_token'])) {
                self::$tiktok->setToken($token['access_token']);
            }
        }
    }

    protected static function getAccount($post)
    {
        if (!empty($post->account)) {
            return $post->account;
        }

        if (!empty($post->account_id)) {
            return Accounts::find($post->account_id);
        }

        return null;
    }

    protected static function ensureAccessToken($account)
    {
        $token = json_decode($account->token, true) ?: [];

        if (empty($token['access_token'])) {
            throw new \Exception(__("Missing TikTok access token."));
        }

        self::$tiktok->setToken($token['access_token']);
        $probe = self::$tiktok->getCreatorQueryInfo();

        if (empty($probe->error) || ($probe->error->code ?? null) !== 'access_token_invalid') {
            return $probe;
        }

        if (empty($token['refresh_token'])) {
            throw new \Exception(__("TikTok access token is invalid and no refresh token is available. Please reconnect this account."));
        }

        $refreshed = self::$tiktok->refreshToken($token['refresh_token']);
        if (!$refreshed || !$refreshed->getAccessToken()) {
            throw new \Exception(__("TikTok access token refresh failed. Please reconnect this account."));
        }

        $token = [
            'access_token' => $refreshed->getAccessToken(),
            'refresh_token' => $refreshed->getRefreshToken(),
            'expires_in' => $refreshed->getExpiresIn(),
            'refresh_expires_in' => $refreshed->getRefreshExpiresIn(),
            'scope' => implode(',', $refreshed->getScope()),
            'token_type' => $refreshed->getTokenType(),
        ];

        Accounts::where('id', $account->id)->update([
            'token' => json_encode($token, JSON_UNESCAPED_UNICODE),
        ]);

        self::$tiktok->setToken($token['access_token']);
        $probe = self::$tiktok->getCreatorQueryInfo();

        if (!empty($probe->error)) {
            throw new \Exception(__("TikTok access token is invalid. Please reconnect this account."));
        }

        return $probe;
    }

    protected static function getCreatorInfo($account)
    {
        self::initTikTok($account);

        if (!self::$tiktok) {
            throw new \Exception(__("TikTok connection could not be initialized."));
        }

        $rawQuery = self::ensureAccessToken($account);
        $query = self::$tiktok->getCreatorQuery();
        $data = $rawQuery->data ?? null;

        if (!$query) {
            throw new \Exception(__("TikTok creator info is unavailable."));
        }

        $privacyOptions = $query->getPrivacyOptions();
        if (empty($privacyOptions)) {
            $privacyOptions = [Connector::PRIVACY_PRIVATE];
        }

        return [
            'nickname' => $query->getNickname() ?: ($account->name ?? ''),
            'username' => $query->getUsername() ?: ($account->username ?? ''),
            'privacy_level_options' => array_values($privacyOptions),
            'comment_disabled' => $query->areCommentsOff(),
            'duet_disabled' => $query->isDuetOff(),
            'stitch_disabled' => $query->isStitchOff(),
            'max_video_post_duration_sec' => (int) $query->getMaxVideoDuration(),
            'can_post' => $data ? self::resolveCreatorCanPost($data) : true,
        ];
    }

    protected static function resolveCreatorCanPost(object $data): bool
    {
        foreach (['can_post', 'creator_can_post', 'postable', 'can_publish'] as $key) {
            if (property_exists($data, $key)) {
                return (bool) $data->{$key};
            }
        }

        return true;
    }

    /**
     * VALIDATOR
     */
    protected static function validator($post)
    {
        $errors = [];

        $data = json_decode($post->data);
        $medias = $data->medias ?? [];
        $options = $data->options ?? (object)[];
        $account = self::getAccount($post);

        if (!$account) {
            $errors[] = __("TikTok: Account not found.");
            return $errors;
        }

        if (empty($medias)) {
            $errors[] = __("TikTok: Please select media.");
            return $errors;
        }

        $first = $medias[0];
        $isVideo = Media::isVideo($first);
        $isImage = Media::isImg($first);

        if (!$isVideo && !$isImage) {
            $errors[] = __("TikTok only supports image or video uploads.");
            return $errors;
        }

        try {
            $creatorInfo = self::getCreatorInfo($account);
        } catch (\Throwable $e) {
            $errors[] = __("TikTok: Unable to retrieve latest creator info. ") . $e->getMessage();
            return $errors;
        }

        if (empty($creatorInfo['can_post'])) {
            $errors[] = __("TikTok: This creator cannot post right now. Please try again later.");
        }

        if ($isVideo) {
            $getID3 = new getID3;
            $fileInfo = $getID3->analyze(Media::path($first));
            $duration = $fileInfo['playtime_seconds'] ?? 0;
            $maxDuration = max(1, (int) ($creatorInfo['max_video_post_duration_sec'] ?? 180));

            if ($duration > $maxDuration) {
                $errors[] = __("TikTok: Video exceeds the allowed duration of :seconds seconds.", ['seconds' => $maxDuration]);
            }
        }

        if (empty($data->caption)) {
            $errors[] = __("TikTok: Please enter a title.");
        }

        if (empty($options->tt_privacy)) {
            $errors[] = __("TikTok: Please select privacy setting.");
        } elseif (!in_array($options->tt_privacy, $creatorInfo['privacy_level_options'] ?? [], true)) {
            $errors[] = __("TikTok: The selected privacy option is not available for this creator.");
        }

        if (!empty($creatorInfo['comment_disabled']) && !empty($options->tt_allow_comment)) {
            $errors[] = __("TikTok: Comments are disabled in this creator's TikTok settings.");
        }

        if ($isVideo && !empty($creatorInfo['duet_disabled']) && !empty($options->tt_allow_duet)) {
            $errors[] = __("TikTok: Duet is disabled in this creator's TikTok settings.");
        }

        if ($isVideo && !empty($creatorInfo['stitch_disabled']) && !empty($options->tt_allow_stitch)) {
            $errors[] = __("TikTok: Stitch is disabled in this creator's TikTok settings.");
        }

        $commercialEnabled = !empty($options->tt_commercial_content);
        $yourBrand = $commercialEnabled && !empty($options->tt_your_brand);
        $brandedContent = $commercialEnabled && !empty($options->tt_branded_content);

        if ($commercialEnabled && !$yourBrand && !$brandedContent) {
            $errors[] = __("TikTok: Select at least one commercial disclosure option.");
        }

        if ($brandedContent && (($options->tt_privacy ?? null) === Connector::PRIVACY_PRIVATE)) {
            $errors[] = __("TikTok: Branded content visibility cannot be private.");
        }

        if (empty($options->tt_consent)) {
            $errors[] = $brandedContent || $yourBrand
                ? __("TikTok: You must accept the required posting declaration.")
                : __("TikTok: You must agree to Music Usage Confirmation.");
        }

        return $errors;
    }

    /**
     * MAIN POST
     */
    protected static function post($post)
    {
        $account = $post->account;
        self::initTikTok($account);

        $data = json_decode($post->data);
        $medias = $data->medias ?? [];
        $options = $data->options ?? (object)[];
        $caption = $data->caption ?? '';

        $errors = self::validator($post);
        if (!empty($errors)) {
            return [
                "status" => 0,
                "message" => implode(', ', $errors),
                "type" => $post->type,
            ];
        }

        try {
            $creatorInfo = self::getCreatorInfo($account);

            // ================= PRIVACY =================
            $privacyMap = [
                "PUBLIC_TO_EVERYONE"      => Connector::PRIVACY_PUBLIC,
                "MUTUAL_FOLLOW_FRIENDS"   => Connector::PRIVACY_FRIENDS,
                "SELF_ONLY"               => Connector::PRIVACY_PRIVATE,
            ];

            $privacy = $privacyMap[$options->tt_privacy] ?? Connector::PRIVACY_PRIVATE;
            $commercialEnabled = !empty($options->tt_commercial_content);
            $isBrandContent = $commercialEnabled && !empty($options->tt_branded_content);
            $isBrandOrganic = $commercialEnabled && !empty($options->tt_your_brand);

            // ================= INTERACTION =================
            $comments_off = empty($options->tt_allow_comment);
            $duet_off     = empty($options->tt_allow_duet);
            $stitch_off   = empty($options->tt_allow_stitch);

            $first = $medias[0];

            // ===================================================
            // VIDEO POST
            // ===================================================
            if (Media::isVideo($first)) {

                $video = new VideoFromUrl(
                    Media::url($first),
                    $caption,
                    $privacy,
                    $comments_off,
                    $duet_off,
                    $stitch_off,
                    1000,
                    $isBrandContent,
                    $isBrandOrganic
                );

                if (!$creatorInfo['can_post']) {
                    throw new \Exception(__("TikTok: This creator cannot post right now. Please try again later."));
                }

                $publishInfo = $video->publishWithoutChecks(self::$tiktok);

            }
            // ===================================================
            // IMAGE POST (1 OR MULTIPLE)
            // ===================================================
            else {

                $imageUrls = [];

                foreach ($medias as $media) {
                    if (Media::isImg($media)) {
                        $imageUrls[] = Media::url($media);
                    }
                }

                if (empty($imageUrls)) {
                    return [
                        "status" => 0,
                        "message" => __("TikTok: No valid images found."),
                        "type" => $post->type,
                    ];
                }

                // Image post does NOT support duet & stitch
                $duet_off = true;
                $stitch_off = true;

                $images = new ImagesFromUrls(
                    $imageUrls,
                    $caption,
                    $privacy,
                    $comments_off,
                    false,
                    $isBrandContent,
                    $isBrandOrganic
                );

                if (!$creatorInfo['can_post']) {
                    throw new \Exception(__("TikTok: This creator cannot post right now. Please try again later."));
                }

                $publishInfo = $images->publishWithoutChecks(self::$tiktok);
            }

            // ================= CHECK PUBLISH ID =================
            if (!$publishInfo || !$publishInfo->getPublishID()) {

                $errorCode = method_exists($publishInfo, 'getErrorCode') 
                    ? $publishInfo->getErrorCode() 
                    : ($publishInfo->error_code ?? null);

                $errorMessage = method_exists($publishInfo, 'getErrorMessage') 
                    ? $publishInfo->getErrorMessage() 
                    : ($publishInfo->error_message ?? __("Failed to start TikTok upload."));

                return [
                    "status" => 0,
                    "message" => $errorMessage . ($errorCode ? " ({$errorCode})" : ""),
                    "error_code" => $errorCode,
                    "type" => $post->type,
                ];
            }

            // ================= WAIT UNTIL DONE =================
            $publishStatus = self::$tiktok->waitUntilPublished(
                $publishInfo->getPublishID()
            );

            if ($publishStatus->getStatus() == PublishStatus::PUBLISH_COMPLETE) {

                $publicId = $publishStatus->getPublicPostID();

                return [
                    "status" => 1,
                    "message" => __("Success"),
                    "id" => $publicId,
                    "url" => $publicId
                        ? "https://www.tiktok.com/@video/video/" . $publicId
                        : "https://www.tiktok.com/",
                    "type" => Media::isVideo($first) ? "video" : "photo"
                ];
            }

            return [
                "status" => 0,
                "message" => $publishStatus->getErrorCode() . ": " .
                             $publishStatus->getErrorMessage(),
                "type" => $post->type,
            ];

        } catch (\Exception $e) {
            return [
                "status" => 0,
                "message" => __("TikTok error: ") . $e->getMessage(),
                "type" => $post->type,
            ];
        }
    }
}
