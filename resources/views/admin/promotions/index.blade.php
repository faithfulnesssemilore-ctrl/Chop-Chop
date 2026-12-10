@extends('layouts.admin')

@section('title', 'Promotions')
@section('breadcrumb', 'Promotions')

@section('content')
<section class="admin-panel">
    <div class="admin-panel-header d-flex justify-content-between align-items-center">
        <div>
            <h2>Promotions</h2>
            <p class="admin-subtitle mb-0">Manage campaign codes and checkout discounts.</p>
        </div>
        <a class="admin-button" href="{{ route('admin.promotions.create') }}"><i class="fa-solid fa-plus"></i> New promotion</a>
    </div>
    <div class="admin-panel-body">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr><th>Code</th><th>Name</th><th>Type</th><th>Usage</th><th>Status</th><th>Dates</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($promotions as $promotion)
                        <tr>
                            <td><strong>{{ $promotion->code }}</strong></td>
                            <td>{{ $promotion->name }}</td>
                            <td>{{ $promotion->type === 'percentage' ? $promotion->value.'%' : '₦'.number_format($promotion->value / 100, 2) }}</td>
                            <td>{{ $promotion->used_count }}{{ $promotion->usage_limit ? ' / '.$promotion->usage_limit : '' }}</td>
                            <td>{{ $promotion->is_active ? 'Active' : 'Inactive' }}</td>
                            <td>{{ $promotion->starts_at?->format('M j, Y') ?? 'Any time' }} - {{ $promotion->ends_at?->format('M j, Y') ?? 'No end' }}</td>
                            <td><a class="admin-button secondary" href="{{ route('admin.promotions.edit', $promotion) }}">Edit</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-4">No promotions created.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $promotions->links() }}
    </div>
</section>
@endsection
