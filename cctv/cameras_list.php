<?php
/**
 * List Registered CCTV Cameras
 * Supports secure client view and internal service view.
 * Provides direct RTSP URLs and dual stream paths (/stream1 and /stream2) for playback.
 */

require_once __DIR__ . '/../config/db_helper.php';

$data = get_request_data();
$email = trim($data['email'] ?? $_GET['email'] ?? '');
$forService = !empty($data['for_service']) || !empty($_GET['for_service']) || 
              (isset($_SERVER['HTTP_X_SERVICE_KEY']) && $_SERVER['HTTP_X_SERVICE_KEY'] === 'fall_cctv_ai_service_key');

if (!$forService && $email !== 'all' && (empty($email) || !is_valid_email($email))) {
    json_response(false, "A valid email address is required.", ['cameras' => []], 400);
}

function mask_rtsp_credentials($url) {
    if (empty($url)) return '';
    return preg_replace('#(rtsp://)([^:@/]+):([^@/]+)@#i', '$1***:***@', $url);
}

function sanitize_rtsp_auth($url) {
    if (empty($url)) return '';
    if (preg_match('#^rtsp://([^:]+):(.+)@([^@/]+(?::\d+)?(?:/.*)?)$#', $url, $m)) {
        $rawUser = rawurldecode($m[1]);
        $rawPass = rawurldecode($m[2]);
        $hostPart = $m[3];
        return "rtsp://" . rawurlencode($rawUser) . ":" . rawurlencode($rawPass) . "@{$hostPart}";
    }
    return $url;
}

if ($forService || $email === 'all') {
    $stmt = $conn->prepare(
        "SELECT id, user_email, camera_name, room_name, description, rtsp_url, stream_type,
                hls_stream_url, connection_status, last_error, fps, resolution,
                ip_address, port, username, password, is_active, last_heartbeat, created_at
         FROM cctv_cameras
         WHERE is_active = 1
         ORDER BY id ASC"
    );
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    $stmt = $conn->prepare(
        "SELECT id, user_email, camera_name, room_name, description, rtsp_url, stream_type,
                hls_stream_url, connection_status, last_error, fps, resolution,
                ip_address, port, username, password, is_active, last_heartbeat, created_at
         FROM cctv_cameras
         WHERE user_email = ? AND is_active = 1
         ORDER BY id ASC"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    // If no cameras registered for this specific email, fall back to active household cameras
    if ($res->num_rows === 0) {
        $stmt->close();
        $stmt = $conn->prepare(
            "SELECT id, user_email, camera_name, room_name, description, rtsp_url, stream_type,
                    hls_stream_url, connection_status, last_error, fps, resolution,
                    ip_address, port, username, password, is_active, last_heartbeat, created_at
             FROM cctv_cameras
             WHERE is_active = 1
             ORDER BY id ASC"
        );
        $stmt->execute();
        $res = $stmt->get_result();
    }
}

$cameras = [];
while ($row = $res->fetch_assoc()) {
    $rawRtsp = sanitize_rtsp_auth($row['rtsp_url'] ?: '');
    $camId = $row['id'];
    $mjpegUrl = "http://127.0.0.1:8080/mjpeg/camera_{$camId}";
    
    // Auto-generate stream1 and stream2 alternatives for Tapo C200
    $stream1Url = preg_replace('#/(stream\d?)$#', '/stream1', $rawRtsp);
    if (strpos($stream1Url, '/stream1') === false && !empty($rawRtsp)) {
        $stream1Url = rtrim($rawRtsp, '/') . '/stream1';
    }
    $stream2Url = preg_replace('#/(stream\d?)$#', '/stream2', $rawRtsp);
    if (strpos($stream2Url, '/stream2') === false && !empty($rawRtsp)) {
        $stream2Url = rtrim($rawRtsp, '/') . '/stream2';
    }

    $item = [
        'id'                => (string)$row['id'],
        'camera_name'       => $row['camera_name'],
        'room_name'         => $row['room_name'],
        'description'       => $row['description'] ?: '',
        'stream_type'       => $row['stream_type'] ?: 'RTSP',
        'hls_stream_url'    => $row['hls_stream_url'] ?: '',
        'live_stream_url'   => !empty($row['hls_stream_url']) ? $row['hls_stream_url'] : $mjpegUrl,
        'connection_status' => $row['connection_status'] ?: 'DISCONNECTED',
        'last_error'        => $row['last_error'] ?: '',
        'fps'               => intval($row['fps'] ?: 15),
        'resolution'        => $row['resolution'] ?: '1280x720',
        'ip_address'        => $row['ip_address'] ?: '',
        'port'              => intval($row['port'] ?: 554),
        'username'          => $row['username'] ?: '',
        'password'          => $row['password'] ?: '',
        'rtsp_url'          => $rawRtsp,
        'rtsp_url_masked'   => mask_rtsp_credentials($rawRtsp),
        'direct_rtsp_url'   => $rawRtsp,
        'stream1_url'       => $stream1Url,
        'stream2_url'       => $stream2Url,
        'is_active'         => (bool)$row['is_active'],
        'last_heartbeat'    => $row['last_heartbeat'],
        'created_at'        => $row['created_at']
    ];

    $cameras[] = $item;
}
$stmt->close();

json_response(true, "CCTV cameras retrieved successfully.", ['cameras' => $cameras]);
