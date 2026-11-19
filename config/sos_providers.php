<?php
/**
 * Server-side SOS Notification Provider Configuration & Real Dispatchers.
 *
 * SECURITY:
 * - Never hardcode or expose API keys in Android source code.
 * - Configure credentials via system/Apache environment variables OR a private
 *   local file `config/sos_secrets.php` (never checked into source control).
 *
 * Supported Providers:
 * 1. Firebase Cloud Messaging (FCM HTTP v1 via FCM_PROJECT_ID + FCM_ACCESS_TOKEN,
 *    or legacy via FCM_SERVER_KEY) for contacts with a registered device fcm_token.
 * 2. Twilio SMS API (TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN, TWILIO_FROM_NUMBER).
 * 3. Fast2SMS API (FAST2SMS_API_KEY) for Indian/international SMS numbers.
 */

function get_sos_provider_config(): array {
    $secretsFile = __DIR__ . '/sos_secrets.php';
    $fileSecrets = [];
    if (file_exists($secretsFile)) {
        $loaded = include($secretsFile);
        if (is_array($loaded)) {
            $fileSecrets = $loaded;
        }
    }

    $read = function (string $key) use ($fileSecrets): string {
        $env = getenv($key);
        if ($env !== false && trim($env) !== '') {
            return trim($env);
        }
        return trim((string)($fileSecrets[$key] ?? ''));
    };

    return [
        'twilio_sid'        => $read('TWILIO_ACCOUNT_SID'),
        'twilio_token'      => $read('TWILIO_AUTH_TOKEN'),
        'twilio_from'       => $read('TWILIO_FROM_NUMBER'),
        'fast2sms_key'      => $read('FAST2SMS_API_KEY'),
        'fcm_project_id'    => $read('FCM_PROJECT_ID'),
        'fcm_access_token'  => $read('FCM_ACCESS_TOKEN'),
        'fcm_server_key'    => $read('FCM_SERVER_KEY'),
    ];
}

function send_fcm_push_real(array $cfg, string $fcmToken, string $title, string $body, array $extraData = []): array {
    if ($fcmToken === '') {
        return ['attempted' => false, 'delivered' => false, 'status' => 'SKIPPED', 'response' => 'No registered device token'];
    }

    if (!function_exists('curl_init')) {
        return ['attempted' => true, 'delivered' => false, 'status' => 'FAILED', 'response' => 'PHP cURL extension is not enabled'];
    }

    // Prefer FCM HTTP v1 if configured
    if ($cfg['fcm_project_id'] !== '' && $cfg['fcm_access_token'] !== '') {
        $url = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($cfg['fcm_project_id']) . '/messages:send';
        $payload = [
            'message' => [
                'token' => $fcmToken,
                'notification' => [
                    'title' => $title,
                    'body'  => $body,
                ],
                'data' => array_map('strval', $extraData),
                'android' => [
                    'priority' => 'HIGH',
                ],
            ],
        ];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $cfg['fcm_access_token'],
                'Content-Type: application/json; charset=utf-8',
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload),
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err !== '') {
            return ['attempted' => true, 'delivered' => false, 'status' => 'FAILED', 'response' => "FCM cURL error: $err"];
        }
        if ($httpCode >= 200 && $httpCode < 300) {
            return ['attempted' => true, 'delivered' => true, 'status' => 'DELIVERED', 'response' => "FCM v1 accepted (HTTP $httpCode)"];
        }
        return ['attempted' => true, 'delivered' => false, 'status' => 'FAILED', 'response' => "FCM v1 rejected (HTTP $httpCode): " . substr((string)$resp, 0, 160)];
    }

    // Legacy FCM fallback if FCM_SERVER_KEY is configured
    if ($cfg['fcm_server_key'] !== '') {
        $ch = curl_init('https://fcm.googleapis.com/fcm/send');
        $payload = [
            'to' => $fcmToken,
            'priority' => 'high',
            'notification' => [
                'title' => $title,
                'body'  => $body,
            ],
            'data' => $extraData,
        ];
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_HTTPHEADER     => [
                'Authorization: key=' . $cfg['fcm_server_key'],
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload),
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err !== '') {
            return ['attempted' => true, 'delivered' => false, 'status' => 'FAILED', 'response' => "FCM cURL error: $err"];
        }
        $decoded = json_decode((string)$resp, true);
        if ($httpCode === 200 && isset($decoded['success']) && (int)$decoded['success'] >= 1) {
            return ['attempted' => true, 'delivered' => true, 'status' => 'DELIVERED', 'response' => 'FCM confirmed delivery'];
        }
        return ['attempted' => true, 'delivered' => false, 'status' => 'FAILED', 'response' => "FCM error (HTTP $httpCode): " . substr((string)$resp, 0, 160)];
    }

    return ['attempted' => false, 'delivered' => false, 'status' => 'NOT_CONFIGURED', 'response' => 'FCM credentials not configured on server'];
}

