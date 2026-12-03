<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = getenv("DB_HOST");
$dbname = getenv("DB_NAME");
$username = getenv("DB_USER");
$password = getenv("DB_PASS");
$port = getenv("DB_PORT");

$caPath = "/etc/secrets/ca.pem";

try {

    if (!is_readable($caPath)) {
        throw new Exception("Aiven CA certificate is missing or unreadable.");
    }

    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
    $dsn .= ";sslmode=verify-ca;sslrootcert='$caPath'";

    $pdo = new PDO(
        $dsn,
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

} catch (Throwable $e) {

    error_log("Database connection error: " . $e->getMessage());

    die("Database connection failed. Please check database settings.");

}

function requireLogin() {

    if (!isset($_SESSION["user_id"])) {
        header("Location: login.php");
        exit;
    }

}
