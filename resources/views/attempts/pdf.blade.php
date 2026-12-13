<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $quiz->title }} — Result</title>
<style>
    * { font-family: DejaVu Sans, sans-serif; }
    body { color: #1e293b; font-size: 12px; line-height: 1.5; margin: 0; }
    .wrap { padding: 4px 2px; }
    .brand { font-size: 11px; font-weight: bold; color: #4338ca; letter-spacing: .5px; text-transform: uppercase; }
    h1 { font-size: 20px; margin: 4px 0 2px; }
    .muted { color: #64748b; font-size: 11px; }
    .summary { width: 100%; border-collapse: collapse; margin: 14px 0 6px; }
    .summary td { border: 1px solid #e2e8f0; padding: 8px 10px; text-align: center; }
    .summary .big { font-size: 18px; font-weight: bold; }
    .summary .lbl { font-size: 9px; text-transform: uppercase; letter-spacing: .5px; color: #64748b; }
    .pass { color: #15803d; }
    .fail { color: #b91c1c; }
    .badge { display: inline-block; padding: 1px 7px; border-radius: 8px; font-size: 9px; font-weight: bold; text-transform: uppercase; }
    .b-pass { background: #dcfce7; color: #15803d; }
    .b-fail { background: #fee2e2; color: #b91c1c; }
    .b-correct { background: #dcfce7; color: #15803d; }
    .b-wrong { background: #fee2e2; color: #b91c1c; }
    .b-skipped { background: #f1f5f9; color: #475569; }
    .q { border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 12px; margin: 8px 0; page-break-inside: avoid; }
    .q-head { margin-bottom: 6px; }
    .q-num { font-weight: bold; }
    .opt { padding: 3px 0 3px 16px; }
    .opt-correct { color: #15803d; font-weight: bold; }
    .opt-wrong { color: #b91c1c; }
    .tag { font-size: 9px; }
    .exp { margin-top: 6px; padding: 6px 8px; background: #f8fafc; border-left: 3px solid #cbd5e1; font-size: 11px; }
    hr { border: none; border-top: 2px solid #e2e8f0; margin: 10px 0; }
</style>
</head>
<body>
<div class="wrap">
    <div class="brand">{{ $brandName }}</div>
    <h1>{{ $quiz->title }}</h1>
    <div class="muted">
        {{ $takerName }}
        @if ($attempt->guest_phone) &middot; {{ $attempt->guest_phone }} @endif
        &middot; {{ ($attempt->submitted_at ?? $attempt->updated_at)?->format('d M Y, g:i A') }}
        &middot; Result sheet
    </div>

    <table class="summary">
        <tr>
            <td>
                <div class="big {{ $attempt->passed ? 'pass' : 'fail' }}">{{ rtrim(rtrim(number_format((float) $attempt->percentage, 2), '0'), '.') }}%</div>
                <div class="lbl">Score</div>
            </td>
            <td>
                <div class="big">{{ rtrim(rtrim((string) $attempt->score, '0'), '.') ?: 0 }} / {{ rtrim(rtrim((string) $attempt->max_score, '0'), '.') ?: 0 }}</div>
                <div class="lbl">Marks</div>
            </td>
            <td>
                <div class="big">{{ $attempt->correct_count }}</div>
                <div class="lbl">Correct</div>
            </td>
            <td>
                <div class="big">{{ $attempt->wrong_count }}</div>
                <div class="lbl">Wrong</div>
            </td>
            <td>
                <div class="big">{{ $attempt->skipped_count }}</div>
                <div class="lbl">Skipped</div>
            </td>
            <td>
                <div class="big">
                    <span class="badge {{ $attempt->passed ? 'b-pass' : 'b-fail' }}">{{ $attempt->passed ? 'Passed' : 'Not passed' }}</span>
                </div>
                <div class="lbl">Pass mark {{ rtrim(rtrim((string) $quiz->pass_mark, '0'), '.') }}%</div>
            </td>
        </tr>
    </table>

    <hr>

    @foreach ($items as $item)
        @php $status = $item['status']; @endphp
        <div class="q">
            <div class="q-head">
                <span class="q-num">Q{{ $item['number'] }}.</span>
                <span class="badge b-{{ $status }}">{{ ucfirst($status) }}</span>
                <span class="tag muted">&nbsp;{{ rtrim(rtrim((string) $item['marks_awarded'], '0'), '.') ?: 0 }} / {{ rtrim(rtrim((string) $item['max_marks'], '0'), '.') }} marks</span>
                @if ($item['question']->topic)<span class="tag muted">&middot; {{ $item['question']->topic }}</span>@endif
            </div>
            <div>{{ $item['question']->text }}</div>
            <div style="margin-top:4px;">
                @foreach ($item['options'] as $option)
                    @php
                        $isCorrect = (bool) $option->is_correct;
                        $isSelected = in_array($option->id, $item['selected'], true);
                    @endphp
                    <div class="opt {{ $isCorrect ? 'opt-correct' : ($isSelected ? 'opt-wrong' : '') }}">
                        {{ $isCorrect ? '✔' : ($isSelected ? '✗' : '•') }} {{ $option->text }}
                        @if ($isCorrect)<span class="tag"> (correct answer)</span>@endif
                        @if ($isSelected)<span class="tag"> — your answer</span>@endif
                    </div>
                @endforeach
                @if (empty($item['selected']))
                    <div class="opt muted">— You did not answer this question.</div>
                @endif
            </div>
            @if ($item['question']->explanation)
                <div class="exp"><strong>Explanation:</strong> {{ $item['question']->explanation }}</div>
            @endif
        </div>
    @endforeach
</div>
</body>
</html>
