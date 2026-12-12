{{-- FAQs studio panel: inline list + quick add. Expects $faqs (ordered collection). --}}
@php $fOn = session()->hasOldInput() ? old('is_published') !== null : true; @endphp
<div x-show="active === 'faqs'" x-cloak class="space-y-5">
    <x-card title="FAQs">
        <x-slot:header>
            <a href="{{ route('admin.faqs.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 transition hover:text-brand-700">
                Open full manager <x-icon name="arrow-right" class="size-3.5" />
            </a>
        </x-slot:header>

        @if ($faqs->isEmpty())
            <p class="rounded-xl border border-dashed border-line bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                No FAQs yet. Add your first one below.
            </p>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($faqs as $f)
                    <li class="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                        <span class="mt-0.5 grid size-7 shrink-0 place-items-center rounded-lg bg-brand-50 text-xs font-bold text-brand-700" aria-hidden="true">{{ $f->sort }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-navy-900">{{ $f->question }}</span>
                                <x-badge :variant="$f->is_published ? 'success' : 'neutral'">{{ $f->is_published ? 'Published' : 'Draft' }}</x-badge>
                            </div>
                            <p class="mt-0.5 line-clamp-1 text-xs text-slate-500">{{ $f->answer }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            <a href="{{ route('admin.faqs.edit', $f) }}" class="rounded-lg px-2 py-1 text-xs font-semibold text-brand-700 transition hover:bg-brand-50">Edit</a>
                            <form method="POST" action="{{ route('admin.faqs.destroy', $f) }}" class="inline"
                                x-data x-on:submit="if (! confirm('Delete this FAQ?')) $event.preventDefault()">
                                @csrf @method('DELETE')
                                <input type="hidden" name="from" value="studio">
                                <button type="submit" class="rounded-lg px-2 py-1 text-xs font-semibold text-red-700 transition hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-red-700">Delete</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    {{-- Quick add --}}
    <x-card title="Quick add FAQ">
        <form method="POST" action="{{ route('admin.faqs.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="from" value="studio">
            <input type="hidden" name="panel" value="faqs">
            <x-input id="f_question" name="question" label="Question" required maxlength="255" />
            <x-textarea id="f_answer" name="answer" label="Answer" rows="3" required />
            <div>
                <label for="f_is_published" class="inline-flex items-center gap-2.5 text-sm text-slate-700">
                    <input type="checkbox" name="is_published" id="f_is_published" value="1" @checked($fOn) class="size-4 rounded border-slate-300 text-brand-600 focus:ring-2 focus:ring-brand-600/30">
                    <span>Publish now</span>
                </label>
            </div>
            <div class="flex justify-end">
                <x-button type="submit" size="sm"><x-icon name="plus" class="size-4" /> Add FAQ</x-button>
            </div>
        </form>
    </x-card>
</div>
