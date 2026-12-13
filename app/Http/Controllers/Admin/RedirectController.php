<?php

namespace App\Http\Controllers\Admin;

use App\Http\Middleware\ApplyRedirects;
use App\Models\Redirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RedirectController extends AdminController
{
    public function index()
    {
        return view('admin.redirects.index', ['redirects' => Redirect::latest()->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_path' => ['required', 'string', 'max:300'],
            'to_url' => ['required', 'string', 'max:500'],
            'status_code' => ['required', 'in:301,302'],
        ]);

        // Store the source as a normalised leading-slash path.
        $data['from_path'] = '/'.trim(parse_url($data['from_path'], PHP_URL_PATH) ?: $data['from_path'], '/ ');
        $data['is_active'] = true;

        // Admin and API paths are never redirected (the middleware skips them), so refuse
        // a rule that would silently do nothing rather than store a confusing entry.
        if (preg_match('#^/(admin|api)(/|$)#i', $data['from_path'])) {
            return back()->withInput()->with('error', 'The admin panel (/admin…) and API (/api…) paths cannot be redirected.');
        }

        // A rule pointing at its own path would loop.
        $to = $data['to_url'];
        $toPath = str_starts_with($to, 'http') ? rtrim((string) parse_url($to, PHP_URL_PATH), '/') : '/'.trim($to, '/ ');
        if ($toPath === $data['from_path']) {
            return back()->withInput()->with('error', 'The source and destination are the same path.');
        }

        $redirect = Redirect::updateOrCreate(['from_path' => $data['from_path']], $data);
        $this->log('redirect.saved', $redirect, 'Saved redirect', ['from' => $data['from_path'], 'to' => $data['to_url']]);

        return back()->with('success', "Redirect saved: {$data['from_path']} → {$data['to_url']}");
    }

    public function toggle(Redirect $redirect): RedirectResponse
    {
        $redirect->update(['is_active' => ! $redirect->is_active]);
        $this->log('redirect.toggled', $redirect, 'Toggled redirect', ['active' => $redirect->is_active]);

        return back()->with('success', $redirect->is_active ? 'Redirect enabled.' : 'Redirect disabled.');
    }

    public function destroy(Redirect $redirect): RedirectResponse
    {
        $this->log('redirect.deleted', $redirect, 'Deleted redirect', ['from' => $redirect->from_path]);
        $redirect->delete();

        return back()->with('success', 'Redirect deleted.');
    }

    /** Paths that cannot be redirected, for the view to explain. */
    public function protectedPaths(): array
    {
        return ApplyRedirects::PROTECTED_PATHS;
    }
}
