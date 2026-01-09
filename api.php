<?php
error_reporting(0);
ini_set('display_errors', 0);
header("Content-Type: application/json");

try {
    require_once "rate_limiter.php";

    // API logic
    echo json_encode([
        "message" => "Request successful"
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "error" => "Internal server error",
        "details" => $e->getMessage()
    ]);
}
?>
