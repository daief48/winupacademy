@extends('layouts.admin')
@section('title', 'Activity log')
@section('heading', 'Admin activity log')

@section('content')
    @if (! $available)
        <x-alert type="warning">The activity log table is missing. Run <code>php artisan migrate</code> to enable it.</x-alert>
    @else
        <x-admin.search placeholder="Search action or description" />
        @if ($logs->isEmpty())
            <x-empty-state title="No activity yet" icon="clock" />
        @else
            <x-admin.table>
                <x-slot:head><th>When</th><th>Admin</th><th>Action</th><th>Details</th><th>IP</th></x-slot:head>
                @foreach ($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap text-slate-600">{{ \Illuminate\Support\Carbon::parse($log->created_at)->format('d M Y H:i') }}</td>
                        <td>{{ $log->actor ?? 'System' }}</td>
                        <td class="font-mono text-xs">{{ $log->action }}</td>
                        <td>{{ $log->description }}</td>
                        <td class="text-slate-500">{{ $log->ip }}</td>
                    </tr>
                @endforeach
            </x-admin.table>
            {{ $logs->links() }}
        @endif
    @endif
@endsection
