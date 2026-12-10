<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.account-notifications', [
            'notifications' => $request->user()->notifications()->latest()->paginate(20),
            'cartItemCount' => app(CartService::class)->count($request),
        ]);
    }

    public function read(Request $request, DatabaseNotification $notification): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($notification->getKey());
        $notification->markAsRead();

        return redirect()->to($this->safeDestination($notification->data['url'] ?? null));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'All notifications marked as read.');
    }

    private function safeDestination(mixed $url): string
    {
        $fallback = route('account.notifications.index');

        if (! is_string($url) || $url === '' || str_contains($url, '\\') || preg_match('/[\x00-\x20\x7f]/', $url) === 1) {
            return $fallback;
        }

        $parts = parse_url($url);
        if ($parts === false || isset($parts['user']) || isset($parts['pass'])) {
            return $fallback;
        }

        if (isset($parts['scheme']) || isset($parts['host'])) {
            $appUrl = parse_url(config('app.url'));

            return isset($appUrl['scheme'], $appUrl['host'], $parts['scheme'], $parts['host'])
                && strtolower($parts['scheme']) === strtolower($appUrl['scheme'])
                && strtolower($parts['host']) === strtolower($appUrl['host'])
                ? $url
                : $fallback;
        }

        return str_starts_with($url, '/') && ! str_starts_with($url, '//')
            ? $url
            : $fallback;
    }
}
