{{-- Filter bar: <x-admin.search placeholder="Search..." :filters="[['name' => 'status', 'label' => 'Status', 'options' => [...]]]" /> --}}
@props(['placeholder' => 'Search', 'filters' => []])
<form method="GET" class="admin-filter flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-white p-3 shadow-card sm:p-4" role="search">
    <div class="min-w-48 flex-1">
        <label for="q" class="sr-only">Search</label>
        <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" maxlength="100"
            class="block w-full">
    </div>
    @foreach ($filters as $f)
        <div>
            <label for="f-{{ $f['name'] }}" class="sr-only">{{ $f['label'] }}</label>
            <select id="f-{{ $f['name'] }}" name="{{ $f['name'] }}" class="max-w-full">
                <option value="">{{ $f['label'] }}: all</option>
                @foreach ($f['options'] as $k => $v)
                    <option value="{{ $k }}" @selected((string) request($f['name']) === (string) $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
    @endforeach
    {{ $slot }}
    <x-button type="submit" variant="navy" class="min-h-11">Filter</x-button>
    @if (request()->query())
        <a href="{{ url()->current() }}" class="inline-flex min-h-11 items-center px-2 text-sm font-medium text-brand-700 hover:underline">Reset</a>
    @endif
</form>
