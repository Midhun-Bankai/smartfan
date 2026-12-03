<?php
require_once "config.php";
requireLogin();

$stmt = $pdo->prepare("SELECT action, details, created_at FROM activity_logs WHERE user_id = ? ORDER BY id DESC LIMIT 100");
$stmt->execute([$_SESSION["user_id"]]);
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity History | SmartFan</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="dashboard.php"><span class="brand-mark small">SF</span> SmartFan</a>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a class="active" href="history.php">History</a>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <main class="container">
        <section class="welcome-row">
            <div>
                <p class="eyebrow">SMART ROOM MANAGEMENT</p>
                <h1>Activity history</h1>
                <p class="muted">A record of detection and fan status changes.</p>
            </div>
            <a class="secondary-link" href="dashboard.php">Back to dashboard</a>
        </section>

        <section class="panel">
            <?php if (!$activities): ?>
                <div class="empty-state">
                    <h2>No activity yet</h2>
                    <p class="muted">Use the dashboard simulation to create activity records.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Activity</th><th>Details</th><th>Date and time</th></tr></thead>
                        <tbody>
                            <?php foreach ($activities as $activity): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($activity["action"]) ?></strong></td>
                                    <td><?= htmlspecialchars($activity["details"]) ?></td>
                                    <td><?= htmlspecialchars($activity["created_at"]) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
