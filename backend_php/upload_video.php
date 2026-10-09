<?php
header("Content-Type: application/json");

// Allow cross-origin requests
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$uploadDirVideos = "videos/";
$uploadDirThumbnails = "thumbnails/";

if (!is_dir($uploadDirVideos)) {
    mkdir($uploadDirVideos, 0777, true);
}
if (!is_dir($uploadDirThumbnails)) {
    mkdir($uploadDirThumbnails, 0777, true);
}

$response = array("status" => "error", "message" => "Unknown error");

// Check if both files are uploaded
if (isset($_FILES['video']) && isset($_FILES['thumbnail'])) {
    $videoFile = $_FILES['video'];
    $thumbnailFile = $_FILES['thumbnail'];

    if ($videoFile['error'] === UPLOAD_ERR_OK && $thumbnailFile['error'] === UPLOAD_ERR_OK) {
        $videoFileName = basename($videoFile['name']);
        $thumbnailFileName = basename($thumbnailFile['name']);

        $videoDest = $uploadDirVideos . $videoFileName;
        $thumbnailDest = $uploadDirThumbnails . $thumbnailFileName;

        if (move_uploaded_file($videoFile['tmp_name'], $videoDest) &&
            move_uploaded_file($thumbnailFile['tmp_name'], $thumbnailDest)) {
            
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
            $baseUrl = $protocol . $_SERVER['HTTP_HOST'] . "/";
            $videoUrl = $baseUrl . $videoDest;
            $thumbnailUrl = $baseUrl . $thumbnailDest;

            $response = array(
                "status" => "success",
                "videoUrl" => $videoUrl,
                "thumbnailUrl" => $thumbnailUrl
            );
        } else {
            $response["message"] = "Failed to move uploaded files.";
        }
    } else {
        $response["message"] = "Error during file upload.";
    }
} else {
    $response["message"] = "Both video and thumbnail files are required.";
}

echo json_encode($response);
?>
