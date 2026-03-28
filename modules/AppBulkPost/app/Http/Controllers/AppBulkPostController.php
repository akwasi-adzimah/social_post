<?php

namespace Modules\AppBulkPost\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use League\Csv\Reader;
use Publishing;
use Channels;
use Media;
use URLShortener;

class AppBulkPostController extends Controller
{

    public function index()
    {
        return view('appbulkpost::index');
    }

    /**
     * Download the given file.
     *
     * @param string $filename The name of the file to download.
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function download_template()
    {
        $module = \Module::find('AppBulkPost');
        $filePath = $module->getExtraPath('resources/assets/bulk_template.csv');

        if (!file_exists($filePath)) {
            abort(404, 'File not found.');
        }

        return response()->download($filePath);
    }

    /**
     * Save bulk posting data from CSV.
     *
     * Retrieves input from the request, validates required fields,
     * processes a CSV file from a URL or local path,
     * creates post data based on CSV rows and accounts, validates each post,
     * and finally inserts the valid posts into the database.
     *
     * @param \Illuminate\Http\Request $request
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function save(Request $request)
    {
        $dataError    = [];
        $dataSuccess  = [];
        $postErrors   = 0;
        $postSuccess  = 0;

        // Get team and input values.
        $teamId         = $request->team_id;
        $accounts       = $request->input('accounts');
        $csv_file       = $request->input('file');
        $campaign       = (int)$request->input('campaign') ?? 0;
        $labels         = $request->input('campaign') ?? [];
        $delay          = (int)$request->input('delay', 0);
        $options        = $request->input('options');
        $url_shorten    = (int)$request->input('url_shorten');

        if (empty($accounts)) {
            return response()->json([
                'status'  => 'error',
                'message' => __('Please select at least a profile'),
            ]);
        }

        $listAccounts = Channels::list($accounts, ["status" => 1]);

        if (empty($listAccounts)) {
            return response()->json([
                'status'  => 'error',
                'message' => __('The accounts you selected are paused or inactive. Please log in again and try.'),
            ]);
        }

        if (empty($csv_file)) {
            return response()->json([
                "status"  => "error",
                "message" => __('Please select a bulk template CSV file for upload.')
            ]);
        }

        // Check file type
        $headers = get_header(Media::url($csv_file));
        $headers = array_change_key_case($headers, CASE_LOWER);
        if (!isset($headers['content-type'])) {
            return response()->json([
                "status"  => "error",
                "message" => __("The system was unable to determine the file type.")
            ]);
        }

        if (!in_array($headers['content-type'], [
            "text/csv",
            "text/plain",
            "application/octet-stream"
        ])) {
            return response()->json([
                "status"  => "error",
                "message" => __("Please select a bulk template CSV file for upload.")
            ]);
        }

        // Read file contents
        $context = stream_context_create([
            "ssl" => [
                "verify_peer" => false,
                "verify_peer_name" => false,
            ],
        ]);
        $csvContent = file_get_contents($csv_file, false, $context);

        if ($csvContent === false) {
            return response()->json([
                "status"  => "error",
                "message" => __("Unable to retrieve CSV file content.")
            ]);
        }

        /**
         * 🇯🇵 Detect Japanese file encoding (Shift-JIS / SJIS-win / EUC-JP)
         */
        $encoding = mb_detect_encoding(
            $csvContent,
            ['UTF-8', 'SJIS-win', 'Shift_JIS', 'EUC-JP', 'ISO-2022-JP'],
            true
        );

        // Convert to UTF-8 if needed
        if ($encoding !== 'UTF-8') {
            $csvContent = mb_convert_encoding($csvContent, 'UTF-8', $encoding);
        }

