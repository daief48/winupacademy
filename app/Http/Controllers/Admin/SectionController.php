<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;
use App\Support\LandingSections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Admin → Landing content → Section visibility: turn each home-page section on or off. */
class SectionController extends AdminController
{
    public function index()
    {
        return view('admin.sections.index', ['sections' => LandingSections::all()]);
    }

    public function update(Request $request): RedirectResponse
    {
        foreach (LandingSections::keys() as $key) {
            // Checkbox names use underscores (hyphens are awkward in HTML form keys).
            $field = 'section_'.str_replace('-', '_', $key);
            Setting::set(LandingSections::settingKey($key), $request->boolean($field));
        }

        $this->log('sections.updated', null, 'Updated customer-page section visibility');

        return redirect()->route('admin.sections.index')->with('success', 'Section visibility saved.');
    }
}
