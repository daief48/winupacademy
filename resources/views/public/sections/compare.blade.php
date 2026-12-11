@php
    $L = $limits;
    $plural = fn (int $n, string $w) => $n.' '.$w.($n === 1 ? '' : 's');
    $rows = [
        ['Free practice quizzes', 'Yes', 'Yes'],
        ['Attempts per free quiz', ($L['guest_attempts'] > 0 ? $plural($L['guest_attempts'], 'attempt').' without an account (up to '.$plural($L['guest_quizzes'], 'quiz').')' : 'Account required').'; '.$plural($L['free_attempts'], 'attempt').' with a free account', 'Unlimited, unless a quiz sets its own limit'],
        ['Premium quizzes and mock tests', 'Locked', 'Yes'],
        ['Preview lessons', 'Yes', 'Yes'],
        ['All course lessons', 'Locked', 'Yes'],
        ['Score and pass/fail result', 'Yes', 'Yes'],
        ['Answer review and explanations', 'Locked', 'Yes'],
        ['Quiz history and progress analytics', 'Locked', 'Yes'],
    ];
@endphp
<section class="py-16 sm:py-24">
    <div class="container-page">
        <x-public.section-heading center eyebrow="Free vs Premium" bn="ফ্রি ও প্রিমিয়াম" title="What you get with each" highlight="each" />
        <div class="mx-auto mt-8 max-w-4xl overflow-x-auto rounded-3xl border border-line bg-white shadow-lift" data-reveal>
            <table class="w-full min-w-[34rem] text-left text-sm">
                <caption class="sr-only">Comparison of free and premium access</caption>
                <thead class="bg-gradient-to-r from-slate-50 to-brand-50 text-navy-900">
                    <tr><th scope="col" class="px-5 py-3 font-semibold">Feature</th><th scope="col" class="px-5 py-3 font-semibold">Free</th><th scope="col" class="px-5 py-3 font-extrabold text-brand-700">Premium</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($rows as [$feature, $free, $premium])
                        <tr>
                            <th scope="row" class="px-5 py-3 font-medium text-navy-900">{{ $feature }}</th>
                            @foreach ([$free, $premium] as $cell)
                                <td class="px-5 py-3 text-slate-700 {{ $loop->last ? 'bg-brand-50/40' : '' }}">
                                    @if ($cell === 'Yes')<span class="inline-flex items-center gap-1.5 font-medium text-emerald-700"><x-icon name="check" class="size-4" />Yes</span>
                                    @elseif ($cell === 'Locked')<span class="inline-flex items-center gap-1.5 text-slate-500"><x-icon name="lock" class="size-4" />Premium only</span>
                                    @else{{ $cell }}@endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($course && ! $owns)
            <p class="mt-6 text-center"><x-button :href="route('checkout.show', $course)" variant="amber" size="lg">Unlock Premium</x-button></p>
        @endif
    </div>
</section>
