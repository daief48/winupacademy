<?php

namespace App\Http\Controllers\Admin;

use App\Models\SitemapUrl;
use App\Services\SitemapBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SitemapController extends AdminController
{
    public function index()
    {
        return view('admin.sitemap.index', [
            'xml' => SitemapBuilder::xml(),
            'autoCount' => count(SitemapBuilder::autoUrls()),
            'total' => count(SitemapBuilder::urls()),
            'urls' => SitemapUrl::orderByDesc('priority')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'loc' => ['required', 'string', 'max:500'],
            'priority' => ['required', 'numeric', 'between:0.1,1'],
            'changefreq' => ['required', 'in:always,hourly,daily,weekly,monthly,yearly,never'],
        ]);

        // Store as a normalised leading-slash path, or keep an absolute URL as given.
        $data['loc'] = str_starts_with($data['loc'], 'http')
            ? rtrim($data['loc'], '/ ')
            : '/'.trim(parse_url($data['loc'], PHP_URL_PATH) ?: $data['loc'], '/ ');
        $data['priority'] = number_format((float) $data['priority'], 1, '.', '');
        $data['is_active'] = true;

        $url = SitemapUrl::updateOrCreate(['loc' => $data['loc']], $data);
        $this->log('sitemap.url_saved', $url, 'Saved sitemap URL', ['loc' => $data['loc']]);

        return back()->with('success', "URL added to the sitemap: {$data['loc']}");
    }

    public function toggle(SitemapUrl $sitemap_url): RedirectResponse
    {
        $sitemap_url->update(['is_active' => ! $sitemap_url->is_active]);

        return back()->with('success', $sitemap_url->is_active ? 'URL enabled.' : 'URL removed from the sitemap.');
    }

    public function destroy(SitemapUrl $sitemap_url): RedirectResponse
    {
        $this->log('sitemap.url_deleted', $sitemap_url, 'Deleted sitemap URL', ['loc' => $sitemap_url->loc]);
        $sitemap_url->delete();

        return back()->with('success', 'URL deleted.');
    }
}
