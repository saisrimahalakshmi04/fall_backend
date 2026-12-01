<?php
/**
 * CCTV Service Status Health Check Endpoint
 * Checks whether the local Python CCTV AI monitoring service is active on port 8080.
 * Allows physical Android devices to verify service status via the PHP backend.
 */

require_once __DIR__ . '/../config/db_helper.php';

$timeout = 2.0; // 2 seconds timeout
$ch = curl_init("http://127.0.0.1:8080/status");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 2);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr = curl_error($ch);
curl_close($ch);

if ($response !== false && $httpCode === 200) {
    $data = json_decode($response, true);
    json_response(true, "Python CCTV AI monitoring service is active.", [
        'service_online' => true,
        'status'         => 'ONLINE',
        'details'        => $data ?: []
    ]);
} else {
    json_response(false, "Python CCTV AI monitoring service is not running on port 8080.", [
        'service_online' => false,
        'status'         => 'OFFLINE',
        'error'          => $curlErr ?: "Connection refused on port 8080"
    ], 503);
}
