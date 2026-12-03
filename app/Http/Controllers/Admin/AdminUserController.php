<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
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

    public function updateStatus(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([
                User::STATUS_ACTIVE,
                User::STATUS_SUSPENDED,
                User::STATUS_BLOCKED,
                User::STATUS_DISABLED,
            ])],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->guardFinalSuperAdminStatusChange($user, $validated['status']);

        $previousStatus = $user->status;
        $user->update(['status' => $validated['status']]);

        if ($validated['status'] !== User::STATUS_ACTIVE) {
            $this->invalidateSessions($user);
        }

        $this->writeAuditLog(
            $request,
            'user.status_changed',
            $user,
            [
                'previous_status' => $previousStatus,
                'status' => $validated['status'],
                'reason' => $validated['reason'] ?? null,
            ]
        );

        $message = 'Account status changed to '.$validated['status'].'.';

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'message' => $message, 'account_status' => $validated['status']]);
        }

        return back()->with('status', $message);
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(['customer', 'admin', 'super_admin'])],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($request->user()->is($user)) {
            throw ValidationException::withMessages(['role' => 'You cannot change your own role.']);
        }

        if ($user->hasRole('super_admin') && $validated['role'] !== 'super_admin') {
            $superAdminCount = User::role('super_admin')->count();
            if ($superAdminCount <= 1) {
                throw ValidationException::withMessages(['role' => 'The final active superadmin cannot be demoted.']);
            }
        }

        $previousRoles = $user->getRoleNames()->sort()->values()->all();
        $user->syncRoles([$validated['role']]);

        $this->writeAuditLog(
            $request,
            'user.role_changed',
            $user,
            [
                'previous_roles' => $previousRoles,
                'role' => $validated['role'],
                'reason' => $validated['reason'] ?? null,
            ]
        );

        return back()->with('status', 'Account role changed to '.$validated['role'].'.');
    }

    public function logoutSessions(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $this->invalidateSessions($user);

        $this->writeAuditLog($request, 'user.sessions_logged_out', $user, [
            'reason' => $request->input('reason'),
        ]);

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

    private function writeAuditLog(Request $request, string $action, User $subject, array $changes): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'subject_type' => $subject::class,
            'subject_id' => $subject->id,
            'changes' => json_encode($changes, JSON_UNESCAPED_SLASHES),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