function send_sms_real(array $cfg, string $e164Phone, string $smsBody): array {
    if (!function_exists('curl_init')) {
        return ['attempted' => true, 'delivered' => false, 'status' => 'FAILED', 'response' => 'PHP cURL extension is not enabled'];
    }

    // 1. Twilio SMS REST API (if configured)
    if ($cfg['twilio_sid'] !== '' && $cfg['twilio_token'] !== '' && $cfg['twilio_from'] !== '') {
        $url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($cfg['twilio_sid']) . '/Messages.json';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_USERPWD        => $cfg['twilio_sid'] . ':' . $cfg['twilio_token'],
            CURLOPT_POSTFIELDS     => http_build_query([
                'To'   => $e164Phone,
                'From' => $cfg['twilio_from'],
                'Body' => $smsBody,
            ]),
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err !== '') {
            return ['attempted' => true, 'delivered' => false, 'status' => 'FAILED', 'response' => "Twilio cURL error: $err"];
        }
        $decoded = json_decode((string)$resp, true);
        if ($httpCode >= 200 && $httpCode < 300 && !empty($decoded['sid'])) {
            return ['attempted' => true, 'delivered' => true, 'status' => 'DELIVERED', 'response' => 'Twilio queued SID: ' . $decoded['sid']];
        }
        $msg = $decoded['message'] ?? substr((string)$resp, 0, 150);
        return ['attempted' => true, 'delivered' => false, 'status' => 'FAILED', 'response' => "Twilio rejected (HTTP $httpCode): $msg"];
    }

    // 2. Fast2SMS API (if configured)
    if ($cfg['fast2sms_key'] !== '') {
        $digits = preg_replace('/\D+/', '', $e164Phone);
        // Fast2SMS expects 10-digit Indian numbers when prefix is 91
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        }
        $ch = curl_init('https://www.fast2sms.com/dev/bulkV2');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'authorization: ' . $cfg['fast2sms_key'],
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS     => json_encode([
                'route'    => 'q',
                'message'  => $smsBody,
                'language' => 'english',
                'flash'    => 0,
                'numbers'  => $digits,
            ]),
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err !== '') {
            return ['attempted' => true, 'delivered' => false, 'status' => 'FAILED', 'response' => "Fast2SMS cURL error: $err"];
        }
        $decoded = json_decode((string)$resp, true);
        if ($httpCode === 200 && !empty($decoded['return']) && $decoded['return'] === true) {
            return ['attempted' => true, 'delivered' => true, 'status' => 'DELIVERED', 'response' => 'Fast2SMS confirmed request_id: ' . ($decoded['request_id'] ?? 'ok')];
        }
        $msg = is_array($decoded['message'] ?? null) ? implode(', ', $decoded['message']) : (string)($decoded['message'] ?? substr((string)$resp, 0, 150));
        return ['attempted' => true, 'delivered' => false, 'status' => 'FAILED', 'response' => "Fast2SMS rejected (HTTP $httpCode): $msg"];
    }

    return ['attempted' => false, 'delivered' => false, 'status' => 'NOT_CONFIGURED', 'response' => 'No SMS gateway (Twilio or Fast2SMS) configured on backend'];
}
?>

