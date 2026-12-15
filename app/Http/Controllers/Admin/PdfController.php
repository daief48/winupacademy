<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PdfAccess;
use App\Models\Pdf;
use App\Models\PdfCategory;
use App\Services\Admin\PdfUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PdfController extends AdminController
{
    public function index(Request $request)
    {
        $pdfs = Pdf::query()->with('category:id,name')
            ->when($request->string('q')->trim()->value(), fn ($q, $term) => $q->where('title', 'like', $this->like($term)))
            ->when(PdfAccess::tryFrom((string) $request->query('access')), fn ($q, $a) => $q->where('access', $a->value))
            ->when($request->integer('category'), fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->query('status') === 'published', fn ($q) => $q->where('is_published', true))
            ->when($request->query('status') === 'draft', fn ($q) => $q->where('is_published', false))
            ->orderBy('sort')->orderBy('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.pdfs.index', [
            'pdfs' => $pdfs,
            'categories' => PdfCategory::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create()
    {
        return view('admin.pdfs.form', $this->formData(new Pdf(['access' => PdfAccess::Free, 'is_published' => false])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $data['file_path'] = PdfUploader::store($request->file('file'));
        $data['file_size'] = $request->file('file')->getSize();

        $pdf = new Pdf($data);
        $pdf->save();
        $this->log('pdf.created', $pdf, "Created PDF {$pdf->title}");

        return redirect()->route('admin.pdfs.index')->with('success', 'Document uploaded.');
    }

    /** Form to add several PDFs to a single category at once. */
    public function bulkCreate()
    {
        return view('admin.pdfs.bulk', [
            'categories' => PdfCategory::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /** Store a batch of uploaded PDFs, each as its own document under the chosen category. */
    public function bulkStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:pdf_categories,id'],
            'access' => ['required', Rule::enum(PdfAccess::class)],
            'price' => [Rule::requiredIf($request->input('access') === PdfAccess::Premium->value), 'nullable', 'numeric', 'min:0', 'max:1000000'],
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['nullable', ...PdfUploader::RULES],
            'titles' => ['nullable', 'array'],
            'titles.*' => ['nullable', 'string', 'max:190'],
        ]);

        $files = array_filter((array) $request->file('files', []));
        if ($files === []) {
            throw ValidationException::withMessages(['files' => 'Choose at least one PDF to upload.']);
        }

        $titles = (array) $request->input('titles', []);
        $categoryId = $data['category_id'] ?? null;
        $access = $data['access'];
        $price = ($access === PdfAccess::Premium->value) ? ($data['price'] ?? null) : null;
        $published = $request->boolean('is_published');
        $sort = (int) (Pdf::where('category_id', $categoryId)->max('sort') ?? 0);

        foreach ($files as $i => $file) {
            $title = trim((string) ($titles[$i] ?? '')) ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $pdf = new Pdf([
                'category_id' => $categoryId,
                'title' => Str::limit((string) $title, 185, '') ?: 'Document',
                'slug' => $this->uniqueSlug((string) $title),
                'access' => $access,
                'price' => $price,
                'is_published' => $published,
                'sort' => ++$sort,
            ]);
            $pdf->file_path = PdfUploader::store($file);
            $pdf->file_size = $file->getSize();
            $pdf->save();
            $this->log('pdf.created', $pdf, "Bulk-uploaded PDF {$pdf->title}");
        }

        $count = count($files);

        return redirect()->route('admin.pdfs.index')->with('success', $count.' document'.($count === 1 ? '' : 's').' uploaded.');
    }

    public function edit(Pdf $pdf)
    {
        return view('admin.pdfs.form', $this->formData($pdf));
    }

    public function update(Request $request, Pdf $pdf): RedirectResponse
    {
        $data = $this->validated($request, $pdf);

        if ($request->hasFile('file')) {
            $old = $pdf->file_path;
            $data['file_path'] = PdfUploader::store($request->file('file'));
            $data['file_size'] = $request->file('file')->getSize();
            $pdf->fill($data)->save();
            PdfUploader::delete($old);
        } else {
            $pdf->fill($data)->save();
        }

        $this->log('pdf.updated', $pdf, "Updated PDF {$pdf->title}");

        return redirect()->route('admin.pdfs.edit', $pdf)->with('success', 'Document saved.');
    }

    public function destroy(Pdf $pdf): RedirectResponse
    {
        $pdf->delete(); // soft delete: existing grants and orders stay intact, the file is kept
        $this->log('pdf.deleted', $pdf, "Deleted PDF {$pdf->title}");

        return redirect()->route('admin.pdfs.index')->with('success', 'Document deleted.');
    }

    /** A slug not already taken by any PDF (including soft-deleted ones). */
    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'document';
        $slug = $base;
        $n = 2;
        while (Pdf::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    private function formData(Pdf $pdf): array
    {
        return [
            'pdf' => $pdf,
            'categories' => PdfCategory::orderBy('name')->pluck('name', 'id'),
        ];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Pdf $pdf): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('pdfs', 'slug')->ignore($pdf?->id)],
            'category_id' => ['nullable', 'integer', 'exists:pdf_categories,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'access' => ['required', Rule::enum(PdfAccess::class)],
            'price' => [Rule::requiredIf($request->input('access') === PdfAccess::Premium->value), 'nullable', 'numeric', 'min:0', 'max:1000000'],
            'file' => [$pdf === null ? 'required' : 'nullable', ...PdfUploader::RULES],
            'sort' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        $slug = $data['slug'] ?? null;
        if (! $slug) {
            $base = Str::slug($data['title']) ?: 'document';
            $slug = $pdf?->slug ?? $base;
            $n = 2;
            while (Pdf::withTrashed()->where('slug', $slug)->when($pdf, fn ($q) => $q->where('id', '!=', $pdf->id))->exists()) {
                $slug = $base.'-'.$n++;
            }
        } elseif (Pdf::withTrashed()->where('slug', $slug)->when($pdf, fn ($q) => $q->where('id', '!=', $pdf->id))->exists()) {
            throw ValidationException::withMessages(['slug' => 'That slug is already used by another document (possibly a deleted one).']);
        }

        return [
            'title' => $data['title'],
            'slug' => $slug,
            'category_id' => $data['category_id'] ?? null,
            'description' => $data['description'] ?? null,
            'access' => $data['access'],
            'price' => ($data['access'] === PdfAccess::Premium->value) ? ($data['price'] ?? null) : null,
            'sort' => $data['sort'] ?? $pdf?->sort ?? 0,
            'is_published' => $request->boolean('is_published'),
        ];
    }
}
