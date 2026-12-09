<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\MobileDevice;
use Illuminate\Http\Request;

/** Saves the device's push (FCM) token so the server can notify the app. */
class DeviceController extends ApiController
{
    public function store(Request $request)
    {
        $d = $request->validate([
            'push_token'  => 'required|string|max:512',
            'platform'    => 'nullable|in:android,ios,macos,windows,linux,web',
            'device_name' => 'nullable|string|max:120',
            'app_version' => 'nullable|string|max:30',
        ]);

        $user = $request->user();
        MobileDevice::updateOrCreate(
            ['push_token' => $d['push_token']],
            [
                'user_id'      => $user->id,
                'token_id'     => $user->currentAccessToken()?->id,
                'platform'     => $d['platform'] ?? null,
                'device_name'  => $d['device_name'] ?? null,
                'app_version'  => $d['app_version'] ?? null,
                'last_seen_at' => now(),
            ]
        );

        return $this->ok(null, 'Device registered.');
    }

    public function destroy(Request $request)
    {
        $request->validate(['push_token' => 'required|string|max:512']);
        $request->user()->devices()->where('push_token', $request->push_token)->delete();

        return $this->ok(null, 'Device removed.');
    }
}
