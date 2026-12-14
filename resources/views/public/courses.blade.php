@extends('layouts.app')
@section('title', 'Courses')
@section('meta_description', 'Browse courses and practice quizzes from '.config('app.name').'.')
@section('content')
    @include('public.partials.seo', ['seoTitle' => 'Courses', 'seoDescription' => 'Browse courses and practice quizzes from '.config('app.name').'.'])
    <x-public.page-hero eyebrow="Courses" title="Choose your course" highlight="your course" subtitle="Guided lessons, practice quizzes and answer review in one place." />
    <div class="container-page py-14">
        @if ($courses->isEmpty())
            <x-empty-state title="No courses yet" description="Courses will appear here once they are published." icon="book" />
        @else
            <ul class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($courses as $c)
                    @php $active = $pricing->isDiscountActive($c); @endphp
                    <li class="lift flex flex-col overflow-hidden rounded-3xl border border-line bg-white shadow-card" data-reveal>
                        <div class="on-dark bg-aurora-soft relative overflow-hidden p-6 text-white">
                            <x-aurora :blobs="false" :grid="false" />
                            <x-icon-tile name="academic" tone="cyan" class="relative" />
                            <h2 class="relative mt-4 text-xl font-extrabold text-white"><a href="{{ route('courses.show', $c) }}" class="hover:underline">{{ $c->title }}</a></h2>
                            @if ($label = $c->batchLabel())
                                <span class="relative mt-2 inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-1 text-xs font-bold text-white ring-1 ring-white/25">{{ $label }}</span>
                            @endif
                        </div>
                        <div class="flex flex-1 flex-col p-6">
                            @if ($c->subtitle)<p class="text-slate-600">{{ $c->subtitle }}</p>@endif
                            <p class="mt-3 text-xs font-medium text-slate-600">{{ $c->modules_count }} modules &middot; {{ $c->lessons_count }} lessons</p>
                            <div class="mt-auto pt-5">
                                <p>
                                    <span class="text-3xl font-extrabold tracking-tight text-navy-900 tabular-nums">{{ \App\Support\Money::format($pricing->currentPrice($c)) }}</span>
                                    @if ($active)<span class="ml-1 text-sm text-slate-600 line-through">{{ \App\Support\Money::format($c->price) }}</span>@endif
                                </p>
                                <div class="mt-3 flex gap-2">
                                    <x-button :href="route('courses.show', $c)" variant="outline" size="sm" class="flex-1 justify-center">View course</x-button>
                                    <x-button :href="route('courses.enroll', $c)" variant="amber" size="sm" class="flex-1 justify-center">Enroll</x-button>
                                </div>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
