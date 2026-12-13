@extends('layouts.admin')
@section('title', 'Tracking & Pixels')
@section('heading', 'Tracking & Pixels')

@php
    // Provider cards. Each maps to a bool "enabled" key and a text "id" key in the tracking context.
    $providers = [
        [
            'name' => 'Google Tag Manager',
            'enabled' => 'tracking.gtm_enabled',
            'id' => 'tracking.gtm_id',
            'label' => 'Container ID',
            'placeholder' => 'GTM-XXXXXXX',
            'hint' => 'From tagmanager.google.com → your container (top bar). Recommended if you manage several tags from one place.',
        ],
        [
            'name' => 'Google Analytics 4',
            'enabled' => 'tracking.ga4_enabled',
            'id' => 'tracking.ga4_id',
            'label' => 'Measurement ID',
            'placeholder' => 'G-XXXXXXXXXX',
            'hint' => 'From Analytics → Admin → Data streams. Skip this if GA4 already runs inside Tag Manager, or it is counted twice.',
        ],
        [
            'name' => 'Meta (Facebook) Pixel',
            'enabled' => 'tracking.fb_pixel_enabled',
            'id' => 'tracking.fb_pixel_id',
            'label' => 'Pixel ID',
            'placeholder' => '123456789012345',
            'hint' => 'The 15–16 digit number from Meta Events Manager → Data sources.',
        ],
        [
            'name' => 'TikTok Pixel',
            'enabled' => 'tracking.tiktok_enabled',
            'id' => 'tracking.tiktok_id',
            'label' => 'Pixel ID',
            'placeholder' => 'CXXXXXXXXXXXXXXXXXXX',
            'hint' => 'The pixel code from TikTok Ads → Events → Web events.',
        ],
    ];
@endphp

@section('content')
    <form method="POST" action="{{ route('admin.tracking.update') }}" class="space-y-6">
        @csrf @method('PUT')

        <x-card>
            <div class="flex items-start gap-3">
                <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon name="info" class="size-5" /></span>
                <div class="text-sm text-slate-600">
                    <p class="font-semibold text-navy-900">How this works</p>
                    <p class="mt-1">These tags load on the <strong>public website only</strong> — never inside the admin panel. Each one is added to your pages only when it is <strong>switched on</strong> and its ID is <strong>filled in and valid</strong>, so a half-finished entry can never break the site.</p>
                </div>
            </div>
        </x-card>

        <div class="grid gap-6 md:grid-cols-2">
            @foreach ($providers as $p)
                @php $idField = \App\Services\Admin\SettingsSchema::id($p['id']); @endphp
                <x-card :title="$p['name']">
                    <div class="space-y-4">
                        <x-admin.toggle :name="\App\Services\Admin\SettingsSchema::id($p['enabled'])" label="Enabled"
                            :checked="(bool) ($values[$p['enabled']] ?? false)" />
                        <x-input :name="$idField" :label="$p['label']" :value="$values[$p['id']] ?? ''"
                            :placeholder="$p['placeholder']" :hint="$p['hint']" />
                    </div>
                </x-card>
            @endforeach
        </div>

        <x-admin.form-actions>
            <x-button type="submit">Save tracking settings</x-button>
            <x-button variant="outline" :href="url('/')" target="_blank" rel="noopener">Open public site</x-button>
        </x-admin.form-actions>
    </form>
@endsection
