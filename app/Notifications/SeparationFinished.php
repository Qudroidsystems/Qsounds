<?php

namespace App\Notifications;

use App\Models\Separation;
use Illuminate\Notifications\Notification;

/** "Your stems are ready" (or failed): in the app's inbox, and pushed to the user's devices. */
class SeparationFinished extends Notification
{
    public function __construct(public Separation $separation) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $ok = $this->separation->status === Separation::DONE;

        return [
            'type'  => 'job',
            'id'    => (string) $this->separation->id,
            'title' => $ok ? 'Your stems are ready' : 'Separation failed',
            'body'  => $ok
                ? '"' . $this->separation->title . '" is split into ' . count($this->separation->stems ?? []) . ' stems.'
                : '"' . $this->separation->title . '" could not be separated.',
        ];
    }
}
