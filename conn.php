<?php
try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=rate_limiter_db;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]
    );
} catch (PDOException $e) {
    // Database connection failed, but don't output HTML here
    $pdo = null;
}
?>
