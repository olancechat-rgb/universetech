<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Branding asset uploads (Phase 23): header logo, favicon, SEO / Open Graph image and
 * payment gateway logos. Files keep their original format (PNG / SVG transparency matters)
 * and live under `branding/` on the public disk with a random suffix.
 */
class BrandingAssetService
{
    public const DIR = 'branding';

    /** Allowed extension => mime (used for <link>/preload hints and validation messages). */
    public const EXT_MIMES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
    ];

    /**
     * Store one upload under branding/{key}-{random}.{ext} and return the stored path.
     *
     * @param  array<int, string>  $allowed  extensions accepted for this slot
     */
    public function store(UploadedFile $file, string $key, array $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg']): string
    {
        $ext = strtolower((string) $file->extension());                 // guessed from the real mime
        if (! isset(self::EXT_MIMES[$ext])) {
            $ext = strtolower((string) $file->getClientOriginalExtension());
        }
        if (! isset(self::EXT_MIMES[$ext]) || ! in_array($ext, $allowed, true)) {
            throw new RuntimeException('Unsupported file type — allowed: '.implode(', ', $allowed).'.');
        }

        $bytes = file_get_contents((string) $file->getRealPath());
        if ($bytes === false || $bytes === '') {
            throw new RuntimeException('Could not read the uploaded file — please try again.');
        }
        if ($ext === 'svg') {
            $bytes = $this->sanitizeSvg($bytes);
        }

        $key = Str::slug($key) ?: 'asset';
        $path = self::DIR.'/'.$key.'-'.Str::lower(Str::random(16)).'.'.$ext;
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    /** Delete a stored branding file (never touches bundled assets or other folders). */
    public function delete(?string $path): void
    {
        $path = trim((string) $path);
        if ($path === '' || ! str_starts_with($path, self::DIR.'/')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    public function exists(?string $path): bool
    {
        $path = trim((string) $path);

        return $path !== '' && Storage::disk('public')->exists($path);
    }

    public static function mimeFor(?string $path): string
    {
        $ext = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));

        return self::EXT_MIMES[$ext] ?? 'application/octet-stream';
    }

    /** Strip scripts, inline event handlers and javascript: URLs from uploaded SVG files. */
    private function sanitizeSvg(string $svg): string
    {
        $svg = (string) preg_replace('~<script\b[^>]*>.*?</script>~is', '', $svg);
        $svg = (string) preg_replace('~<script\b[^>]*/>~is', '', $svg);
        $svg = (string) preg_replace('~\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i', '', $svg);
        $svg = (string) preg_replace('~(href|xlink:href)\s*=\s*(["\'])\s*javascript:[^"\']*\2~i', '', $svg);
        $svg = (string) preg_replace('~<foreignObject\b[^>]*>.*?</foreignObject>~is', '', $svg);

        return $svg;
    }
}
