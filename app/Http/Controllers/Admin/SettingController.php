<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;
use App\Services\Admin\SettingsSchema;
use App\Services\Admin\SettingsWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingController extends AdminController
{
    public function edit()
    {
        $values = [];
        foreach (SettingsSchema::fieldsFor('settings') as $key => $field) {
            $value = Setting::get($key);
            $values[$key] = $field['type'] === 'partners' ? SettingsSchema::partnersToText($value) : $value;
        }

        return view('admin.settings.edit', ['groups' => SettingsSchema::groupsFor('settings'), 'values' => $values]);
    }

    public function update(Request $request): RedirectResponse
    {
        $changed = SettingsWriter::save($request, SettingsSchema::fieldsFor('settings'));

        $this->log('settings.updated', null, 'Updated site settings', ['keys' => $changed]);

        return redirect()->route('admin.settings.edit')->with('success', $changed ? 'Settings saved.' : 'Nothing changed.');
    }
}
