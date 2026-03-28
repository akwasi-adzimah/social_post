<?php

namespace Modules\AppWatermark\Services;

use Intervention\Image\ImageManager;
use Intervention\Image\Encoders\PngEncoder;
use Modules\AppChannels\Models\Accounts;
use Modules\AdminUsers\Facades\UserInfo;

class WatermarkService
{
    protected ImageManager $image;

    public function __construct()
    {
        $this->image = ImageManager::gd();
    }

    /**
     * ===============================
     * AUTO APPLY (giữ nguyên interface)
     * ===============================
     */
    public function applyAuto($imagePath, $accountId, $teamId = null, $saveTo = null)
    {
        $wmData = \Channels::getDataAccount($accountId, 'watermark', []);
        $mark   = $wmData['mark'] ?? null;

        if (!$mark) {
            if (!$teamId && $accountId) {
                $account = Accounts::find($accountId);
                $teamId = $account->team_id ?? null;
            }

            if ($teamId) {
                $wmData = UserInfo::getDataTeam('watermark', [], $teamId);
                $mark   = $wmData['mark'] ?? null;
            }
        }

        if (!$mark) {
            return \Media::url($imagePath);
        }

        $options = [
            'position' => $wmData['position'] ?? 'rb',
            'size'     => $wmData['size'] ?? 30,
            'opacity'  => $wmData['opacity'] ?? 30,
        ];

        // ⚠️ apply() giờ trả về LOCAL TEMP FILE
        return $this->apply($imagePath, $mark, $options);
    }

    /**
     * =====================================================
     * APPLY WATERMARK – ONE TIME USE (LOCAL TEMP FILE ONLY)
     * =====================================================
     */
    public function apply(string $originalPath, string $markPath, array $options = []): string
    {
        $position = $options['position'] ?? 'rb';
        $size     = $options['size'] ?? 30;

        $originalLocal  = $this->resolveLocalPath($originalPath);
        $watermarkLocal = $this->resolveLocalPath($markPath);

        $image     = $this->image->read($originalLocal);
        $watermark = $this->image->read($watermarkLocal);

        $scale = max(min($size, 100), 1) / 100;
        $wmW = intval($image->width() * $scale);
        $wmH = intval($watermark->height() * $wmW / $watermark->width());
        $watermark->resize($wmW, $wmH);

        $pos = $this->convertPosition(
            $position,
            $image->width(),
            $image->height(),
            $wmW,
            $wmH
        );

        $image->place($watermark, 'top-left', $pos['x'], $pos['y']);

        // ✅ SAVE TO storage/app/public/tmp
        $tmpDir = storage_path('app/public/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $filename = 'wm_' . uniqid() . '.png';
        $fullPath = $tmpDir . '/' . $filename;

        $image->encode(new PngEncoder(90, false))->save($fullPath);

        $this->cleanupTemp($originalLocal, $originalPath);
        $this->cleanupTemp($watermarkLocal, $markPath);

        // ✅ RETURN PUBLIC URL
        return asset('storage/app/public/tmp/' . $filename);
    }


    /**
     * =====================================
     * LIST HANDLER (giữ nguyên interface)
     * =====================================
     */
    public function createWatermarkedList(array $mediaUrls, $accountId): array
    {
        $results = [];

        foreach ($mediaUrls as $url) {
            $results[] = $this->createWatermarkedUrl($url, $accountId);
        }

        return $results;
    }

    /**
     * =====================================
     * SINGLE URL HANDLER
     * =====================================
     */
    public function createWatermarkedUrl(string $imageUrl, $accountId): string
    {
        // Chỉ convert sang URL nếu là local path
        if (!filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            $imageUrl = \Media::url($imageUrl);
        }

        if (!$this->isValidImageUrl($imageUrl)) {
            return $imageUrl;
        }

        $wmData = \Channels::getDataAccount($accountId, 'watermark', []);
        $mark   = $wmData['mark'] ?? null;

        if (!$mark) {
            $account = Accounts::find($accountId);
            $teamId  = $account->team_id ?? null;

            if ($teamId) {
                $wmData = UserInfo::getDataTeam('watermark', [], $teamId);
                $mark   = $wmData['mark'] ?? null;
            }
        }

        if (!$mark) {
            return $imageUrl;
        }

        $options = [
            'position' => $wmData['position'] ?? 'rb',
            'size'     => $wmData['size'] ?? 30,
            'opacity'  => $wmData['opacity'] ?? 30,
        ];

        // apply() trả về LOCAL TEMP FILE
        return $this->apply($imageUrl, $mark, $options);
    }

    /**
     * =====================================
     * HELPERS
     * =====================================
     */

    protected function resolveLocalPath(string $path): string
    {
        // Local absolute file
        if (!filter_var($path, FILTER_VALIDATE_URL) && file_exists($path)) {
            return $path;
        }

        // URL (S3 / CDN / Contabo)
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $tmp = tempnam(sys_get_temp_dir(), 'wm_src_');
            file_put_contents($tmp, file_get_contents($path));
            return $tmp;
        }

        // Media::path fallback
        $local = \Media::path($path);
        if (file_exists($local)) {
            return $local;
        }

        throw new \Exception("Cannot resolve image path: {$path}");
    }

    protected function cleanupTemp(string $local, string $original): void
    {
        if (filter_var($original, FILTER_VALIDATE_URL) && file_exists($local)) {
            @unlink($local);
        }
    }

    protected function isValidImageUrl(string $url): bool
    {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            return false;
        }

        $headers = @get_headers($url, 1);
        return is_array($headers) && str_contains($headers[0] ?? '', '200');
    }

    protected function convertPosition($position, $imgW, $imgH, $wmW, $wmH): array
    {
        return match ($position) {
            'lt' => ['x' => 0, 'y' => 0],
            'ct' => ['x' => intval(($imgW - $wmW) / 2), 'y' => 0],
            'rt' => ['x' => $imgW - $wmW, 'y' => 0],
            'lc' => ['x' => 0, 'y' => intval(($imgH - $wmH) / 2)],
            'cc' => ['x' => intval(($imgW - $wmW) / 2), 'y' => intval(($imgH - $wmH) / 2)],
            'rc' => ['x' => $imgW - $wmW, 'y' => intval(($imgH - $wmH) / 2)],
            'lb' => ['x' => 0, 'y' => $imgH - $wmH],
            'cb' => ['x' => intval(($imgW - $wmW) / 2), 'y' => $imgH - $wmH],
            default => ['x' => $imgW - $wmW, 'y' => $imgH - $wmH],
        };
    }

    public function delete($filePath)
    {
        @unlink($filePath);
        return true;
    }
}
