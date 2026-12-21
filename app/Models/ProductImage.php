<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    protected $fillable = ['product_id', 'path', 'disk', 'size', 'width', 'height', 'alt', 'position', 'is_primary'];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'position' => 'integer',
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Public URL of the image. `full` → 1400px main, `thumb` → 480px card version.
     */
    public function url(string $size = 'full'): string
    {
        $path = $this->path;
        if ($size === 'thumb') {
            $path = \App\Services\Media\ProductImageService::thumbPath($path);
        }

        return Storage::disk($this->disk ?: 'public')->url($path);
    }

    public function thumbUrl(): string
    {
        return $this->url('thumb');
    }
}
