{{-- <x-admin.delete :action="route(...)" message="Delete this course?" /> : DELETE form with a confirmation prompt. --}}
@props(['action', 'message' => 'Delete this item? This cannot be undone.', 'label' => 'Delete', 'note' => false])
<form method="POST" action="{{ $action }}" class="inline" x-data x-on:submit="if (! confirm(@js($message))) $event.preventDefault()" data-confirm="{{ $message }}">
    @csrf @method('DELETE')
    @if ($note)
        <input type="text" name="note" maxlength="500" placeholder="Note (optional)" aria-label="Note" class="mr-1 w-40 rounded-lg border border-slate-300 px-2 py-1 text-xs">
    @endif
    <button type="submit" class="inline-flex min-h-9 items-center rounded-lg px-2.5 py-1 text-sm font-semibold text-red-700 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-red-700">{{ $label }}</button>
</form>
