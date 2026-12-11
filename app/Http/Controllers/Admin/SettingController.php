<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;
use App\Services\Admin\ImageUploader;
use App\Services\Admin\SettingsSchema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SettingController extends AdminController
{
    public function edit()
    {
        $values = [];
        foreach (SettingsSchema::fields() as $key => $field) {
            $value = Setting::get($key);
            $values[$key] = $field['type'] === 'partners' ? SettingsSchema::partnersToText($value) : $value;
        }

        return view('admin.settings.edit', ['groups' => SettingsSchema::groups(), 'values' => $values]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (SettingsSchema::fields() as $key => $field) {
            $id = SettingsSchema::id($key);
            $rules[$id] = match ($field['type']) {
                'bool' => ['sometimes', 'boolean'],
                'image' => ['nullable', ...ImageUploader::RULES],
                'partners' => ['nullable', 'string', 'max:3000'],
                default => $field['rules'],
            };
        }
        $data = $request->validate($rules);

        $partners = SettingsSchema::parsePartners($data[SettingsSchema::id('partners')] ?? null);
        foreach ($partners as $i => $p) {
            if ($p['name'] === '' || mb_strlen($p['name']) > 80 || ! preg_match('#^(images|storage)/[A-Za-z0-9_\-./]+$#', $p['logo']) || str_contains($p['logo'], '..')) {
                throw ValidationException::withMessages([SettingsSchema::id('partners') => 'Partner line '.($i + 1).' must look like "Name | images/partners/logo.png".']);
            }
        }

        $changed = [];
        foreach (SettingsSchema::fields() as $key => $field) {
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

        $this->log('settings.updated', null, 'Updated site settings', ['keys' => $changed]);

        return redirect()->route('admin.settings.edit')->with('success', $changed ? 'Settings saved.' : 'Nothing changed.');
    }
}
