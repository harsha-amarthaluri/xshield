<?php
// delete_file.php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Notice how basename() is completely removed here to preserve folder names!
    $filename = isset($_POST['filename']) ? $_POST['filename'] : '';
    
    // Security check to prevent directory traversal attacks (e.g., trying to use "../")
    if (empty($filename) || strpos($filename, '..') !== false) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid filename']);
        exit;
    }
    
    // Delete file from the specified relative path
    $filePath = __DIR__ . '/' . ltrim($filename, '/');
    
    if (file_exists($filePath)) {
        if (unlink($filePath)) {
            echo json_encode(['status' => 'success', 'message' => 'File deleted']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete file']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'File not found']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>
