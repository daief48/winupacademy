@if (filled($S('instructor.name')))
    <section class="py-14 sm:py-20">
        <div class="container-page grid items-center gap-8 grid-cols-1 lg:grid-cols-12">
            @if ($S('instructor.photo'))
                <div class="lg:col-span-4" data-reveal>
                    <img src="{{ asset($S('instructor.photo')) }}" alt="{{ $S('instructor.name') }}" loading="lazy" width="400" height="460"
                        class="mx-auto aspect-[6/7] w-full max-w-xs rounded-3xl bg-slate-200 object-cover object-top shadow-card">
                </div>
            @endif
            <div class="lg:col-span-8" data-reveal>
                <p class="text-sm font-semibold tracking-wide text-brand-600 uppercase">Your instructor <span lang="bn" class="ml-1 normal-case">&middot; প্রশিক্ষক</span></p>
                <h2 class="mt-2 text-2xl font-bold text-navy-900 sm:text-3xl">{{ $S('instructor.name') }}</h2>
                @if ($S('instructor.title'))<p class="mt-1 font-medium text-brand-700">{{ $S('instructor.title') }}</p>@endif
                @if ($S('instructor.bio'))<p class="mt-4 max-w-2xl text-lg text-slate-600">{{ $S('instructor.bio') }}</p>@endif
            </div>
        </div>
    </section>
@endif
