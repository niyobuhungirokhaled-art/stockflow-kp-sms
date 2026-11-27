<?php

namespace App\Broadcasting;

use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;

class SafePusherBroadcaster extends PusherBroadcaster
{
    /**
     * Broadcast the given event, ensuring socket_id is strictly validated before sending to Pusher.
     *
     * @param  array  $channels
     * @param  string  $event
     * @param  array  $payload
     * @return void
     */
    public function broadcast(array $channels, $event, array $payload = [])
    {
        if (array_key_exists('socket', $payload)) {
            $socket = $payload['socket'];
            // Valid socket IDs in Pusher/Reverb must match the pattern \d+.\d+
            if ($socket !== null && (!is_string($socket) || !preg_match('/^\d+\.\d+$/', $socket))) {
                $payload['socket'] = null;
            }
        }

        parent::broadcast($channels, $event, $payload);
    }
}
