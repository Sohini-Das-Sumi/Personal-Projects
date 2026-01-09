-- This needs to run in xampp server phpmyadmin after creating a database named rate_limiter_db
-- Rate Limits

CREATE TABLE rate_limits (
    ip_address VARCHAR(45) PRIMARY KEY,
    request_count INT NOT NULL,
    window_start DATETIME NOT NULL
);

-- Blocked IPs

CREATE TABLE blocked_ips (
    ip_address VARCHAR(45) PRIMARY KEY,
    blocked_until DATETIME NOT NULL
);
