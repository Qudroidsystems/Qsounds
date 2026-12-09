<?php

namespace App\Providers;

use App\Services\Push\PushService;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * App wiring that is not tied to a route: notifications stored with Laravel's
 * "database" channel (the app's inbox) are also pushed to the user's devices.
 * A notification can opt out by putting 'push' => false in its data.
 */
class MobileApiServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(NotificationSent::class, function (NotificationSent $event) {
            if ($event->channel !== 'database' || !($event->notifiable instanceof \App\Models\User)) return;

            try {
                $data = method_exists($event->notification, 'toDatabase')
                    ? $event->notification->toDatabase($event->notifiable)
                    : $event->notification->toArray($event->notifiable);
                $title = $data['title'] ?? null;
                if (!$title || ($data['push'] ?? true) === false) return;

                PushService::toUsers([$event->notifiable->id], (string) $title, (string) ($data['body'] ?? ''), [
                    'type' => (string) ($data['type'] ?? 'general'),
                    'id'   => (string) ($data['id'] ?? ''),
                ]);
            } catch (\Throwable $e) {
                // Push is best-effort.
            }
        });
    }
}