        // Create seekable stream
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csvContent);
        rewind($stream);

        // CSV Reader
        $csvReader = Reader::createFromStream($stream);
        $csvReader->setDelimiter(",");
        $csvReader->setEnclosure('"');
        $csvReader->setEscape("\\");

        $csvRows = iterator_to_array($csvReader->getRecords());

        $countDelay = 0;

        foreach ($csvRows as $rowIndex => $row) {
            if ($rowIndex === 0) continue;

            // Ensure row always has minimum 8 columns
            $row = array_pad($row, 8, "");

            /**
             * Convert 全角数字 → 半角数字 (01, 02...)
             */
            foreach ([1,2,3,4,5,6] as $i) {
                $row[$i] = mb_convert_kana($row[$i], "n");
            }

            list($caption, $year, $month, $day, $hour, $minute, $media, $link) = $row;

            $caption = trim($caption);

            // Format date
            $month  = sprintf("%02d", $month);
            $day    = sprintf("%02d", $day);
            $hour   = sprintf("%02d", $hour);
            $minute = sprintf("%02d", $minute);

            $dateStr = "{$year}-{$month}-{$day} {$hour}:{$minute}:00";
            $timestampDate = strtotime($dateStr);

            // Calculate scheduled time
            if ($timestampDate > time()) {
                $timePost = $timestampDate;
            } else {
                $timePost = time() + $delay * $countDelay * 60;
                $countDelay++;
            }

            // Validate URL
            $checkLink = filter_var($link, FILTER_VALIDATE_URL) ? true : false;

            // Detect post type
            $type = "text";
            if (!empty($media)) $type = "media";
            elseif (!empty($link)) $type = "link";

            $postData = [
                "caption" => $caption,
                "link"    => $checkLink ? $link : "",
                "medias"  => !empty($media) ? [$media] : null,
                "options" => $options,
            ];

            // Base template
            $dataTemplateBase = [
                "team_id"          => $teamId,
                "function"         => "post",
                "type"             => $type,
                "data"             => json_encode($postData),
                "time_post"        => $timePost,
                "delay"            => $delay,
                "repost_frequency" => 0,
                "repost_until"     => null,
                "result"           => "",
                "changed"          => time(),
                "created"          => time(),
            ];

            foreach ($listAccounts as $account) {

                $id_secure = rand_string();
                $dataTemplate = $dataTemplateBase;

                $dataTemplate['id_secure']      = $id_secure;
                $dataTemplate['account_id']     = $account->id;
                $dataTemplate['social_network'] = $account->social_network;
                $dataTemplate['category']       = $account->category;
                $dataTemplate['api_type']       = $account->login_type;
                $dataTemplate['module']         = $account->module;
                $dataTemplate['campaign']       = $campaign;
                $dataTemplate['labels']         = json_encode($labels);
                $dataTemplate['account']        = $account;

                // Validate post
                $validator = Publishing::validate([(object)$dataTemplate]);

                if ($validator['status'] === "error") {
                    $postErrors++;
                    $dataTemplate['status'] = 5;
                    $dataTemplate['result'] = $validator['message'];
                    $dataError[] = (object)$dataTemplate;
                } else {
                    $postSuccess++;
                    $dataTemplate['status'] = 3;
                    unset($dataTemplate['account']);
                    $dataSuccess[] = (object)$dataTemplate;
                }
            }
        }

        // Apply URL shortener
        if (!empty($dataSuccess)) {
            foreach ($dataSuccess as $key => $value) {
                if ($url_shorten && get_option("url_shorteners_platform", 0)) {
                    $postData = json_decode($value->data, true);
                    $postData['link'] = URLShortener::shorten($postData['link']);
                    $postData['caption'] = URLShortener::shortenUrlsInContent($postData['caption']);
                    $dataSuccess[$key]->data = json_encode($postData);
                }
            }

            Publishing::post($dataSuccess);
        }

        $message = __("You're scheduling :posts posts to :accounts social accounts.", [
            'posts' => $postSuccess,
            'accounts' => count($listAccounts)
        ]);

        return response()->json([
            "status"  => ($postSuccess !== 0) ? 1 : 0,
            "message" => $message
        ]);
    }

}
