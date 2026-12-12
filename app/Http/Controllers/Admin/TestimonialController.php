<?php

namespace App\Http\Controllers\Admin;

use App\Models\Testimonial;
use App\Services\Admin\ImageUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TestimonialController extends AdminController
{
    public function index(Request $request)
    {
        $testimonials = Testimonial::query()
            ->when($request->string('q')->trim()->value(), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', $this->like($t))->orWhere('quote', 'like', $this->like($t))))
            ->when($request->query('status') === 'published', fn ($q) => $q->where('is_published', true))
            ->when($request->query('status') === 'draft', fn ($q) => $q->where('is_published', false))
            ->orderBy('sort')->orderBy('id')->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.testimonials.index', compact('testimonials'));
    }

    public function create()
    {
        return view('admin.testimonials.form', ['testimonial' => new Testimonial(['rating' => 5, 'is_published' => false, 'is_sample' => false])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $testimonial = new Testimonial($this->validated($request, null));
        $testimonial->save();
        $this->log('testimonial.created', $testimonial, "Created testimonial from {$testimonial->name}");

        return $this->redirectAfter($request, 'Testimonial created.');
    }

    public function edit(Testimonial $testimonial)
    {
        return view('admin.testimonials.form', compact('testimonial'));
    }

    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $old = $testimonial->avatar;
        $testimonial->fill($this->validated($request, $testimonial))->save();
        if ($old && $old !== $testimonial->avatar) {
            ImageUploader::delete($old);
        }
        $this->log('testimonial.updated', $testimonial, "Updated testimonial from {$testimonial->name}");

        return redirect()->route('admin.testimonials.index')->with('success', 'Testimonial saved.');
    }

    public function destroy(Request $request, Testimonial $testimonial): RedirectResponse
    {
        ImageUploader::delete($testimonial->avatar);
        $testimonial->delete();
        $this->log('testimonial.deleted', null, "Deleted testimonial from {$testimonial->name}");

        return $this->redirectAfter($request, 'Testimonial deleted.');
    }

    /** Stay inside the Landing studio when the action came from there; otherwise use the normal index. */
    private function redirectAfter(Request $request, string $message): RedirectResponse
    {
        $target = $request->input('from') === 'studio'
            ? route('admin.landing.index', ['panel' => 'testimonials'])
            : route('admin.testimonials.index');

        return redirect($target)->with('success', $message);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Testimonial $testimonial): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:160'],
            'quote' => ['required', 'string', 'max:1500'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'avatar' => ['nullable', ...ImageUploader::RULES],
        ]);

        $avatar = $testimonial?->avatar;
        if ($request->hasFile('avatar')) {
            $avatar = ImageUploader::store($request->file('avatar'), 'testimonials');
        } elseif ($request->boolean('remove_avatar')) {
            $avatar = null;
        }

        return [
            'name' => $data['name'],
            'role' => $data['role'] ?? null,
            'quote' => $data['quote'],
            'rating' => $data['rating'] ?? null,
            'avatar' => $avatar,
            'is_sample' => $request->boolean('is_sample'),
            'is_published' => $request->boolean('is_published'),
            'sort' => $data['sort'] ?? $testimonial?->sort ?? 0,
        ];
    }
}
