<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->with('roles')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->trim()->toString();
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function updateStatus(Request $request, User $user, AuditLogService $audit): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([
                User::STATUS_ACTIVE,
                User::STATUS_SUSPENDED,
                User::STATUS_BLOCKED,
                User::STATUS_DISABLED,
            ])],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $user, $validated, $audit): void {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->guardFinalSuperAdminStatusChange($lockedUser, $validated['status']);
            $previousStatus = $lockedUser->status;
            $lockedUser->update(['status' => $validated['status']]);

            if ($validated['status'] !== User::STATUS_ACTIVE) {
                $this->invalidateSessions($lockedUser);
            }

            $audit->record(
                $request->user(),
                'user.status_changed',
                $lockedUser,
                $validated['reason'],
                ['status' => $previousStatus],
                ['status' => $validated['status']],
                $request,
            );
        }, attempts: 3);

        $message = 'Account status changed to '.$validated['status'].'.';

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'message' => $message, 'account_status' => $validated['status']]);
        }

        return back()->with('status', $message);
    }

    public function updateRole(Request $request, User $user, AuditLogService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(['customer', 'admin', 'super_admin'])],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $user, $validated, $audit): void {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($lockedUser->is($request->user())) {
                throw ValidationException::withMessages(['role' => 'You cannot change your own role.']);
            }

            if ($lockedUser->hasRole('super_admin') && $validated['role'] !== 'super_admin') {
                $activeSuperAdminCount = User::role('super_admin')
                    ->where('status', User::STATUS_ACTIVE)
                    ->lockForUpdate()
                    ->count();
                if ($lockedUser->status === User::STATUS_ACTIVE && $activeSuperAdminCount <= 1) {
                    throw ValidationException::withMessages(['role' => 'The final active superadmin cannot be demoted.']);
                }
            }

            $previousRoles = $lockedUser->getRoleNames()->sort()->values()->all();
            $lockedUser->syncRoles([$validated['role']]);
            $audit->record(
                $request->user(),
                'user.role_changed',
                $lockedUser,
                $validated['reason'],
                ['roles' => $previousRoles],
                ['roles' => [$validated['role']]],
                $request,
            );
        }, attempts: 3);

        return back()->with('status', 'Account role changed to '.$validated['role'].'.');
    }

    public function logoutSessions(Request $request, User $user, AuditLogService $audit): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $user, $validated, $audit): void {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->invalidateSessions($lockedUser);
            $audit->record(
                $request->user(),
                'user.sessions_logged_out',
                $lockedUser,
                $validated['reason'],
                [],
                ['sessions_revoked' => true],
                $request,
            );
        }, attempts: 3);

        $message = 'All sessions for '.$user->email.' were logged out.';

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'message' => $message]);
        }

        return back()->with('status', $message);
    }

    private function guardFinalSuperAdminStatusChange(User $user, string $status): void
    {
        if ($status !== User::STATUS_ACTIVE && $user->hasRole('super_admin') && User::role('super_admin')->where('status', User::STATUS_ACTIVE)->count() <= 1) {
            throw ValidationException::withMessages([
                'status' => 'The final active superadmin cannot be suspended, blocked or disabled.',
            ]);
        }
    }

    private function invalidateSessions(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->forceFill(['remember_token' => null])->saveQuietly();
    }
}
