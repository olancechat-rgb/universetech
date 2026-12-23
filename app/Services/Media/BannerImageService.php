<?php

namespace App\Services\Media;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Banner / slider image pipeline (Phase 23).
 *
 * Slider images are big art-directed pictures, so they are only re-encoded with GD:
 *   banners/{name}.jpg     → long edge ≤ 1920px  (hero slides, side cards)
 *   banners/{name}-t.jpg   → long edge ≤ 480px   (admin thumbnails / previews)
 * Originals are never kept on disk. Same approach as ProductImageService.
 */
class BannerImageService
{
    public const MAIN_MAX = 1920;

    public const THUMB_MAX = 480;

    private const JPEG_QUALITY = 85;

    /** Store one upload and return the main image path (relative to the public disk). */
    public function store(UploadedFile $file): string
    {
        $absolute = (string) $file->getRealPath();
        $data = @file_get_contents($absolute);
        if ($data === false || $data === '') {
            throw new RuntimeException('Could not read the uploaded image — please try again.');
        }

        $src = @imagecreatefromstring($data);
        if (! $src instanceof GdImage) {
            throw new RuntimeException('Unsupported or corrupted image — upload a JPG, PNG or WebP picture.');
        }

        $src = $this->orient($src, $absolute);
        $main = $this->resize($src, self::MAIN_MAX);
        $thumb = $this->resize($src, self::THUMB_MAX);
        imagedestroy($src);

        $mainBytes = $this->toJpeg($main);
        imagedestroy($main);
        $thumbBytes = $this->toJpeg($thumb);
        imagedestroy($thumb);

        $path = 'banners/'.Str::lower(Str::random(24)).'.jpg';
        Storage::disk('public')->put($path, $mainBytes);
        Storage::disk('public')->put(self::thumbPath($path), $thumbBytes);

        return $path;
    }

    /** Remove a banner image and its thumbnail (only paths inside banners/ are touched). */
    public function delete(?string $path): void
    {
        $path = trim((string) $path);
        if ($path === '' || ! str_starts_with($path, 'banners/')) {
            return;
        }

        Storage::disk('public')->delete([$path, self::thumbPath($path)]);
    }

    /** Absolute URL of the main image, or null when the file is gone. */
    public static function url(?string $path): ?string
    {
        $path = trim((string) $path);
        if ($path === '' || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return asset('storage/'.$path);
    }

    /** Absolute URL of the admin thumbnail (falls back to the main image). */
    public static function thumbUrl(?string $path): ?string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return null;
        }
        $thumb = self::thumbPath($path);
        if (Storage::disk('public')->exists($thumb)) {
            return asset('storage/'.$thumb);
        }

        return self::url($path);
    }

    /** banners/abc.jpg → banners/abc-t.jpg */
    public static function thumbPath(string $path): string
    {
        return (string) preg_replace('/(\.[A-Za-z0-9]+)$/', '-t$1', $path);
    }

    // ------------------------------------------------------------------ GD helpers

    /** Rotate JPEGs according to their EXIF orientation so phone photos are upright. */
    private function orient(GdImage $img, string $absolutePath): GdImage
    {
        $info = @getimagesize($absolutePath);
        if (! $info || ($info[2] ?? 0) !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $img;
        }

        $exif = @exif_read_data($absolutePath);
        $orientation = (int) ($exif['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angle === 0) {
            return $img;
        }

        $rotated = imagerotate($img, $angle, 0);
        if ($rotated instanceof GdImage) {
            imagedestroy($img);

            return $rotated;
        }

        return $img;
    }

    private function resize(GdImage $src, int $max): GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1.0, $max / max($w, $h));

        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        return $dst;
    }

    private function toJpeg(GdImage $img): string
    {
        ob_start();
        imagejpeg($img, null, self::JPEG_QUALITY);

        return (string) ob_get_clean();
    }
}
