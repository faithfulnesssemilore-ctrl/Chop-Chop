<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\CampaignAnnouncement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminNotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.notifications.index', [
            'notifications' => $request->user()->notifications()->latest()->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'audience' => ['required', 'string', 'in:customers,staff,all'],
            'title' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:2000'],
            'url' => ['nullable', 'url', 'max:2048'],
        ]);

        $users = match ($validated['audience']) {
            'customers' => User::role('customer')->where('status', 'active')->get(),
            'staff' => User::role(['admin', 'super_admin'])->where('status', 'active')->get(),
            'all' => User::where('status', 'active')->get(),
        };

        foreach ($users as $user) {
            $user->notify(new CampaignAnnouncement(
                $validated['title'],
                $validated['message'],
                $validated['url'] ?? null,
            ));
        }

        return back()->with('status', 'Announcement sent to '.$users->count().' users.');
    }
}
