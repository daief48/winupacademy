<?php

namespace App\Http\Controllers\Admin;

use App\Models\PdfCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PdfCategoryController extends AdminController
{
    public function index(Request $request)
    {
        $categories = PdfCategory::query()->withCount('pdfs')
            ->when($request->string('q')->trim()->value(), fn ($q, $term) => $q->where('name', 'like', $this->like($term)))
            ->orderBy('sort')->orderBy('name')
            ->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.pdf-categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.pdf-categories.form', ['category' => new PdfCategory(['is_published' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $category = new PdfCategory($this->validated($request, null));
        $category->save();
        $this->log('pdf_category.created', $category, "Created PDF category {$category->name}");

        return redirect()->route('admin.pdf-categories.index')->with('success', 'Category created.');
    }

    public function edit(PdfCategory $pdfCategory)
    {
        return view('admin.pdf-categories.form', ['category' => $pdfCategory]);
    }

    public function update(Request $request, PdfCategory $pdfCategory): RedirectResponse
    {
        $pdfCategory->fill($this->validated($request, $pdfCategory))->save();
        $this->log('pdf_category.updated', $pdfCategory, "Updated PDF category {$pdfCategory->name}");

        return redirect()->route('admin.pdf-categories.index')->with('success', 'Category saved.');
    }

    public function destroy(PdfCategory $pdfCategory): RedirectResponse
    {
        // Documents are kept; the FK nulls their category_id (they become uncategorised).
        $pdfCategory->delete();
        $this->log('pdf_category.deleted', null, "Deleted PDF category {$pdfCategory->name}");

        return redirect()->route('admin.pdf-categories.index')->with('success', 'Category deleted. Its documents are kept.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?PdfCategory $category): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        $slug = $data['slug'] ?? null;
        if (! $slug) {
            $base = Str::slug($data['name']) ?: 'category';
            $slug = $category?->slug ?? $base;
            $n = 2;
            while (PdfCategory::where('slug', $slug)->when($category, fn ($q) => $q->where('id', '!=', $category->id))->exists()) {
                $slug = $base.'-'.$n++;
            }
        } elseif (PdfCategory::where('slug', $slug)->when($category, fn ($q) => $q->where('id', '!=', $category->id))->exists()) {
            throw ValidationException::withMessages(['slug' => 'That slug is already used by another category.']);
        }

        return [
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'sort' => $data['sort'] ?? $category?->sort ?? 0,
            'is_published' => $request->boolean('is_published'),
        ];
    }
}
