<?php

namespace App\Http\Controllers\Pdf;

use App\Http\Controllers\Controller;
use App\Models\Pdf;
use App\Models\PdfCategory;
use App\Services\Admin\PdfUploader;
use App\Services\AccessService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Public PDF library: browse categories, open a document's detail page, and READ it in-browser.
 * Free documents are open to everyone (no login). Paid documents are bought through the same
 * manual-payment, no-login flow as a paid quiz; once the admin approves, the buyer logs in and reads.
 * Documents are served inline (view-only) through stream(); they are never downloadable.
 */
class PdfLibraryController extends Controller
{
    public function __construct(private readonly AccessService $access) {}

    /** Landing page: the published categories the customer can browse. */
    public function index()
    {
        $categories = PdfCategory::query()->published()
            ->withCount(['pdfs as pdfs_count' => fn ($q) => $q->published()])
            ->orderBy('sort')->orderBy('name')->get()
            ->filter(fn ($c) => $c->pdfs_count > 0)->values();

        // Any published documents with no category still deserve a home.
        $uncategorised = Pdf::query()->published()->whereNull('category_id')->count();

        return view('pdfs.index', compact('categories', 'uncategorised'));
    }

    /** The documents inside one category. */
    public function category(Request $request, PdfCategory $category)
    {
        abort_unless($category->is_published || $request->user()?->isAdmin(), 404);

        $pdfs = Pdf::query()->published()->where('category_id', $category->id)
            ->orderBy('sort')->orderBy('title')->paginate(24);

        return view('pdfs.category', compact('category', 'pdfs'));
    }

    /** A document's detail page: read it (free / owned) or buy it (paid, not owned). */
    public function show(Request $request, Pdf $pdf)
    {
        abort_unless($this->access->pdfIsLive($pdf) || $request->user()?->isAdmin(), 404);
        $pdf->load('category');

        return view('pdfs.show', [
            'pdf' => $pdf,
            'canRead' => $this->access->canViewPdf($request->user(), $pdf),
        ]);
    }

    /** The in-browser reader (view-only). Paid, not-owned documents are sent to the buy page. */
    public function read(Request $request, Pdf $pdf)
    {
        abort_unless($this->access->pdfIsLive($pdf) || $request->user()?->isAdmin(), 404);

        if (! $this->access->canViewPdf($request->user(), $pdf)) {
            return redirect()->route('pdfs.buy', $pdf)
                ->with('info', 'This document is paid. Please purchase it to read.');
        }

        return view('pdfs.read', ['pdf' => $pdf]);
    }

    /** Streams the PDF bytes INLINE (view-only) behind the access gate. Never a download. */
    public function stream(Request $request, Pdf $pdf): StreamedResponse
    {
        abort_unless($this->access->canViewPdf($request->user(), $pdf), 403);
        abort_unless(PdfUploader::exists($pdf->file_path), 404);

        return \Illuminate\Support\Facades\Storage::disk(PdfUploader::DISK)->response(
            $pdf->file_path,
            null,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="document.pdf"',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
            ],
        );
    }
}
