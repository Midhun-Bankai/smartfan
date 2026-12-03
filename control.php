<?php
require_once "config.php";
requireLogin();

header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "POST request required."]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);

if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid request."]);
    exit;
}

$userId = $_SESSION["user_id"];
$action = $input["action"] ?? "";
$allowedDelays = [30, 60, 120, 300];

$stmt = $pdo->prepare("SELECT id, fan_status, detection_status, off_delay FROM fan_status WHERE user_id = ?");
$stmt->execute([$userId]);
$current = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$current) {
    $create = $pdo->prepare("INSERT INTO fan_status (user_id) VALUES (?)");
    $create->execute([$userId]);
    $stmt->execute([$userId]);
    $current = $stmt->fetch(PDO::FETCH_ASSOC);
}

$fan = $current["fan_status"];
$presence = $current["detection_status"];
$delay = (int)$current["off_delay"];
$logAction = "";
$details = "";

if ($action === "detected") {
    $presence = "DETECTED";
    $fan = "ON";
    $logAction = "Human detected";
    $details = "Presence detected. Fan switched ON.";
} elseif ($action === "empty") {
    $presence = "EMPTY";
    $logAction = "Room empty";
    $details = "No person detected. OFF timer started.";
} elseif ($action === "timer_off") {
    $presence = "EMPTY";
    $fan = "OFF";
    $logAction = "Fan switched OFF";
    $details = "OFF timer completed. Fan switched OFF.";
} elseif ($action === "set_delay") {
    $newDelay = (int)($input["delay"] ?? 30);
    if (!in_array($newDelay, $allowedDelays, true)) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Invalid timer value."]);
        exit;
    }
    $delay = $newDelay;
    $logAction = "Timer updated";
    $details = "Automatic OFF delay set to " . $delay . " seconds.";
} else {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Unknown action."]);
    exit;
}

$update = $pdo->prepare("UPDATE fan_status SET fan_status = ?, detection_status = ?, off_delay = ?, updated_at = NOW() WHERE user_id = ?");
$update->execute([$fan, $presence, $delay, $userId]);

if ($logAction !== "") {
    $log = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, ?, ?)");
    $log->execute([$userId, $logAction, $details]);
}

echo json_encode([
    "success" => true,
    "fan" => $fan,
    "presence" => $presence,
    "delay" => $delay
]);
