@extends('layouts.admin')

@section('title', 'Account Management')
@section('breadcrumb', 'Accounts')

@section('content')
<section class="admin-heading">
    <div>
        <p class="admin-eyebrow">Superadmin workspace</p>
        <h1>Account Management</h1>
        <p class="admin-subtitle">Manage administrator access and account sessions.</p>
    </div>
</section>

<section class="admin-panel">
    <div class="admin-panel-header">
        <h2>{{ number_format($users->total()) }} accounts</h2>
        <form class="admin-search" method="GET" action="{{ route('admin.users.index') }}">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name or email" aria-label="Search accounts">
            <select name="status" aria-label="Filter account status">
                <option value="">All statuses</option>
                @foreach(['active', 'suspended', 'blocked', 'disabled'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <button class="admin-button secondary" type="submit">Filter</button>
        </form>
    </div>

    @if ($errors->any())
        <div class="admin-alert" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Account</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Verified</th>
                    <th><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $account)
                    <tr>
                        <td>
                            <strong>{{ $account->name }}</strong>
                            <div class="text-secondary small">{{ $account->email }}</div>
                        </td>
                        <td>{{ $account->getRoleNames()->implode(', ') ?: 'No role' }}</td>
                        <td><span class="admin-status {{ $account->status === 'active' ? '' : 'draft' }}">{{ ucfirst($account->status) }}</span></td>
                        <td>{{ $account->hasVerifiedEmail() ? 'Yes' : 'No' }}</td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                @if (! auth()->user()->is($account))
                                    <form method="POST" action="{{ route('admin.users.status', $account) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="form-select form-select-sm" aria-label="Change status">
                                            @foreach(['active', 'suspended', 'blocked', 'disabled'] as $status)
                                                <option value="{{ $status }}" @selected($account->status === $status)>{{ ucfirst($status) }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="reason" class="form-control form-control-sm mt-2" maxlength="500" placeholder="Reason (required)" required>
                                        <button class="admin-button secondary mt-2" type="submit">Update status</button>
                                    </form>

                                    <form method="POST" action="{{ route('admin.users.role', $account) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" class="form-select form-select-sm" aria-label="Change role">
                                            @foreach(['customer', 'admin', 'super_admin'] as $role)
                                                <option value="{{ $role }}" @selected($account->hasRole($role))>{{ str($role)->replace('_', ' ')->title() }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="reason" class="form-control form-control-sm mt-2" maxlength="500" placeholder="Reason (required)" required>
                                        <button class="admin-button secondary mt-2" type="submit">Update role</button>
                                    </form>
                                @else
                                    <span class="text-secondary small">Current account</span>
                                @endif

                                <form method="POST" action="{{ route('admin.users.sessions', $account) }}">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="reason" value="Administrative session revocation">
                                    <button class="admin-button secondary" type="submit">
                                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Log out sessions
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-5 text-secondary">No matching accounts found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <div class="p-3">{{ $users->links() }}</div>
    @endif
</section>
@endsection
