<?php
// cleanup.php
// This script automatically deletes old files from your Hostinger server to prevent storage from filling up.

function cleanup_directory($dir_name, $retention_days) {
    $target_dir = __DIR__ . "/" . $dir_name . "/";
    
    if (!is_dir($target_dir)) {
        echo "Directory not found: " . $target_dir . "<br>\n";
        return;
    }

    $files = glob($target_dir . "*.*");
    $now = time();
    $deleted_count = 0;

    foreach ($files as $file) {
        if (is_file($file)) {
            $last_modified = filemtime($file);
            $age_days = ($now - $last_modified) / (60 * 60 * 24);

            if ($age_days > $retention_days) {
                if (unlink($file)) {
                    $deleted_count++;
                }
            }
        }
    }

    echo "Cleanup for '$dir_name' complete. Deleted $deleted_count files older than $retention_days days.<br>\n";
}

// 1. Cleanup 'previews' folder (Thumbnail images/videos) - Keep for 7 days
cleanup_directory("previews", 7);

// 2. Cleanup 'recordings' folder (Call Recordings) - Keep for 15 days
cleanup_directory("recordings", 15);

// 3. Cleanup 'downloads' folder (File Explorer Downloads) - Keep for 2 days
cleanup_directory("downloads", 2);

?>
