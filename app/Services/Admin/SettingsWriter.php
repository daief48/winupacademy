<?php

namespace App\Services\Admin;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Validates and persists a set of key/value settings fields from a submitted form.
 * Shared by the Site settings page and the Landing content studio so each context
 * can save only its own fields (a partial form never blanks fields it did not show).
 */
class SettingsWriter
{
    /**
     * @param  array<string, array<string, mixed>>  $fields  keyed by setting key (one context, or one panel)
     * @return list<string> the keys whose value actually changed
     */
    public static function save(Request $request, array $fields): array
    {
        $rules = [];
        foreach ($fields as $key => $field) {
            $id = SettingsSchema::id($key);
            $rules[$id] = match ($field['type']) {
                'bool' => ['sometimes', 'boolean'],
                'image' => ['nullable', ...ImageUploader::RULES],
                'partners' => ['nullable', 'string', 'max:3000'],
                'stats' => ['nullable', 'string', 'max:1000'],
                default => $field['rules'],
            };
        }
        $data = $request->validate($rules);

        // Partners need a shape check beyond the string rule.
        $partners = null;
        if (isset($fields['partners'])) {
            $partners = SettingsSchema::parsePartners($data[SettingsSchema::id('partners')] ?? null);
            foreach ($partners as $i => $p) {
                if ($p['name'] === '' || mb_strlen($p['name']) > 80 || ! preg_match('#^(images|storage)/[A-Za-z0-9_\-./]+$#', $p['logo']) || str_contains($p['logo'], '..')) {
                    throw ValidationException::withMessages([SettingsSchema::id('partners') => 'Partner line '.($i + 1).' must look like "Name | images/partners/logo.png".']);
                }
            }
        }

        $changed = [];
        foreach ($fields as $key => $field) {
            $id = SettingsSchema::id($key);
            switch ($field['type']) {
                case 'bool':
                    $value = $request->boolean($id);
                    break;
                case 'number':
                    $value = (int) $data[$id];
                    break;
                case 'partners':
                    $value = $partners;
                    break;
                case 'stats':
                    $value = SettingsSchema::parseStats($data[$id] ?? null);
                    break;
                case 'image':
                    if (! $request->hasFile($id)) {
                        continue 2;
                    }
                    ImageUploader::delete(Setting::get($key));
                    $value = ImageUploader::store($request->file($id), $field['dir'] ?? 'site');
                    break;
                default:
                    $value = trim((string) ($data[$id] ?? ''));
            }
            if (Setting::get($key) !== $value) {
                Setting::set($key, $value);
                $changed[] = $key;
            }
        }

        return $changed;
    }
}
