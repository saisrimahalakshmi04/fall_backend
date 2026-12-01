<?php
/**
 * Test CCTV Camera Connection & Video Frame Verification
 * Verifies TCP reachability and attempts to capture live video frames.
 * Supports Tapo C200 dual streams (/stream1 and /stream2) and dedicated Camera Account authentication.
 */

require_once __DIR__ . '/../config/db_helper.php';     

$data = get_request_data();
$email = trim($data['email'] ?? '');
$cameraId = intval($data['camera_id'] ?? $data['id'] ?? 0);
$ipAddress = trim($data['ip_address'] ?? '');
$port = isset($data['port']) && is_numeric($data['port']) ? intval($data['port']) : 554;
$username = trim($data['username'] ?? '');
$password = trim($data['password'] ?? '');
$streamPath = trim($data['stream_path'] ?? '');
$rtspUrl = trim($data['rtsp_url'] ?? '');
$action = trim($data['action'] ?? $_GET['action'] ?? '');

// Fast check whether the local Python CCTV monitoring daemon is running on port 8080
if ($action === 'check_service' || !empty($data['check_service'])) {
    $ch = curl_init("http://127.0.0.1:8080/status");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 2);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response !== false && $httpCode === 200) {
        $svcData = json_decode($response, true);
        json_response(true, "Python CCTV AI monitoring service is active.", [
            'service_online' => true,
            'status'         => 'ONLINE',
            'details'        => $svcData ?: []
        ]);
    } else {
        json_response(false, "Python CCTV AI monitoring service is not running on port 8080.", [
            'service_online' => false,
            'status'         => 'OFFLINE'
        ]);
    }
}

if (empty($email) || !is_valid_email($email)) {
    json_response(false, "A valid email address is required.", ['connection_status' => 'ERROR'], 400);
}

// If camera_id is provided, fetch camera record from database
if ($cameraId > 0) {
    $stmt = $conn->prepare("SELECT id, camera_name, room_name, rtsp_url, ip_address, port, username, password FROM cctv_cameras WHERE id = ? AND user_email = ?");
    $stmt->bind_param("is", $cameraId, $email);
    $stmt->execute();
    $cam = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($cam) {
        $rtspUrl = !empty($rtspUrl) ? $rtspUrl : $cam['rtsp_url'];
        $ipAddress = !empty($ipAddress) ? $ipAddress : $cam['ip_address'];
        $port = intval($port > 0 ? $port : ($cam['port'] ?: 554));
        $username = !empty($username) ? $username : $cam['username'];
        $password = !empty($password) ? $password : $cam['password'];
    } else {
        json_response(false, "Camera not found.", ['connection_status' => 'ERROR'], 404);
    }
}

// Auto-compose RTSP URL if omitted or if IP/credentials provided
if (empty($rtspUrl) && !empty($ipAddress)) {
    $auth = '';
    if (!empty($username) && !empty($password)) {
        $auth = rawurlencode($username) . ':' . rawurlencode($password) . '@';
    } elseif (!empty($username)) {
        $auth = rawurlencode($username) . '@';
    }
    $cleanPath = !empty($streamPath) ? ltrim($streamPath, '/') : 'stream1';
    $rtspUrl = "rtsp://{$auth}{$ipAddress}:{$port}/{$cleanPath}";
}

// Sanitize unencoded @ inside password (e.g. sai@12345 -> sai%4012345)
if (!empty($rtspUrl) && preg_match('#^rtsp://([^:]+):(.+)@([^@/]+(?::\d+)?(?:/.*)?)$#', $rtspUrl, $m)) {
    $rawUser = rawurldecode($m[1]);
    $rawPass = rawurldecode($m[2]);
    $hostPart = $m[3];
    $rtspUrl = "rtsp://" . rawurlencode($rawUser) . ":" . rawurlencode($rawPass) . "@{$hostPart}";
}

// Parse host and port
if (empty($ipAddress) && !empty($rtspUrl)) {
    $parsed = parse_url($rtspUrl);
    $ipAddress = $parsed['host'] ?? '';
    $port = !empty($parsed['port']) ? intval($parsed['port']) : 554;
}

if (empty($ipAddress)) {
    json_response(false, "Camera IP address or valid RTSP URL is required.", ['connection_status' => 'ERROR'], 400);
}

// Generate stream1 and stream2 URLs
$stream1Url = preg_replace('#/(stream\d?)$#', '/stream1', $rtspUrl);
if (strpos($stream1Url, '/stream1') === false) {
    $stream1Url = rtrim($rtspUrl, '/') . '/stream1';
}
$stream2Url = preg_replace('#/(stream\d?)$#', '/stream2', $rtspUrl);
if (strpos($stream2Url, '/stream2') === false) {
    $stream2Url = rtrim($rtspUrl, '/') . '/stream2';
}

// 1. Test TCP network socket reachability from backend server
$socketTimeout = 2.5;
$errNo = 0;
$errStr = '';
$socket = @fsockopen($ipAddress, $port, $errNo, $errStr, $socketTimeout);

