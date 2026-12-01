<?php
/**
 * Live CCTV Video Stream & MJPEG Proxy
 * Enables Android devices on local Wi-Fi, emulator, or remote ngrok tunnels
 * to stream live CCTV footage with zero delay.
 */

require_once __DIR__ . '/../config/db_helper.php';

$pathInfo = $_SERVER['PATH_INFO'] ?? '';
$cam = preg_replace('/[^0-9]/', '', $_GET['cam'] ?? $_GET['camera_id'] ?? '');
$streamType = strtolower(trim($_GET['type'] ?? ''));

// Detect if MJPEG is requested
$isMjpeg = ($streamType === 'mjpeg') ||
           strpos($pathInfo, '.mjpg') !== false ||
           strpos($pathInfo, '/mjpeg/') !== false;

// Detect if Snapshot is requested
$isSnapshot = ($streamType === 'snapshot') ||
             strpos($pathInfo, 'snapshot.jpg') !== false ||
             strpos($pathInfo, '/snapshot/') !== false;

if (empty($cam)) {
    if (preg_match('#camera_(\d+)#', $pathInfo, $m)) {
        $cam = $m[1];
    } else {
        $cam = '5'; // Default to camera 5 (tapo)
    }
}

// 1. Handle Real-Time Live MJPEG Stream Proxy
if ($isMjpeg) {
    // Disable output buffering and script execution time limit for long-lived stream
    @ini_set('max_execution_time', '0');
    @set_time_limit(0);
    while (ob_get_level()) {
        ob_end_clean();
    }

    $pythonMjpegUrl = "http://127.0.0.1:8080/mjpeg/camera_{$cam}";
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 5,
            'header'  => "User-Agent: SafeFallAndroid/1.0\r\n"
        ]
    ]);

    $fp = @fopen($pythonMjpegUrl, 'rb', false, $ctx);
    if ($fp) {
        header("Content-Type: multipart/x-mixed-replace; boundary=frame");
        header("Cache-Control: no-cache, no-store, must-revalidate");
        header("Pragma: no-cache");
        header("Access-Control-Allow-Origin: *");

        while (!feof($fp) && connection_status() == CONNECTION_NORMAL) {
            $chunk = fread($fp, 65536);
            if ($chunk !== false && strlen($chunk) > 0) {
                echo $chunk;
                @ob_flush();
                flush();
            }
        }
        fclose($fp);
        exit;
    }

    // Python service is not running on port 8080
    http_response_code(503);
    header("Content-Type: text/plain");
    echo "CCTV AI Streaming service on port 8080 is offline.";
    exit;
}

// 2. Handle Live Snapshot Proxy
if ($isSnapshot) {
    $snapshotUrl = "http://127.0.0.1:8080/snapshot/camera_{$cam}";
    $ch = curl_init($snapshotUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    $content = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $content !== false) {
        header("Content-Type: image/jpeg");
        header("Cache-Control: no-cache, no-store, must-revalidate");
        header("Access-Control-Allow-Origin: *");
        echo $content;
        exit;
    }

    http_response_code(503);
    echo "Snapshot unavailable.";
    exit;
}

// 3. Handle HLS Video Chunk Proxy
if (empty($pathInfo)) {
    $file = basename($_GET['file'] ?? 'index.m3u8');
    $pathInfo = "/camera_{$cam}/{$file}";
}

$cleanPath = ltrim($pathInfo, '/');
$parts = explode('/', $cleanPath);
if (count($parts) < 2) {
    http_response_code(400);
    echo "Invalid stream path.";
    exit;
}

$camFolder = basename($parts[0]);
$filename = basename($parts[1]);

// Fetch from local Python HLS server on port 8080
$streamUrl = "http://127.0.0.1:8080/live/{$camFolder}/{$filename}";
$ch = curl_init($streamUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 6);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
$content = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200 && $content !== false) {
    $contentType = (substr($filename, -5) === '.m3u8') ? "application/vnd.apple.mpegurl" : "video/mp2t";
    header("Content-Type: {$contentType}");
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Access-Control-Allow-Origin: *");
    echo $content;
    exit;
}

// Read directly from local disk segment cache
$diskPath = "C:/Users/ADMIN/AndroidStudioProjects/Fall/cctv_service/hls_streams/{$camFolder}/{$filename}";
if (file_exists($diskPath)) {
    $contentType = (substr($filename, -5) === '.m3u8') ? "application/vnd.apple.mpegurl" : "video/mp2t";
    header("Content-Type: {$contentType}");
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Access-Control-Allow-Origin: *");
    readfile($diskPath);
    exit;
}

http_response_code(404);
echo "Stream chunk not ready yet.";
