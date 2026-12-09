<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;

/** The app's inbox: Laravel database notifications. */
class NotificationController extends ApiController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $q = $request->get('filter') === 'unread' ? $user->unreadNotifications() : $user->notifications();
        $page = $q->paginate(min(50, max(5, (int) $request->get('per_page', 20))));

        return $this->paged($page, fn ($n) => $this->item($n), ['unread' => $user->unreadNotifications()->count()]);
    }

    public function unreadCount(Request $request)
    {
        return $this->ok(['unread' => $request->user()->unreadNotifications()->count()]);
    }

    public function read(Request $request, string $id)
    {
        $n = $request->user()->notifications()->where('id', $id)->first();
        if (!$n) return $this->fail('Notification not found.', 404, 'not_found');
        $n->markAsRead();

        return $this->ok($this->item($n->fresh()));
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();
        return $this->ok(null, 'All notifications marked as read.');
    }

    protected function item($n): array
    {
        $data = (array) $n->data;
        return [
            'id'         => $n->id,
            'title'      => $data['title'] ?? 'Notification',
            'body'       => $data['body'] ?? '',
            'type'       => $data['type'] ?? class_basename($n->type),
            'read'       => (bool) $n->read_at,
            'created_at' => optional($n->created_at)->toIso8601String(),
            'data'       => $data,
        ];
    }
}
