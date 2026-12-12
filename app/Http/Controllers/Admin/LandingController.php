<?php

namespace App\Http\Controllers\Admin;

use App\Models\Faq;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Services\Admin\SettingsSchema;
use App\Services\Admin\SettingsWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The Landing content studio: every landing-page section configured from one place,
 * with a live preview of the real home page beside the editor. One panel per section;
 * each panel saves only its own fields.
 */
class LandingController extends AdminController
{
    public function index(Request $request)
    {
        $groups = SettingsSchema::groupsFor('landing');

        $values = [];
        foreach (SettingsSchema::fieldsFor('landing') as $key => $field) {
            $value = Setting::get($key, $field['default'] ?? null);
            $values[$key] = match ($field['type']) {
                'partners' => SettingsSchema::partnersToText($value),
                'stats' => SettingsSchema::statsToText($value),
                default => $value,
            };
        }

        // Testimonials and FAQs are managed inline as their own studio panels, ordered like their admin index pages.
        $testimonials = Testimonial::query()->orderBy('sort')->orderBy('id')->get();
        $faqs = Faq::query()->orderBy('sort')->orderBy('id')->get();

        // Valid panels: the schema groups plus the inline collection panels.
        $validPanels = array_merge(array_keys($groups), ['testimonials', 'faqs']);
        $active = $request->query('panel');
        if (! is_string($active) || ! in_array($active, $validPanels, true)) {
            $active = (string) array_key_first($groups);
        }

        return view('admin.landing.index', [
            'groups' => $groups,
            'values' => $values,
            'active' => $active,
            'testimonials' => $testimonials,
            'faqs' => $faqs,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $groups = SettingsSchema::groupsFor('landing');
        $panel = (string) $request->input('panel');
        abort_unless(isset($groups[$panel]), 404);

        $fields = [];
        foreach ($groups[$panel]['fields'] as $field) {
            $fields[$field['key']] = $field;
        }

        $changed = SettingsWriter::save($request, $fields);

        $this->log('landing.updated', null, 'Updated landing content: '.$groups[$panel]['title'], ['panel' => $panel, 'keys' => $changed]);

        return redirect()->route('admin.landing.index', ['panel' => $panel])
            ->with('success', $changed ? $groups[$panel]['title'].' saved.' : 'Nothing changed.');
    }
}
