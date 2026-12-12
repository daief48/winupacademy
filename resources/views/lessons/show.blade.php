@extends($user ? 'layouts.dashboard' : 'layouts.app')
@section('title', $lesson->title)
@section('heading', $lesson->title)

@section('content')
@php
    $wrap = $user ? '' : 'container-page py-8';
    $accessSvc = app(\App\Services\AccessService::class);
    $outline = $course->modules()->with('lessons')->get();
    $doneIds = $user ? $user->progress()->pluck('lesson_id')->all() : [];
@endphp
<div class="{{ $wrap }} space-y-6">
    <nav aria-label="Breadcrumb" class="text-sm text-slate-600">
        <a class="font-medium text-brand-700 hover:underline" href="{{ $user ? route('dashboard.course', $course) : route('courses.show', $course) }}">{{ $course->title }}</a>
        <span aria-hidden="true">/</span> {{ $lesson->module->title }}
    </nav>

    @unless ($user)<h1 class="text-2xl font-extrabold text-navy-900 sm:text-3xl">{{ $lesson->title }}</h1>@endunless

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0 space-y-6">
            <article class="rounded-3xl border border-line bg-white p-5 shadow-card sm:p-8">
                @if ($lesson->is_preview && ! $premium)<x-badge variant="info" class="mb-4">Free preview</x-badge>@endif
                @if ($embed)
                    <div class="mb-6 aspect-video overflow-hidden rounded-2xl bg-navy-950 shadow-card">
                        <iframe src="{{ $embed }}" title="{{ $lesson->title }} video" class="size-full" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    </div>
                @endif
                @if ($lesson->summary)<p class="mb-5 border-l-4 border-brand-200 pl-4 text-lg leading-relaxed text-slate-700">{{ $lesson->summary }}</p>@endif
                <div class="prose-winup mx-auto max-w-[68ch] text-[1.0625rem] leading-[1.8] [&_img]:rounded-2xl [&_pre]:overflow-x-auto [&_pre]:rounded-xl [&_pre]:bg-navy-950 [&_pre]:p-4 [&_pre]:text-sm [&_pre]:text-slate-100 [&_table]:block [&_table]:overflow-x-auto">{!! $html !!}</div>

                <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-line pt-5">
                    @if ($premium && $user)
                        <form method="POST" action="{{ route('lessons.complete', [$course, $lesson]) }}">@csrf
                            <x-button type="submit" :variant="$completed ? 'outline' : 'primary'" aria-pressed="{{ $completed ? 'true' : 'false' }}">
                                <x-icon name="check" class="size-4" /> {{ $completed ? 'Completed (undo)' : 'Mark as completed' }}
                            </x-button>
                        </form>
                    @elseif (! $premium)
                        <x-button :href="route('checkout.show', $course)" variant="amber">Upgrade to unlock all lessons</x-button>
                    @endif
                </div>
            </article>

            <nav aria-label="Lesson navigation" class="grid gap-3 sm:grid-cols-2">
                @foreach ([['Previous', $prev], ['Next', $next]] as [$dir, $other])
                    @if ($other)
                        @if ($other->can_view)
                            <a href="{{ route('lessons.show', [$course, $other]) }}" class="lift group flex min-h-16 items-center gap-3 rounded-2xl border border-line bg-white p-4 shadow-card hover:border-brand-300 {{ $dir === 'Next' ? 'sm:flex-row-reverse sm:text-right' : '' }}">
                                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-700"><x-icon name="arrow-right" class="size-5 {{ $dir === 'Previous' ? 'rotate-180' : '' }}" /></span>
                                <span class="min-w-0"><span class="block text-xs font-bold tracking-wide text-slate-600 uppercase">{{ $dir }}</span><span class="block truncate font-semibold text-navy-900">{{ \Illuminate\Support\Str::limit($other->title, 40) }}</span></span>
                            </a>
                        @else
                            <span class="flex min-h-16 items-center gap-3 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-600 {{ $dir === 'Next' ? 'sm:flex-row-reverse sm:text-right' : '' }}"><x-icon name="lock" class="size-5 shrink-0" /> <span class="min-w-0">{{ $dir }}: {{ \Illuminate\Support\Str::limit($other->title, 40) }} (locked)</span></span>
                        @endif
                    @else
                        <span class="hidden sm:block"></span>
                    @endif
                @endforeach
            </nav>
        </div>

        <aside aria-label="Course outline" class="xl:sticky xl:top-24">
            <details open class="group rounded-3xl border border-line bg-white shadow-card">
                <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 text-base font-extrabold text-navy-900 xl:pointer-events-none">
                    <span>Course outline</span>
                    <x-icon name="arrow-right" class="size-4 rotate-90 transition group-open:-rotate-90 xl:hidden" />
                </summary>
                <div class="max-h-[70vh] space-y-4 overflow-y-auto border-t border-line px-3 py-4">
                    @foreach ($outline as $module)
                        <div>
                            <p class="px-2 text-xs font-bold tracking-wide text-slate-600 uppercase">{{ $module->title }}</p>
                            <ul class="mt-1.5 space-y-0.5">
                                @foreach ($module->lessons as $l)
                                    @php
                                        $current = $l->id === $lesson->id;
                                        $l->setRelation('module', $module->setRelation('course', $course));
                                        $open = $accessSvc->canViewLesson($user, $l);
                                        $done = in_array($l->id, $doneIds, true);
                                    @endphp
                                    <li>
                                        @if ($open)
                                            <a href="{{ route('lessons.show', [$course, $l]) }}" @if ($current) aria-current="page" @endif
                                                class="flex min-h-11 items-center gap-2.5 rounded-xl px-2.5 py-2 text-sm font-semibold {{ $current ? 'bg-brand-600 text-white' : 'text-navy-900 hover:bg-brand-50' }}">
                                                @if ($done)<x-icon name="check" class="size-4 shrink-0 {{ $current ? '' : 'text-emerald-700' }}" /><span class="sr-only">Completed:</span>@else<span class="size-4 shrink-0 rounded-full border-2 {{ $current ? 'border-white' : 'border-brand-300' }}" aria-hidden="true"></span>@endif
                                                <span class="min-w-0 flex-1">{{ $l->title }}</span>
                                            </a>
                                        @else
                                            <span class="flex min-h-11 items-center gap-2.5 rounded-xl px-2.5 py-2 text-sm text-slate-600"><x-icon name="lock" class="size-4 shrink-0" /><span class="min-w-0 flex-1">{{ $l->title }}</span><span class="sr-only">(locked)</span></span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </details>
        </aside>
    </div>
</div>
@endsection
