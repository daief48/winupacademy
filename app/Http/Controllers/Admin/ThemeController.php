<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;
use App\Support\Theme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin → Theme colour: pick the runtime colour theme that recolours the whole site. */
class ThemeController extends AdminController
{
    public function edit()
    {
        return view('admin.theme.edit', [
            'themes' => Theme::all(),
            'active' => Theme::active(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'theme' => ['required', 'string', Rule::in(array_column(Theme::all(), 'key'))],
        ]);

        $changed = $data['theme'] !== Theme::active();
        Setting::set(Theme::SETTING_KEY, $data['theme']);

        $this->log('theme.updated', null, 'Changed site theme colour', ['theme' => $data['theme']]);

        return redirect()->route('admin.theme.edit')
            ->with('success', $changed ? 'Theme saved — the site now uses the '.$data['theme'].' theme.' : 'Nothing changed.');
    }
}
