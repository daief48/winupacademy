<?php

namespace App\Http\Controllers\Admin;

use App\Models\Faq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FaqController extends AdminController
{
    public function index(Request $request)
    {
        $faqs = Faq::query()
            ->when($request->string('q')->trim()->value(), fn ($q, $t) => $q->where(fn ($w) => $w->where('question', 'like', $this->like($t))->orWhere('answer', 'like', $this->like($t))))
            ->when($request->query('status') === 'published', fn ($q) => $q->where('is_published', true))
            ->when($request->query('status') === 'draft', fn ($q) => $q->where('is_published', false))
            ->orderBy('sort')->orderBy('id')->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.faqs.index', compact('faqs'));
    }

    public function create()
    {
        return view('admin.faqs.form', ['faq' => new Faq(['is_published' => true, 'sort' => (int) Faq::max('sort') + 1])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $faq = new Faq($this->validated($request));
        $faq->save();
        $this->log('faq.created', $faq, 'Created FAQ');

        return $this->redirectAfter($request, 'FAQ created.');
    }

    public function edit(Faq $faq)
    {
        return view('admin.faqs.form', compact('faq'));
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $faq->fill($this->validated($request))->save();
        $this->log('faq.updated', $faq, 'Updated FAQ');

        return redirect()->route('admin.faqs.index')->with('success', 'FAQ saved.');
    }

    public function destroy(Request $request, Faq $faq): RedirectResponse
    {
        $faq->delete();
        $this->log('faq.deleted', null, 'Deleted FAQ');

        return $this->redirectAfter($request, 'FAQ deleted.');
    }

    /** Stay inside the Landing studio when the action came from there; otherwise use the normal index. */
    private function redirectAfter(Request $request, string $message): RedirectResponse
    {
        $target = $request->input('from') === 'studio'
            ? route('admin.landing.index', ['panel' => 'faqs'])
            : route('admin.faqs.index');

        return redirect($target)->with('success', $message);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:5000'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        return ['question' => $data['question'], 'answer' => $data['answer'], 'sort' => $data['sort'] ?? 0, 'is_published' => $request->boolean('is_published')];
    }
}