if (!$socket) {
    // Camera is not reachable from this server's network adapter
    $detail = "Camera unreachable at $ipAddress:$port from backend server (Network Isolation: backend is on 172.23.176.86 and cannot route to private subnet $ipAddress - error $errNo: $errStr).";
    
    // Update DB status if camera_id exists
    if ($cameraId > 0) {
        $up = $conn->prepare("UPDATE cctv_cameras SET connection_status = 'DISCONNECTED', last_error = ?, last_heartbeat = NOW() WHERE id = ?");
        $up->bind_param("si", $detail, $cameraId);
        $up->execute();
        $up->close();
    }

    // Check if phone direct connection is applicable (RFC 1918 private IP)
    $isPrivateSubnet = preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $ipAddress);
    
    json_response(false, $detail, [
        'camera_id'         => $cameraId,
        'connection_status' => 'DISCONNECTED',
        'frames_received'   => false,
        'server_reachable'  => false,
        'is_private_subnet' => (bool)$isPrivateSubnet,
        'direct_phone_rtsp_url' => $rtspUrl,
        'stream1_url'       => $stream1Url,
        'stream2_url'       => $stream2Url,
        'error_detail'      => $detail,
        'hint'              => $isPrivateSubnet ? "Backend server is on a different subnet (172.23.176.86). The camera is on a private home network ($ipAddress). Connect the backend to the same home Wi-Fi network or configure router port forwarding." : ""
    ], 200); // Return 200 with structured payload so client receives exact diagnostic
}
fclose($socket);

// 2. TCP is reachable from server: test live video frame retrieval via Python
$framesReceived = false;
$fps = 0;
$resolution = '';
$statusResult = 'ERROR';
$detailMessage = '';
$streamUsed = 'stream1';

// Check if Python CCTV service is running on localhost:8080
$serviceUrl = "http://127.0.0.1:8080/test_stream";
$servicePayload = json_encode([
    'rtsp_url'   => $rtspUrl,
    'camera_id'  => $cameraId,
    'ip_address' => $ipAddress,
    'port'       => $port,
    'username'   => $username,
    'password'   => $password,
]);

$ch = curl_init($serviceUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $servicePayload);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'X-Service-Key: fall_cctv_ai_service_key']);
curl_setopt($ch, CURLOPT_TIMEOUT, 8);
$serviceResp = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200 && !empty($serviceResp)) {
    $respJson = json_decode($serviceResp, true);
    if (!empty($respJson['frames_received'])) {
        $framesReceived = true;
        $statusResult = 'CONNECTED';
        $fps = intval($respJson['fps'] ?? 15);
        $resolution = trim($respJson['resolution'] ?? '1280x720');
        $streamUsed = trim($respJson['stream_used'] ?? 'stream1');
        $detailMessage = "RTSP video stream active. Frames successfully received (" . $resolution . " @ " . $fps . " fps).";
    } else {
        $statusResult = 'ERROR';
        $detailMessage = $respJson['message'] ?? 'RTSP stream opened but no valid video frames received.';
    }
} else {
    // Run Python CLI test helper directly
    $pyScript = 'C:\Users\ADMIN\AndroidStudioProjects\Fall\cctv_service\test_camera.py';
    $pyExeCandidates = [
        'C:\Users\ADMIN\Python311\python.exe',
        'C:\Python311\python.exe',
        'python',
        'py',
    ];

    $pyExeFound = null;
    foreach ($pyExeCandidates as $cand) {
        if ($cand === 'python' || $cand === 'py') {
            $check = trim(shell_exec("where $cand 2>nul") ?: '');
            if (!empty($check)) {
                $firstLine = strtok($check, "\r\n");
                if (file_exists($firstLine)) {
                    $pyExeFound = $firstLine;
                    break;
                }
            }
        } elseif (file_exists($cand)) {
            $pyExeFound = $cand;
            break;
        }
    }

    if ($pyExeFound && file_exists($pyScript)) {
        $cmd = escapeshellcmd("$pyExeFound $pyScript") . " " . escapeshellarg($rtspUrl) . " 2>&1";
        $output = shell_exec($cmd);
        $pyResult = json_decode($output, true);
        if (!empty($pyResult['frames_received'])) {
            $framesReceived = true;
            $statusResult = 'CONNECTED';
            $fps = intval($pyResult['fps'] ?? 15);
            $resolution = trim($pyResult['resolution'] ?? '1280x720');
            $streamUsed = trim($pyResult['stream_used'] ?? 'stream1');
            $detailMessage = $pyResult['message'] ?? "RTSP video stream active. Frames successfully received (" . $resolution . " @ " . $fps . " fps).";
        } else {
            $statusResult = 'ERROR';
            $detailMessage = !empty($pyResult['message']) ? $pyResult['message'] : "RTSP authentication failed or invalid stream path.";
        }
    } else {
        $statusResult = 'CONNECTING';
        $detailMessage = "Camera port $ipAddress:$port is open. Start the Python CCTV AI monitoring service to begin live video frame analysis.";
    }
}

// 3. Update database record with tested status
if ($cameraId > 0) {
    if ($statusResult === 'CONNECTED') {
        $up = $conn->prepare("UPDATE cctv_cameras SET connection_status = 'CONNECTED', last_error = NULL, fps = ?, resolution = ?, last_heartbeat = NOW() WHERE id = ?");
        $up->bind_param("isi", $fps, $resolution, $cameraId);
        $up->execute();
        $up->close();
    } else {
        $up = $conn->prepare("UPDATE cctv_cameras SET connection_status = ?, last_error = ?, last_heartbeat = NOW() WHERE id = ?");
        $up->bind_param("ssi", $statusResult, $detailMessage, $cameraId);
        $up->execute();
        $up->close();
    }
}

$isSuccess = ($statusResult === 'CONNECTED');
json_response($isSuccess, $detailMessage, [
    'camera_id'         => $cameraId,
    'connection_status' => $statusResult,
    'frames_received'   => $framesReceived,
    'server_reachable'  => true,
    'stream_used'       => $streamUsed,
    'direct_phone_rtsp_url' => $rtspUrl,
    'stream1_url'       => $stream1Url,
    'stream2_url'       => $stream2Url,
    'fps'               => $fps,
    'resolution'        => $resolution,
    'message'           => $detailMessage
], 200);
