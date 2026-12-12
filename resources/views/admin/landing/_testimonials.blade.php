{{-- Testimonials studio panel: inline list + quick add. Expects $testimonials (ordered collection). --}}
@php $tOn = session()->hasOldInput() ? old('is_published') !== null : false; @endphp
<div x-show="active === 'testimonials'" x-cloak class="space-y-5">
    <x-card title="Testimonials">
        <x-slot:header>
            <a href="{{ route('admin.testimonials.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 transition hover:text-brand-700">
                Open full manager <x-icon name="arrow-right" class="size-3.5" />
            </a>
        </x-slot:header>

        @if ($testimonials->isEmpty())
            <p class="rounded-xl border border-dashed border-line bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                No testimonials yet. Add your first one below.
            </p>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($testimonials as $t)
                    <li class="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                        <span class="mt-0.5 grid size-9 shrink-0 place-items-center overflow-hidden rounded-full bg-gradient-to-br from-accent to-brand-700 text-sm font-bold text-white ring-2 ring-white">
                            @if ($t->avatar)
                                <img src="{{ asset($t->avatar) }}" alt="" class="size-9 object-cover" loading="lazy">
                            @else
                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($t->name, 0, 1)) }}
                            @endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="truncate text-sm font-semibold text-navy-900">{{ $t->name }}</span>
                                <x-badge :variant="$t->is_published ? 'success' : 'neutral'">{{ $t->is_published ? 'Published' : 'Draft' }}</x-badge>
                                @if ($t->is_sample)<x-badge variant="warning">Sample</x-badge>@endif
                            </div>
                            <p class="mt-0.5 line-clamp-2 text-xs text-slate-500">&ldquo;{{ $t->quote }}&rdquo;</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            <a href="{{ route('admin.testimonials.edit', $t) }}" class="rounded-lg px-2 py-1 text-xs font-semibold text-brand-700 transition hover:bg-brand-50">Edit</a>
                            <form method="POST" action="{{ route('admin.testimonials.destroy', $t) }}" class="inline"
                                x-data x-on:submit="if (! confirm('Delete this testimonial?')) $event.preventDefault()">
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
    <x-card title="Quick add testimonial">
        <form method="POST" action="{{ route('admin.testimonials.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="from" value="studio">
            <input type="hidden" name="panel" value="testimonials">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input id="t_name" name="name" label="Name" required maxlength="120" />
                <x-input id="t_role" name="role" label="Role / company" maxlength="160" />
            </div>
            <x-textarea id="t_quote" name="quote" label="Quote" rows="3" required />
            <div class="grid items-end gap-4 sm:grid-cols-2">
                <x-input id="t_rating" name="rating" label="Rating (1-5)" type="number" min="1" max="5" value="5" />
                <div class="pb-3">
                    <label for="t_is_published" class="inline-flex items-center gap-2.5 text-sm text-slate-700">
                        <input type="checkbox" name="is_published" id="t_is_published" value="1" @checked($tOn) class="size-4 rounded border-slate-300 text-brand-600 focus:ring-2 focus:ring-brand-600/30">
                        <span>Publish now</span>
                    </label>
                </div>
            </div>
            <div class="flex justify-end">
                <x-button type="submit" size="sm"><x-icon name="plus" class="size-4" /> Add testimonial</x-button>
            </div>
        </form>
    </x-card>
</div>
