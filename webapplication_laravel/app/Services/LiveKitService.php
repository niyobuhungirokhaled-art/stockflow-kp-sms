<?php

namespace App\Services;

class LiveKitService
{
    /**
     * Generate dynamic room name for LiveKit.
     */
    public function generateRoomName(string $uuid): string
    {
        return 'room_' . $uuid;
    }

    /**
     * Generate short-lived connection token for LiveKit.
     */
    public function createJoinToken(string $roomName, string $identity, string $name, int $expireSeconds = 600): string
    {
        $apiKey = env('LIVEKIT_API_KEY', 'stockflowkp-key');
        $apiSecret = env('LIVEKIT_API_SECRET', 'stockflowkp-secret');

        $header = json_encode([
            'alg' => 'HS256',
            'typ' => 'JWT'
        ]);

        $now = time();
        $payload = json_encode([
            'iss' => $apiKey,
            'sub' => $identity,
            'name' => $name,
            'exp' => $now + $expireSeconds,
            'nbf' => $now,
            'video' => [
                'roomJoin' => true,
                'room' => $roomName,
                'canPublish' => true,
                'canSubscribe' => true,
                'canPublishData' => true,
            ]
        ]);

        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));

        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $apiSecret, true);
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }
}
