{{-- Filter bar: <x-admin.search placeholder="Search..." :filters="[['name' => 'status', 'label' => 'Status', 'options' => [...]]]" /> --}}
@props(['placeholder' => 'Search', 'filters' => []])
<form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/70 bg-white p-4 shadow-card" role="search">
    <div class="min-w-48 flex-1">
        <label for="q" class="sr-only">Search</label>
        <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" maxlength="100"
            class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/25 focus:outline-none">
    </div>
    @foreach ($filters as $f)
        <div>
            <label for="f-{{ $f['name'] }}" class="sr-only">{{ $f['label'] }}</label>
            <select id="f-{{ $f['name'] }}" name="{{ $f['name'] }}" class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm shadow-sm">
                <option value="">{{ $f['label'] }}: all</option>
                @foreach ($f['options'] as $k => $v)
                    <option value="{{ $k }}" @selected((string) request($f['name']) === (string) $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
    @endforeach
    {{ $slot }}
    <x-button type="submit" variant="navy">Filter</x-button>
    @if (request()->query())
        <a href="{{ url()->current() }}" class="text-sm font-medium text-brand-700 hover:underline">Reset</a>
    @endif
</form>
