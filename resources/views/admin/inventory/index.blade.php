@extends('layouts.admin')

@section('title', 'Inventory')
@section('breadcrumb', 'Inventory')

@section('content')
<section class="admin-heading">
    <div>
        <p class="admin-eyebrow">Stock control</p>
        <h1>Inventory</h1>
        <p class="admin-subtitle">Track sellable stock and record every manual adjustment.</p>
    </div>
</section>

@if ($errors->any())
    <div class="admin-alert" role="alert">{{ $errors->first() }}</div>
@endif

<section class="admin-panel mb-3">
    <div class="admin-panel-header"><h2>{{ number_format($inventory->total()) }} variants</h2></div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Product / variant</th><th>SKU</th><th>On hand</th><th>Reserved</th><th>Available</th><th>Low-stock level</th><th>Adjust stock</th></tr></thead>
            <tbody>
                @forelse ($inventory as $record)
                    <tr>
                        <td><strong>{{ $record->variant->product->name }}</strong><div class="text-secondary small">{{ $record->variant->title }}</div></td>
                        <td>{{ $record->variant->sku }}</td>
                        <td>{{ number_format($record->quantity_on_hand) }}</td>
                        <td>{{ number_format($record->reserved_quantity) }}</td>
                        <td>
                            <span class="admin-status {{ $record->available_quantity <= $record->low_stock_threshold ? 'draft' : '' }}">{{ number_format($record->available_quantity) }}</span>
                            @if ($record->available_quantity <= $record->low_stock_threshold)<div class="text-secondary small">Low stock</div>@endif
                        </td>
                        <td>{{ number_format($record->low_stock_threshold) }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.inventory.adjust', $record->variant) }}" class="d-grid gap-2" style="min-width: 190px">
                                @csrf
                                <label class="visually-hidden" for="delta-{{ $record->id }}">Quantity change for {{ $record->variant->sku }}</label>
                                <input id="delta-{{ $record->id }}" class="form-control form-control-sm" type="number" name="quantity_delta" min="-4294967295" max="4294967295" step="1" placeholder="+ received / - removed" required>
                                <label class="visually-hidden" for="reason-{{ $record->id }}">Adjustment reason for {{ $record->variant->sku }}</label>
                                <input id="reason-{{ $record->id }}" class="form-control form-control-sm" type="text" name="reason" maxlength="255" placeholder="Reason" required>
                                <button class="admin-button secondary" type="submit">Record adjustment</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-5 text-secondary">No variant inventory records yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($inventory->hasPages())<div class="p-3">{{ $inventory->links() }}</div>@endif
</section>

<section class="admin-panel">
    <div class="admin-panel-header"><h2>Recent inventory movements</h2></div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>When</th><th>Product / variant</th><th>Change</th><th>Reason</th><th>Recorded by</th></tr></thead>
            <tbody>
                @forelse ($movements as $movement)
                    <tr>
                        <td>{{ $movement->created_at->format('M j, Y H:i') }}</td>
                        <td>{{ $movement->variant->product->name }}<div class="text-secondary small">{{ $movement->variant->sku }}</div></td>
                        <td>{{ $movement->quantity > 0 ? '+' : '' }}{{ number_format($movement->quantity) }}</td>
                        <td>{{ $movement->reason }}</td>
                        <td>{{ $movement->actor?->name ?? 'System' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-4 text-secondary">No stock movements recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
