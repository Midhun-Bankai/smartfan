
<?php
require_once "config.php";
requireLogin();

$stmt = $pdo->prepare("SELECT fan_status, detection_status, off_delay FROM fan_status WHERE user_id = ?");
$stmt->execute([$_SESSION["user_id"]]);
$status = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$status) {
    $insert = $pdo->prepare("INSERT INTO fan_status (user_id) VALUES (?)");
    $insert->execute([$_SESSION["user_id"]]);
    $status = ["fan_status" => "OFF", "detection_status" => "EMPTY", "off_delay" => 30];
}

$recent = $pdo->prepare("SELECT action, details, created_at FROM activity_logs WHERE user_id = ? ORDER BY id DESC LIMIT 5");
$recent->execute([$_SESSION["user_id"]]);
$activities = $recent->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | SmartFan</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="js/script.js" defer></script>
    <style>
        .sensor-demo {
            background: #f8fafc;
            padding: 20px;
            border-radius: 12px;
            margin-top: 22px;
        }

        .sensor-input-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .sensor-input-row input {
            padding: 12px;
            width: 160px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 16px;
        }

        .sensor-input-row button {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            background: #2563eb;
            color: white;
            cursor: pointer;
            font-size: 15px;
        }

        .sensor-input-row button:hover {
            background: #1d4ed8;
        }

        .sensor-help {
            color: #64748b;
            font-size: 13px;
            margin-top: 12px;
        }
    </style>
</head>
<body>

<header class="topbar">
    <a class="brand" href="dashboard.php">
        <span class="brand-mark small">SF</span> SmartFan
    </a>
    <nav>
        <a class="active" href="dashboard.php">Dashboard</a>
        <a href="history.php">History</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="container">

    <section class="welcome-row">
        <div>
            <p class="eyebrow">SMART ROOM MANAGEMENT</p>
            <h1>Hello, <?= htmlspecialchars($_SESSION["user_name"]) ?>!</h1>
            <p class="muted">Monitor human presence and fan activity.</p>
        </div>
        <span class="online-pill"><span></span> Simulation ready</span>
    </section>

    <section class="status-grid">

        <article class="status-card">
            <div class="card-icon blue">◉</div>
            <p class="muted">Human presence</p>
            <h2 id="presenceStatus">
                <?= $status["detection_status"] === "DETECTED" ? "Detected" : "Room empty" ?>
            </h2>
            <span class="small-text">Simulated sensor input</span>
        </article>

        <article class="status-card">
            <div class="card-icon green">✣</div>
            <p class="muted">Fan status</p>
            <h2 id="fanStatus" class="<?= $status["fan_status"] === "ON" ? "green-text" : "" ?>">
                <?= htmlspecialchars($status["fan_status"]) ?>
            </h2>
            <span class="small-text">Automatic fan control</span>
        </article>

        <article class="status-card">
            <div class="card-icon orange">◷</div>
            <p class="muted">OFF delay</p>
            <h2><span id="delayValue"><?= (int)$status["off_delay"] ?></span> sec</h2>
            <span class="small-text">Time before fan switches OFF</span>
        </article>

    </section>

    <section class="content-grid">

        <article class="panel">

            <div class="panel-heading">
                <div>
                    <h2>Human Detection Simulation</h2>
                    <p class="muted">Enter a simulated sensor value to control the fan.</p>
                </div>
                <span class="simulation-tag">DEMO MODE</span>
            </div>

            <div class="sensor-demo">
                <h3>Sensor Input</h3>

                <div class="sensor-input-row">
                    <input
                        type="number"
                        id="sensorValue"
                        min="0"
                        max="1"
                        placeholder="Enter 0 or 1"
                    >

                    <button type="button" onclick="submitSensorValue()">
                        Submit Value
                    </button>
                </div>

                <p class="sensor-help">
                    1 = Human detected | 0 = No human detected
                </p>
            </div>

            <div class="simulation-buttons">
                <button class="primary-button" id="detectedButton" type="button">
                    Person detected
                </button>

                <button class="secondary-button" id="emptyButton" type="button">
                    Room empty
                </button>
            </div>

            <div class="timer-box">
                <div>
                    <p class="muted">Automatic OFF countdown</p>
                    <h2 id="countdown">Not started</h2>
                </div>
                <span class="timer-symbol">◷</span>
            </div>

            <label for="delaySelect">Set OFF delay</label>

            <select id="delaySelect">
                <option value="30" <?= (int)$status["off_delay"] === 30 ? "selected" : "" ?>>30 seconds</option>
                <option value="60" <?= (int)$status["off_delay"] === 60 ? "selected" : "" ?>>1 minute</option>
                <option value="120" <?= (int)$status["off_delay"] === 120 ? "selected" : "" ?>>2 minutes</option>
                <option value="300" <?= (int)$status["off_delay"] === 300 ? "selected" : "" ?>>5 minutes</option>
            </select>

            <p class="small-text">
                The timer resets if a person is detected again.
            </p>

            <div id="message" class="message" aria-live="polite">
                Select a detection option to begin.
            </div>

        </article>

        <article class="panel fan-panel">
            <h2>Fan Controller</h2>

            <div class="fan-visual" id="fanVisual">
                <span>✣</span>
            </div>

            <h2 id="fanVisualStatus">
                <?= htmlspecialchars($status["fan_status"]) ?>
            </h2>

            <p class="muted">
                The fan status changes automatically when human presence is simulated.
            </p>

            <div class="fan-note">
                Software simulation only — no physical fan is connected.
            </div>
        </article>

    </section>

    <section class="panel recent-panel">
        <div class="panel-heading">
            <h2>Recent Activity</h2>
            <a href="history.php">View all</a>
        </div>

        <?php if (!$activities): ?>
            <p class="muted">No activity recorded yet.</p>
        <?php else: ?>
            <div class="activity-list">
                <?php foreach ($activities as $activity): ?>
                    <div class="activity-row">
                        <span class="activity-dot"></span>
                        <div>
                            <strong><?= htmlspecialchars($activity["action"]) ?></strong>
                            <p class="muted"><?= htmlspecialchars($activity["details"]) ?></p>
                        </div>
                        <time><?= htmlspecialchars($activity["created_at"]) ?></time>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</main>

<script>
window.smartFanConfig = {
    status: <?= json_encode($status["fan_status"]) ?>,
    presence: <?= json_encode($status["detection_status"]) ?>,
    delay: <?= (int)$status["off_delay"] ?>,
    controlUrl: "control.php"
};

function submitSensorValue() {
    const input = document.getElementById("sensorValue");
    const value = input.value.trim();

    if (value !== "0" && value !== "1") {
        alert("Please enter only 1 or 0.");
        return;
    }

    if (value === "1") {
        document.getElementById("detectedButton").click();
    } else {
        document.getElementById("emptyButton").click();
    }

    input.value = "";
}

document.getElementById("sensorValue").addEventListener("keydown", function(event) {
    if (event.key === "Enter") {
        submitSensorValue();
    }
});
</script>

</body>
</html>
