<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
if (isset($input['videoUrl']) && isset($input['thumbnailUrl'])) {
    $videoUrl = $input['videoUrl'];
    $thumbnailUrl = $input['thumbnailUrl'];

    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $baseUrl = $protocol . $_SERVER['HTTP_HOST'] . "/";
    $videoPath = str_replace($baseUrl, "", $videoUrl);
    $thumbnailPath = str_replace($baseUrl, "", $thumbnailUrl);

    $success = true;

    // Security check: ensure path doesn't contain '..' and starts with videos/
    if (strpos($videoPath, 'videos/') === 0 && strpos($videoPath, '..') === false) {
        if (file_exists($videoPath)) {
            unlink($videoPath);
        }
    } else {
        $success = false;
    }

    if (strpos($thumbnailPath, 'thumbnails/') === 0 && strpos($thumbnailPath, '..') === false) {
        if (file_exists($thumbnailPath)) {
            unlink($thumbnailPath);
        }
    } else {
        $success = false;
    }

    if ($success) {
        echo json_encode(array("status" => "success"));
    } else {
        echo json_encode(array("status" => "error", "message" => "Failed to delete files or invalid paths."));
    }
} else {
    echo json_encode(array("status" => "error", "message" => "Missing parameters."));
}
?>
