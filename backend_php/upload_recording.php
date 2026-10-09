<?php
header('Content-Type: application/json');

// Set the target directory specifically for call recordings
$target_dir = "recordings/";
if (!file_exists($target_dir)) {
    mkdir($target_dir, 0777, true);
}

if(isset($_FILES["file"])) {
    $extension = pathinfo($_FILES["file"]["name"], PATHINFO_EXTENSION);
    
    // Generate a unique filename to prevent overwriting
    $new_filename = uniqid("rec_") . "." . $extension;
    $target_file = $target_dir . $new_filename;

    if (move_uploaded_file($_FILES["file"]["tmp_name"], $target_file)) {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
        $baseUrl = $protocol . $_SERVER['HTTP_HOST'] . "/";
        $public_url = $baseUrl . "recordings/" . $new_filename;
        echo json_encode(["status" => "success", "url" => $public_url]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to move file"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "No file received"]);
}
?>