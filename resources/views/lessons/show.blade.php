@extends($user ? 'layouts.dashboard' : 'layouts.app')
@section('title', $lesson->title)
@section('heading', $lesson->title)

@section('content')
@php $wrap = $user ? '' : 'container-page py-8'; @endphp
<div class="{{ $wrap }} space-y-6">
    <nav aria-label="Breadcrumb" class="text-sm text-slate-600">
        <a class="hover:underline" href="{{ $user ? route('dashboard.course', $course) : route('courses.show', $course) }}">{{ $course->title }}</a>
        <span aria-hidden="true">/</span> {{ $lesson->module->title }}
    </nav>

    @unless ($user)<h1 class="text-2xl font-bold text-navy-900">{{ $lesson->title }}</h1>@endunless

    <x-card>
        @if ($lesson->is_preview && ! $premium)<x-badge variant="info" class="mb-3">Free preview</x-badge>@endif
        @if ($embed)
            <div class="mb-5 aspect-video overflow-hidden rounded-xl bg-slate-900">
                <iframe src="{{ $embed }}" title="{{ $lesson->title }} video" class="size-full" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
            </div>
        @endif
        @if ($lesson->summary)<p class="mb-4 text-slate-600">{{ $lesson->summary }}</p>@endif
        <div class="prose-winup">{!! $html !!}</div>

        <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4">
            @if ($premium && $user)
                <form method="POST" action="{{ route('lessons.complete', [$course, $lesson]) }}">@csrf
                    <x-button type="submit" :variant="$completed ? 'outline' : 'primary'" aria-pressed="{{ $completed ? 'true' : 'false' }}">
                        <x-icon name="check" class="size-4" /> {{ $completed ? 'Completed (undo)' : 'Mark as completed' }}
                    </x-button>
                </form>
            @elseif (! $premium)
                <x-button :href="route('checkout.show', $course)">Upgrade to unlock all lessons</x-button>
            @endif
        </div>
    </x-card>

    <nav aria-label="Lesson navigation" class="flex flex-wrap justify-between gap-3">
        @foreach ([['Previous', $prev], ['Next', $next]] as [$dir, $other])
            @if ($other)
                @if ($other->can_view)
                    <x-button :href="route('lessons.show', [$course, $other])" variant="outline">{{ $dir }}: {{ \Illuminate\Support\Str::limit($other->title, 40) }}</x-button>
                @else
                    <span class="inline-flex items-center gap-2 rounded-lg border border-dashed border-slate-300 px-5 py-2.5 text-sm text-slate-500"><x-icon name="lock" class="size-4" /> {{ $dir }}: {{ \Illuminate\Support\Str::limit($other->title, 40) }} (locked)</span>
                @endif
            @else
                <span></span>
            @endif
        @endforeach
    </nav>
</div>
@endsection
