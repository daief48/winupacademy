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

    public function seo()
    {
        $values = [];
        foreach (array_keys(SettingsSchema::fieldsFor('seo')) as $key) {
            $values[$key] = Setting::get($key);
        }

        return view('admin.seo.edit', ['groups' => SettingsSchema::groupsFor('seo'), 'values' => $values]);
    }

    public function updateSeo(Request $request): RedirectResponse
    {
        $changed = SettingsWriter::save($request, SettingsSchema::fieldsFor('seo'));

        $this->log('seo.updated', null, 'Updated SEO settings', ['keys' => $changed]);

        return redirect()->route('admin.seo.edit')->with('success', $changed ? 'SEO settings saved.' : 'Nothing changed.');
    }

    public function robots()
    {
        return view('admin.seo.robots', [
            'robots' => Setting::get('seo.robots', ''),
            'default' => \App\Http\Controllers\Site\SeoController::defaultRobots(),
        ]);
    }

    public function updateRobots(Request $request): RedirectResponse
    {
        $changed = SettingsWriter::save($request, SettingsSchema::fieldsFor('robots'));

        $this->log('seo.robots_updated', null, 'Updated robots.txt', ['keys' => $changed]);

        return redirect()->route('admin.seo.robots')->with('success', $changed ? 'robots.txt saved — live at '.route('robots').'.' : 'Nothing changed.');
    }

    public function tracking()
    {
        $values = [];
        foreach (array_keys(SettingsSchema::fieldsFor('tracking')) as $key) {
            $values[$key] = Setting::get($key);
        }

        return view('admin.tracking.edit', ['values' => $values]);
    }

    public function updateTracking(Request $request): RedirectResponse
    {
        $changed = SettingsWriter::save($request, SettingsSchema::fieldsFor('tracking'));

        $this->log('tracking.updated', null, 'Updated tracking & pixels', ['keys' => $changed]);

        return redirect()->route('admin.tracking.edit')->with('success', $changed ? 'Tracking settings saved.' : 'Nothing changed.');
    }
}
