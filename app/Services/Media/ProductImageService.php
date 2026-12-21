<?php

namespace App\Services\Media;

use App\Models\Product;
use App\Models\ProductImage;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Product cover + gallery image pipeline (Phase 9).
 *
 * Every upload is re-encoded with GD into two JPEGs on the `public` disk:
 *   products/{product_id}/{name}.jpg     → long edge ≤ 1400px (main / PDP)
 *   products/{product_id}/{name}-t.jpg   → long edge ≤ 480px  (cards / thumbs)
 * The original file is never kept (keeps disk usage and backups small).
 */
class ProductImageService
{
    public const MAX_PER_PRODUCT = 12;

    private const MAIN_MAX = 1400;

    private const THUMB_MAX = 480;

    private const JPEG_QUALITY = 85;

    /**
     * Store one upload → resize → write main + thumb → ProductImage row.
     *
     * @throws RuntimeException on unreadable file / limit reached
     */
    public function store(Product $product, UploadedFile $file): ProductImage
    {
        if ($product->images()->count() >= self::MAX_PER_PRODUCT) {
            throw new RuntimeException('This product already has the maximum of '.self::MAX_PER_PRODUCT.' images.');
        }

        $absolute = (string) $file->getRealPath();

        $src = $this->readImage($absolute);
        $src = $this->orient($src, $absolute);

        $main = $this->resize($src, self::MAIN_MAX);
        $thumb = $this->resize($src, self::THUMB_MAX);
        imagedestroy($src);

        $mainBytes = $this->toJpeg($main);
        $mainW = imagesx($main);
        $mainH = imagesy($main);
        imagedestroy($main);

        $thumbBytes = $this->toJpeg($thumb);
        imagedestroy($thumb);

        $disk = 'public';
        $dir = 'products/'.$product->id;
        $base = Str::lower(Str::random(24));
        $path = $dir.'/'.$base.'.jpg';

        Storage::disk($disk)->put($path, $mainBytes);
        Storage::disk($disk)->put(self::thumbPath($path), $thumbBytes);

        $position = (int) $product->images()->max('position') + 1;
        $hasCover = $product->images()->where('is_primary', true)->exists();

        return ProductImage::query()->create([
            'product_id' => $product->id,
            'path' => $path,
            'disk' => $disk,
            'size' => strlen($mainBytes),
            'width' => $mainW,
            'height' => $mainH,
            'alt' => mb_substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 150),
            'position' => $position,
            'is_primary' => ! $hasCover,
        ]);
    }

    public function setPrimary(Product $product, ProductImage $image): void
    {
        DB::transaction(function () use ($product, $image) {
            ProductImage::query()->where('product_id', $product->id)->update(['is_primary' => false]);
            $image->forceFill(['is_primary' => true])->save();
        });
    }

    public function updateAlt(ProductImage $image, ?string $alt): void
    {
        $alt = trim((string) $alt);
        $image->forceFill(['alt' => $alt === '' ? null : mb_substr($alt, 0, 150)])->save();
    }

    public function destroy(Product $product, ProductImage $image): void
    {
        $wasCover = (bool) $image->is_primary;
        $path = $image->path;
        $disk = $image->disk ?: 'public';

        $image->delete();
        Storage::disk($disk)->delete([$path, self::thumbPath($path)]);

        if ($wasCover) {
            $next = $product->images()->first();
            if ($next) {
                $next->forceFill(['is_primary' => true])->save();
            }
        }
    }

    /**
     * Persist a new ordering. Ids not belonging to this product are ignored;
     * any product images missing from $ids are appended at the end.
     *
     * @param  array<int, int|string>  $ids
     */
    public function reorder(Product $product, array $ids): void
    {
        $valid = $product->images()->pluck('id')->map(fn ($id) => (int) $id)->all();

        $ordered = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            if (in_array($id, $valid, true) && ! in_array($id, $ordered, true)) {
                $ordered[] = $id;
            }
        }
        foreach ($valid as $id) {
            if (! in_array($id, $ordered, true)) {
                $ordered[] = $id;
            }
        }

        DB::transaction(function () use ($ordered) {
            foreach ($ordered as $i => $id) {
                ProductImage::query()->whereKey($id)->update(['position' => $i + 1]);
            }
        });
    }

    /** Path of the 480px thumbnail derived from a main image path. */
    public static function thumbPath(string $path): string
    {
        return (string) preg_replace('/(\.[A-Za-z0-9]+)$/', '-t$1', $path);
    }

    /** JSON-friendly list for the admin image manager. */
    public function payload(Product $product): array
    {
        return $product->images()->get()->map(fn (ProductImage $img) => [
            'id' => $img->id,
            'alt' => (string) ($img->alt ?? ''),
            'primary' => (bool) $img->is_primary,
            'position' => (int) $img->position,
            'url' => $img->url('full'),
            'thumb_url' => $img->url('thumb'),
        ])->all();
    }

    // ------------------------------------------------------------------ GD helpers

    private function readImage(string $absolutePath): GdImage
    {
        $data = @file_get_contents($absolutePath);
        if ($data === false || $data === '') {
            throw new RuntimeException('Could not read the uploaded file.');
        }

        $img = @imagecreatefromstring($data);
        if (! $img instanceof GdImage) {
            throw new RuntimeException('Unsupported or corrupted image file.');
        }

        return $img;
    }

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
