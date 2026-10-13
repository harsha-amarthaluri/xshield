<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

echo json_encode([
    "status" => "online",
    "service" => "XShield PHP Backend",
    "timestamp" => time()
]);
