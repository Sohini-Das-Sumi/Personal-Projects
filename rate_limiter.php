<?php
require_once "conn.php";

define("REQUEST_LIMIT", 10);
define("WINDOW_SECONDS", 300);   // 5 minutes
define("BLOCK_SECONDS", 900);    // 15 minutes

$ip = $_SERVER['REMOTE_ADDR'] ?? null;
$now = new DateTime();

if (!$ip) {
    // Skip rate limiting if IP is not available (e.g., CLI or missing server config)
    return;
}

// 1. Check if IP is blocked
$stmt = $pdo->prepare(
    "SELECT blocked_until FROM blocked_ips WHERE ip_address = ?"
);
$stmt->execute([$ip]);
$blocked = $stmt->fetch(PDO::FETCH_ASSOC);

if ($blocked) {
    $blockedUntil = new DateTime($blocked['blocked_until']);

    if ($blockedUntil > $now) {
        $remaining = $blockedUntil->getTimestamp() - $now->getTimestamp();

        http_response_code(429);
        echo json_encode([
            "error" => "IP blocked",
            "retry_after_seconds" => $remaining,
            "retry_after_minutes" => ceil($remaining / 60)
        ]);
        exit;
    } else {
        // unblock expired IP
        $pdo->prepare(
            "DELETE FROM blocked_ips WHERE ip_address = ?"
        )->execute([$ip]);
    }
}

// 2. Get rate limit record
$stmt = $pdo->prepare(
    "SELECT request_count, window_start FROM rate_limits WHERE ip_address = ?"
);
$stmt->execute([$ip]);
$rate = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$rate) {
    // First request
    $pdo->prepare(
        "INSERT INTO rate_limits (ip_address, request_count, window_start)
         VALUES (?, 1, ?)"
    )->execute([$ip, $now->format("Y-m-d H:i:s")]);

    return;
}

// 3. Check window expiry
$windowStart = new DateTime($rate['window_start']);
$elapsed = $now->getTimestamp() - $windowStart->getTimestamp();

if ($elapsed > WINDOW_SECONDS) {
    // Reset window
    $pdo->prepare(
        "UPDATE rate_limits
         SET request_count = 1, window_start = ?
         WHERE ip_address = ?"
    )->execute([$now->format("Y-m-d H:i:s"), $ip]);

    return;
}

// 4. Increment count
$requestCount = $rate['request_count'] + 1;

if ($requestCount > REQUEST_LIMIT) {
    // Block IP
    $blockedUntil = (clone $now)->modify("+15 minutes");

    $pdo->prepare(
        "REPLACE INTO blocked_ips (ip_address, blocked_until)
         VALUES (?, ?)"
    )->execute([$ip, $blockedUntil->format("Y-m-d H:i:s")]);

    http_response_code(429);
    echo json_encode([
        "error" => "Too many requests",
        "blocked_until" => $blockedUntil->format("Y-m-d H:i:s")
    ]);
    exit;
}

// 5. Update count
$pdo->prepare(
    "UPDATE rate_limits SET request_count = ? WHERE ip_address = ?"
)->execute([$requestCount, $ip]);
