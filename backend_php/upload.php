<?php

header("Content-Type: application/json");

// 📁 Base upload directory
$baseDir = "uploads/";

// 📁 Folder input
$subFolder = $_POST['folder'] ?? "";

// 🔒 Sanitize folder
$subFolder = preg_replace("/[^a-zA-Z0-9_\-\/]/", "", $subFolder);

// 📦 Target directory
$targetDir = $baseDir . $subFolder;

// Ensure slash
if (substr($targetDir, -1) !== "/") {
    $targetDir .= "/";
}

// Create folder
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0777, true);
}

// ❌ No file
if (!isset($_FILES["file"])) {
    echo json_encode([
        "status" => "error",
        "message" => "No file received"
    ]);
    exit;
}

$file = $_FILES["file"];

// 🔒 filename safe
$filename = preg_replace("/[^a-zA-Z0-9._-]/", "_", basename($file["name"]));

// size limit
if ($file["size"] > 200 * 1024 * 1024) {
    echo json_encode([
        "status" => "error",
        "message" => "File too large"
    ]);
    exit;
}

// blocked extensions
$blocked = ["php", "sh", "bat"];
$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

if (in_array($ext, $blocked)) {
    echo json_encode([
        "status" => "error",
        "message" => "File type not allowed"
    ]);
    exit;
}

// unique name
// $finalName = time() . "_" . rand(1000,9999) . "_" . $filename;
$customName = $_POST['name'] ?? null;

if ($customName) {
    $finalName = preg_replace("/[^a-zA-Z0-9._-]/", "_", $customName);
} else {
    $finalName = time() . "_" . rand(1000,9999) . "_" . $filename;
}

$targetFile = $targetDir . $finalName;

// move file
if (move_uploaded_file($file["tmp_name"], $targetFile)) {

    // 🔥 FIX: correct URL building
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        ? "https://"
        : "http://";

    $host = $_SERVER['HTTP_HOST'];

    $url = $protocol . $host . "/" . $targetFile;

    echo json_encode([
        "status" => "success",
        "url" => $url,
        "name" => $finalName,
        "path" => $targetFile
    ]);

} else {
    echo json_encode([
        "status" => "error",
        "message" => "Upload failed"
    ]);
}
?>







