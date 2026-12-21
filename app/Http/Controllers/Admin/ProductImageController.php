<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Media\ProductImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ProductImageController extends Controller
{
    public function __construct(private readonly ProductImageService $images)
    {
    }

    /** Upload one or more gallery images (AJAX or plain form fallback). */
    public function store(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:'.ProductImageService::MAX_PER_PRODUCT],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],
        ]);

        $errors = [];
        foreach ((array) $request->file('images', []) as $file) {
            try {
                $this->images->store($product, $file);
            } catch (RuntimeException $e) {
                $errors[] = $file->getClientOriginalName().': '.$e->getMessage();
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $errors === [],
                'message' => $errors === [] ? 'Image(s) uploaded.' : implode(' ', $errors),
                'images' => $this->images->payload($product),
            ], $errors === [] ? 200 : 422);
        }

        return back()->with(
            $errors === [] ? 'success' : 'error',
            $errors === [] ? 'Image(s) uploaded.' : implode(' ', $errors),
        );
    }

    public function setPrimary(Request $request, Product $product, ProductImage $image): JsonResponse
    {
        $this->own($product, $image);
        $this->images->setPrimary($product, $image);

        return response()->json([
            'ok' => true,
            'message' => 'Cover image updated.',
            'images' => $this->images->payload($product),
        ]);
    }

    public function updateAlt(Request $request, Product $product, ProductImage $image): JsonResponse
    {
        $this->own($product, $image);

        $data = $request->validate(['alt' => ['nullable', 'string', 'max:150']]);
        $this->images->updateAlt($image, $data['alt'] ?? null);

        return response()->json([
            'ok' => true,
            'message' => 'Alt text saved.',
            'images' => $this->images->payload($product),
        ]);
    }

    public function destroy(Request $request, Product $product, ProductImage $image): JsonResponse
    {
        $this->own($product, $image);
        $this->images->destroy($product, $image);

        return response()->json([
            'ok' => true,
            'message' => 'Image deleted.',
            'images' => $this->images->payload($product),
        ]);
    }

    public function reorder(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        $this->images->reorder($product, $data['ids']);

        return response()->json([
            'ok' => true,
            'images' => $this->images->payload($product),
        ]);
    }

    private function own(Product $product, ProductImage $image): void
    {
        abort_unless((int) $image->product_id === (int) $product->id, 404);
    }
}
