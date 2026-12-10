@if ($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<form method="POST" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST') @method($method) @endif
    <div class="admin-form-grid">
        <div class="admin-field">
            <label for="promotion-code">Code</label>
            <input id="promotion-code" name="code" maxlength="50" value="{{ old('code', $promotion?->code) }}" placeholder="SAVE10" required>
        </div>
        <div class="admin-field">
            <label for="promotion-name">Name</label>
            <input id="promotion-name" name="name" maxlength="120" value="{{ old('name', $promotion?->name) }}" required>
        </div>
        <div class="admin-field full">
            <label for="promotion-description">Description</label>
            <textarea id="promotion-description" name="description" maxlength="500" rows="3">{{ old('description', $promotion?->description) }}</textarea>
        </div>
        <div class="admin-field">
            <label for="promotion-type">Type</label>
            <select id="promotion-type" name="type" required>
                <option value="fixed" @selected(old('type', $promotion?->type) === 'fixed')>Fixed amount (cents)</option>
                <option value="percentage" @selected(old('type', $promotion?->type) === 'percentage')>Percentage</option>
            </select>
        </div>
        <div class="admin-field">
            <label for="promotion-value">Value</label>
            <input id="promotion-value" name="value" type="number" min="1" value="{{ old('value', $promotion?->value) }}" required>
            <span class="text-secondary small">Percentage: 1-100. Fixed: amount in cents.</span>
        </div>
        <div class="admin-field">
            <label for="minimum-order">Minimum order (cents)</label>
            <input id="minimum-order" name="minimum_order_cents" type="number" min="0" value="{{ old('minimum_order_cents', $promotion?->minimum_order_cents ?? 0) }}">
        </div>
        <div class="admin-field">
            <label for="maximum-discount">Maximum discount (cents)</label>
            <input id="maximum-discount" name="maximum_discount_cents" type="number" min="1" value="{{ old('maximum_discount_cents', $promotion?->maximum_discount_cents) }}">
        </div>
        <div class="admin-field">
            <label for="usage-limit">Global usage limit</label>
            <input id="usage-limit" name="usage_limit" type="number" min="1" value="{{ old('usage_limit', $promotion?->usage_limit) }}">
        </div>
        <div class="admin-field">
            <label for="per-user-limit">Per-user limit</label>
            <input id="per-user-limit" name="per_user_limit" type="number" min="1" value="{{ old('per_user_limit', $promotion?->per_user_limit) }}">
        </div>
        <div class="admin-field">
            <label for="starts-at">Starts at</label>
            <input id="starts-at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $promotion?->starts_at?->format('Y-m-d\TH:i')) }}">
        </div>
        <div class="admin-field">
            <label for="ends-at">Ends at</label>
            <input id="ends-at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $promotion?->ends_at?->format('Y-m-d\TH:i')) }}">
        </div>
        <div class="admin-field full">
            <label class="d-flex align-items-center gap-2" for="is-active">
                <input id="is-active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $promotion?->is_active ?? true)) style="width:auto;min-height:auto">
                Promotion is active
            </label>
        </div>
    </div>
    <div class="admin-form-actions">
        <a class="admin-button secondary" href="{{ route('admin.promotions.index') }}">Cancel</a>
        <button class="admin-button" type="submit">Save promotion</button>
    </div>
</form>
