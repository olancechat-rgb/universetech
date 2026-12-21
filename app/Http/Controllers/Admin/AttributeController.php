<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AttributeController extends Controller
{
    public function index(): View
    {
        return view('admin.attributes', [
            'attributes' => Attribute::query()->with('values')->orderBy('position')->orderBy('name')->get(),
            'used' => \DB::table('attribute_value_product')->selectRaw('attribute_value_id, count(*) as n')->groupBy('attribute_value_id')->pluck('n', 'attribute_value_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'input_type' => ['required', 'in:color,pill'],
        ]);

        $name = trim($validated['name']);
        $slug = Str::slug($name) ?: 'attribute';
        $i = 2;
        while (Attribute::query()->where('slug', $slug)->exists()) {
            $slug = Str::slug($name).'-'.$i++;
        }

        Attribute::query()->create([
            'name' => $name,
            'slug' => $slug,
            'input_type' => $validated['input_type'],
            'position' => (int) Attribute::query()->max('position') + 1,
        ]);

        return back()->with('success', $name.' attribute created — now add values to it.');
    }

    public function update(Request $request, Attribute $attribute): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'input_type' => ['required', 'in:color,pill'],
            'position' => ['nullable', 'integer', 'between:0,999'],
        ]);

        $attribute->update([
            'name' => trim($validated['name']),
            'input_type' => $validated['input_type'],
            'position' => (int) ($validated['position'] ?? $attribute->position),
        ]);

        return back()->with('success', $attribute->name.' saved.');
    }

    public function toggle(Attribute $attribute): RedirectResponse
    {
        $attribute->update(['is_active' => ! $attribute->is_active]);

        return back()->with('success', $attribute->name.' is now '.($attribute->is_active ? 'available' : 'hidden').'.');
    }

    public function destroy(Attribute $attribute): RedirectResponse
    {
        $name = $attribute->name;
        $attribute->delete(); // values + pivot cascade

        return back()->with('success', $name.' deleted and removed from every product.');
    }

    public function storeValue(Request $request, Attribute $attribute): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'swatch' => ['nullable', 'string', 'max:12', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
        ], [
            'swatch.regex' => 'Swatch must be a hex color like #1a6ee0.',
        ]);

        if ($attribute->values()->where('label', trim($validated['label']))->exists()) {
            return back()->withErrors(['label' => $attribute->name.' already has a value named '.$validated['label'].'.']);
        }

        $attribute->values()->create([
            'label' => trim($validated['label']),
            'swatch' => $validated['swatch'] ?? null,
            'position' => (int) $attribute->values()->max('position') + 1,
        ]);

        return back()->with('success', $validated['label'].' added to '.$attribute->name.'.');
    }

    public function destroyValue(AttributeValue $value): RedirectResponse
    {
        $label = $value->label;
        $value->delete();

        return back()->with('success', $label.' removed.');
    }
}
