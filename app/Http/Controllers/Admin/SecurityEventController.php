<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SecurityEventController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'event' => ['nullable', 'string', 'max:120'],
            'from' => ['nullable', 'date', 'before_or_equal:to'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $events = DB::table('security_events')
            ->leftJoin('users', 'users.id', '=', 'security_events.user_id')
            ->select([
                'security_events.*',
                'users.name as actor_name',
                'users.email as actor_email',
            ])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($searchQuery) use ($search): void {
                    $searchQuery->where('security_events.event', 'like', '%'.$search.'%')
                        ->orWhere('security_events.type', 'like', '%'.$search.'%')
                        ->orWhere('security_events.meta', 'like', '%'.$search.'%')
                        ->orWhere('users.email', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['event'] ?? null, fn ($query, string $event) => $query->where('security_events.event', $event))
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->whereDate('security_events.created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->whereDate('security_events.created_at', '<=', $to))
            ->latest('security_events.id')
            ->paginate(25)
            ->withQueryString();

        $events->getCollection()->transform(function (object $event): object {
            $event->metadata = json_decode($event->meta ?? '', true) ?: [];

            return $event;
        });

        $eventTypes = DB::table('security_events')->distinct()->orderBy('event')->pluck('event');

        return view('admin.security-events.index', compact('events', 'eventTypes'));
    }
}
