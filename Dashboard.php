<?php
// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "smart_flood_db";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get latest readings
$sql = "SELECT * FROM water_level_readings ORDER BY reading_time DESC LIMIT 50";
$result = $conn->query($sql);

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total_readings,
    AVG(water_level) as avg_level,
    MAX(water_level) as max_level,
    MIN(water_level) as min_level,
    MAX(reading_time) as last_reading
FROM water_level_readings";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Water Level Monitoring Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .dashboard { max-width: 1200px; margin: 0 auto; }
        .stats { display: flex; flex-wrap: wrap; gap: 20px; margin-bottom: 20px; }
        .stat-card { background: #f5f5f5; padding: 20px; border-radius: 8px; flex: 1; min-width: 200px; }
        .stat-value { font-size: 24px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f2f2f2; }
        .risk-low { color: green; }
        .risk-medium { color: orange; }
        .risk-high { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <div class="dashboard">
        <h1>🌊 Water Level Monitoring Dashboard</h1>
        
        <div class="stats">
            <div class="stat-card">
                <h3>Current Water Level</h3>
                <div class="stat-value <?= getRiskClass($stats['avg_level']) ?>">
                    <?= round($stats['avg_level'], 2) ?> / 10
                </div>
            </div>
            <div class="stat-card">
                <h3>Total Readings</h3>
                <div class="stat-value"><?= $stats['total_readings'] ?></div>
            </div>
            <div class="stat-card">
                <h3>Last Reading</h3>
                <div class="stat-value"><?= $stats['last_reading'] ?></div>
            </div>
        </div>

        <h2>Recent Readings</h2>
        <table>
            <tr>
                <th>Time</th>
                <th>Distance (cm)</th>
                <th>Water Level</th>
                <th>Risk Assessment</th>
            </tr>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $row['reading_time'] ?></td>
                <td><?= $row['distance_cm'] ?> cm</td>
                <td class="<?= getRiskClass($row['water_level']) ?>">
                    <?= round($row['water_level'], 2) ?> / 10
                </td>
                <td><?= getRiskAssessment($row['water_level']) ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
        
        <p style="margin-top: 20px;">
            <a href="predict.php">Go to Flood Prediction</a> | 
            <a href="<?= $_SERVER['PHP_SELF'] ?>">Refresh Data</a>
        </p>
    </div>
</body>
</html>

<?php
function getRiskClass($level) {
    if ($level < 3.5) return 'risk-low';
    if ($level < 6.5) return 'risk-medium';
    return 'risk-high';
}

function getRiskAssessment($level) {
    if ($level < 3.5) return 'Low Risk';
    if ($level < 6.5) return 'Moderate Risk';
    return 'HIGH RISK - Immediate Attention Needed';
}

$conn->close();
?>