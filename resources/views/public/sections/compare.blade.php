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
    // Admin-editable override: "Feature | Free | Premium" lines. Empty = the dynamic default above.
    $configuredRows = \App\Services\Admin\SettingsSchema::parseCompareRows($S('compare.rows'));
    if ($configuredRows) {
        $rows = $configuredRows;
    }
@endphp
<section id="compare" class="scroll-mt-20 py-16 sm:py-24">
    <div class="container-page">
        <x-public.section-heading center
            :eyebrow="$S('compare.eyebrow') ?: 'Free vs Premium'"
            :title="$S('compare.title') ?: 'What you get with each'"
            :highlight="$S('compare.highlight') ?: 'each'" />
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
                                @php $token = strtolower(trim((string) $cell)); @endphp
                                <td class="px-5 py-3 text-slate-700 {{ $loop->last ? 'bg-brand-50/40' : '' }}">
                                    @if ($token === 'yes')<span class="inline-flex items-center gap-1.5 font-medium text-emerald-700"><x-icon name="check" class="size-4" />Yes</span>
                                    @elseif (in_array($token, ['premium', 'no', 'lock', 'locked'], true))<span class="inline-flex items-center gap-1.5 text-slate-500"><x-icon name="lock" class="size-4" />Premium only</span>
                                    @else{{ $cell }}@endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($course && ! $owns)
            <p class="mt-6 text-center"><x-button :href="route('courses.enroll', $course)" variant="amber" size="lg">{{ $S('compare.cta_text') ?: 'Unlock Premium' }}</x-button></p>
        @endif
    </div>
</section>
