<?php
// alert_settings.php - Configure alert thresholds
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "smart_flood_db";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $warning = floatval($_POST['warning_threshold']);
    $high = floatval($_POST['high_threshold']);
    $emergency = floatval($_POST['emergency_threshold']);
    
    $sql = "UPDATE alert_settings SET threshold = ? WHERE alert_name = ?";
    $stmt = $conn->prepare($sql);
    
    $stmt->bind_param("ds", $warning, 'warning_alert');
    $stmt->execute();
    
    $stmt->bind_param("ds", $high, 'high_alert');
    $stmt->execute();
    
    $stmt->bind_param("ds", $emergency, 'emergency_alert');
    $stmt->execute();
    
    $stmt->close();
}

$settings_sql = "SELECT * FROM alert_settings";
$settings_result = $conn->query($settings_sql);
$settings = [];
while ($row = $settings_result->fetch_assoc()) {
    $settings[$row['alert_name']] = $row;
}
?>

<form method="POST">
    <h3>Alert Threshold Settings</h3>
    <label>Warning Threshold: <input type="number" step="0.1" name="warning_threshold" value="<?= $settings['warning_alert']['threshold'] ?>"></label><br>
    <label>High Alert Threshold: <input type="number" step="0.1" name="high_threshold" value="<?= $settings['high_alert']['threshold'] ?>"></label><br>
    <label>Emergency Threshold: <input type="number" step="0.1" name="emergency_threshold" value="<?= $settings['emergency_alert']['threshold'] ?>"></label><br>
    <button type="submit">Save Settings</button>
</form>