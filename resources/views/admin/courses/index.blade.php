@extends('layouts.admin')
@section('title', 'Courses')
@section('heading', 'Courses')
@section('actions')
    <x-button :href="route('admin.pricing.index')" variant="outline" size="sm">Pricing</x-button>
    <x-button :href="route('admin.courses.create')" size="sm"><x-icon name="plus" class="size-4" /> New course</x-button>
@endsection

@section('content')
    <x-admin.search placeholder="Search courses by title" :filters="[['name' => 'status', 'label' => 'Status', 'options' => ['published' => 'Published', 'draft' => 'Draft']]]" />

    @if ($courses->isEmpty())
        <x-empty-state title="No courses found" description="Create your first course to start selling." icon="book">
            <x-button :href="route('admin.courses.create')">New course</x-button>
        </x-empty-state>
    @else
        <x-admin.table>
            <x-slot:head><th>Course</th><th>Price</th><th>Content</th><th>Students</th><th>Status</th><th class="text-right">Actions</th></x-slot:head>
            @foreach ($courses as $course)
                <tr>
                    <td class="font-medium text-navy-900">{{ $course->title }}<p class="text-xs font-normal text-slate-500">/{{ $course->slug }}</p></td>
                    <td>
                        @if (app(\App\Services\PricingService::class)->isDiscountActive($course))
                            <span class="font-semibold">{{ \App\Support\Money::format($course->discount_price) }}</span> <s class="text-xs text-slate-500">{{ \App\Support\Money::format($course->price) }}</s>
                        @else
                            {{ \App\Support\Money::format($course->price) }}
                        @endif
                    </td>
                    <td class="text-slate-600">{{ $course->modules_count }} modules, {{ $course->lessons_count }} lessons, {{ $course->quizzes_count }} quizzes</td>
                    <td>{{ $course->active_enrollments_count }}</td>
                    <td><x-badge :variant="$course->is_published ? 'success' : 'neutral'">{{ $course->is_published ? 'Published' : 'Draft' }}</x-badge></td>
                    <td class="space-x-1 text-right whitespace-nowrap">
                        <a href="{{ route('admin.courses.modules.index', $course) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Curriculum</a>
                        <a href="{{ route('admin.courses.edit', $course) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Edit</a>
                        <x-admin.delete :action="route('admin.courses.destroy', $course)" :message="'Delete the course '.$course->title.'? Modules and lessons will be removed.'" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        {{ $courses->links() }}
    @endif
@endsection
