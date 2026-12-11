<?php

namespace App\Services\Admin;

use App\Enums\QuestionType;
use App\Models\Quiz;
use InvalidArgumentException;

/**
 * CSV columns: type, text, option_1 .. option_6, correct, explanation, topic, marks.
 * `correct` = option numbers separated by ; or , (e.g. "2" or "1;3"), or "true"/"false" for true_false rows.
 * Valid rows are imported; each invalid row is reported with its line number and the reason.
 */
class QuestionCsvImporter
{
    public const MAX_ROWS = 1000;

    public const HEADERS = ['type', 'text', 'option_1', 'option_2', 'option_3', 'option_4', 'option_5', 'option_6', 'correct', 'explanation', 'topic', 'marks'];

    /** @return array{imported: int, errors: list<array{line: int, message: string}>} */
    public static function import(Quiz $quiz, string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            return ['imported' => 0, 'errors' => [['line' => 0, 'message' => 'The file could not be read.']]];
        }

        $header = fgetcsv($handle, 0, ',', '"', '\\');
        if (! $header) {
            fclose($handle);

            return ['imported' => 0, 'errors' => [['line' => 1, 'message' => 'The file is empty.']]];
        }
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $columns = array_map(fn ($h) => strtolower(trim((string) $h)), $header);
        foreach (['type', 'text', 'correct'] as $required) {
            if (! in_array($required, $columns, true)) {
                fclose($handle);

                return ['imported' => 0, 'errors' => [['line' => 1, 'message' => "Missing required column \"{$required}\". Download the template for the expected layout."]]];
            }
        }

        $imported = 0;
        $errors = [];
        $line = 1;

        while (($cells = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            $line++;
            if ($cells === [null] || count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }
            if ($line - 1 > self::MAX_ROWS) {
                $errors[] = ['line' => $line, 'message' => 'Row limit of '.self::MAX_ROWS.' reached; remaining rows were not read.'];
                break;
            }

            $row = [];
            foreach ($columns as $i => $name) {
                $row[$name] = trim((string) ($cells[$i] ?? ''));
            }

            try {
                [$attributes, $options] = self::parseRow($row);
                QuestionManager::save($quiz, null, $attributes, $options);
                $imported++;
            } catch (InvalidArgumentException $e) {
                $errors[] = ['line' => $line, 'message' => $e->getMessage()];
            }
        }
        fclose($handle);

        return ['imported' => $imported, 'errors' => $errors];
    }

    /** @return array{0: array<string, mixed>, 1: list<array<string, mixed>>} */
    private static function parseRow(array $row): array
    {
        $type = QuestionType::tryFrom(strtolower($row['type'] ?? ''));
        if (! $type) {
            throw new InvalidArgumentException('Unknown type "'.($row['type'] ?? '').'". Use single, multiple or true_false.');
        }
        $text = $row['text'] ?? '';
        if ($text === '' || mb_strlen($text) > 5000) {
            throw new InvalidArgumentException('Question text is required (max 5000 characters).');
        }
        $marks = ($row['marks'] ?? '') === '' ? 1 : $row['marks'];
        if (! is_numeric($marks) || (float) $marks <= 0 || (float) $marks > 100) {
            throw new InvalidArgumentException('Marks must be a number between 0 and 100.');
        }
        $topic = $row['topic'] ?? '';
        if (mb_strlen($topic) > 120) {
            throw new InvalidArgumentException('Topic is limited to 120 characters.');
        }
        $explanation = $row['explanation'] ?? '';
        if (mb_strlen($explanation) > 5000) {
            throw new InvalidArgumentException('Explanation is limited to 5000 characters.');
        }

        $correctRaw = strtolower($row['correct'] ?? '');
        if ($type === QuestionType::TrueFalse) {
            if (! in_array($correctRaw, ['true', 'false'], true)) {
                throw new InvalidArgumentException('For true_false rows, "correct" must be true or false.');
            }
            $options = QuestionManager::normaliseOptions($type, [], $correctRaw === 'true');
        } else {
            $picked = array_filter(array_map('trim', preg_split('/[;,]/', $correctRaw)), fn ($v) => $v !== '');
            $raw = [];
            for ($n = 1; $n <= 6; $n++) {
                $raw[] = ['text' => $row["option_{$n}"] ?? '', 'correct' => in_array((string) $n, $picked, true)];
            }
            foreach ($picked as $p) {
                if (! ctype_digit($p) || (int) $p < 1 || (int) $p > 6 || ($row['option_'.$p] ?? '') === '') {
                    throw new InvalidArgumentException("Correct answer \"{$p}\" does not match a filled option (1-6).");
                }
            }
            $options = QuestionManager::normaliseOptions($type, $raw);
        }

        return [[
            'type' => $type->value,
            'text' => $text,
            'explanation' => $explanation !== '' ? $explanation : null,
            'marks' => $marks,
            'topic' => $topic !== '' ? $topic : null,
            'is_active' => true,
        ], $options];
    }

    public static function template(): string
    {
        $rows = [
            self::HEADERS,
            ['single', 'Which body sets national TVET standards in Bangladesh?', 'NSDA', 'BTEB', 'ICT Division', 'None of these', '', '', '1', 'NSDA coordinates national skills standards.', 'Standards', '1'],
            ['multiple', 'Select all assessment principles.', 'Valid', 'Reliable', 'Random', 'Fair', '', '', '1;2;4', 'Valid, reliable, fair and flexible are principles of assessment.', 'Assessment', '2'],
            ['true_false', 'Competency-based assessment judges evidence against a standard.', '', '', '', '', '', '', 'true', 'Evidence is compared with the unit standard.', 'Assessment', '1'],
        ];
        $out = fopen('php://temp', 'w+');
        foreach ($rows as $r) {
            fputcsv($out, $r, ',', '"', '\\');
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $csv;
    }
}
