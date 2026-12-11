@extends('layouts.app')
@section('title', 'Courses')
@section('meta_description', 'Browse courses and practice quizzes from '.config('app.name').'.')
@section('content')
    @include('public.partials.seo', ['seoTitle' => 'Courses', 'seoDescription' => 'Browse courses and practice quizzes from '.config('app.name').'.'])
    <div class="container-page py-12">
        <x-public.section-heading eyebrow="Courses" bn="কোর্সসমূহ" title="Choose your course" />
        @if ($courses->isEmpty())
            <x-empty-state class="mt-8" title="No courses yet" description="Courses will appear here once they are published." icon="book" />
        @else
            <ul class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($courses as $c)
                    @php $active = $pricing->isDiscountActive($c); @endphp
                    <li class="flex flex-col overflow-hidden rounded-2xl bg-white shadow-card ring-1 ring-slate-100" data-reveal>
                        <div class="bg-gradient-to-br from-navy-900 to-brand-600 p-6 text-white">
                            <x-icon name="academic" class="size-8 text-accent" />
                            <h2 class="mt-3 text-xl font-bold text-white"><a href="{{ route('courses.show', $c) }}" class="hover:underline">{{ $c->title }}</a></h2>
                        </div>
                        <div class="flex flex-1 flex-col p-6">
                            @if ($c->subtitle)<p class="text-slate-600">{{ $c->subtitle }}</p>@endif
                            <p class="mt-3 text-xs text-slate-500">{{ $c->modules_count }} modules &middot; {{ $c->lessons_count }} lessons</p>
                            <div class="mt-auto flex items-end justify-between gap-3 pt-5">
                                <p>
                                    <span class="text-2xl font-extrabold text-navy-900">{{ \App\Support\Money::format($pricing->currentPrice($c)) }}</span>
                                    @if ($active)<span class="ml-1 text-sm text-slate-500 line-through">{{ \App\Support\Money::format($c->price) }}</span>@endif
                                </p>
                                <x-button :href="route('courses.show', $c)" size="sm">View course</x-button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
