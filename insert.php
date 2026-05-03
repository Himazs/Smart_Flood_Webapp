<?php
// insert.php - Receive data from ESP8266 sensor
header('Content-Type: text/plain');

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "smart_flood_db";

// Get data from ESP8266
$distance = isset($_GET['level']) ? floatval($_GET['level']) : null;
$sensor_id = isset($_GET['sensor_id']) ? intval($_GET['sensor_id']) : 1;

if ($distance === null) {
    http_response_code(400);
    echo "ERROR: No water level data received";
    exit();
}

// Create connection without selecting database first
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_error) {
    http_response_code(500);
    echo "ERROR: Database connection failed: " . $conn->connect_error;
    exit();
}

// Check if database exists, create if not
if (!$conn->select_db($dbname)) {
    // Database doesn't exist, create it
    $createDbSql = "CREATE DATABASE $dbname";
    if ($conn->query($createDbSql)) {
        echo "Created database '$dbname'. ";
        $conn->select_db($dbname);
        
        // Create tables with correct structure
        $createTablesSql = "
        CREATE TABLE water_level_readings (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            distance_cm FLOAT NOT NULL,
            water_level FLOAT NOT NULL,
            reading_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            sensor_location VARCHAR(50) DEFAULT 'Main Sensor'
        );
        
        CREATE TABLE flood_predictions (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            prediction_score FLOAT NOT NULL,
            risk_level VARCHAR(20) NOT NULL,
            prediction_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            parameters_used TEXT
        );
        
        CREATE TABLE sensor_locations (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            location_name VARCHAR(50) NOT NULL,
            max_distance FLOAT DEFAULT 300.0,
            min_distance FLOAT DEFAULT 10.0,
            sensor_height FLOAT DEFAULT 50.0,
            max_water_depth FLOAT DEFAULT 40.0,
            is_active BOOLEAN DEFAULT TRUE
        );
        
        INSERT INTO sensor_locations (location_name, max_distance, min_distance, sensor_height, max_water_depth) 
        VALUES ('Main River Sensor', 300.0, 2.0, 50.0, 40.0);
        ";
        
        if ($conn->multi_query($createTablesSql)) {
            echo "Created tables. ";
            // Clear multi_query results
            while ($conn->next_result()) {;}
        } else {
            http_response_code(500);
            echo "ERROR: Failed to create tables: " . $conn->error;
            $conn->close();
            exit();
        }
    } else {
        http_response_code(500);
        echo "ERROR: Failed to create database: " . $conn->error;
        $conn->close();
        exit();
    }
}

// Get calibration parameters from database
$calibration_sql = "SELECT max_distance, min_distance, sensor_height, max_water_depth, location_name 
                    FROM sensor_locations WHERE id = ?";
$stmt = $conn->prepare($calibration_sql);
$max_distance = 300.0;
$min_distance = 2.0;
$sensor_height = 50.0;
$max_water_depth = 40.0;
$sensor_location = "Main Sensor";

if ($stmt) {
    $stmt->bind_param("i", $sensor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $calibration = $result->fetch_assoc();
        $max_distance = $calibration['max_distance'];
        $min_distance = $calibration['min_distance'];
        $sensor_height = $calibration['sensor_height'];
        $max_water_depth = $calibration['max_water_depth'];
        $sensor_location = $calibration['location_name'];
    }
    $stmt->close();
}

// Calculate water level using improved formula
if ($distance >= $sensor_height) {
    $water_level = 0; // No water detected
} else {
    $water_depth = $sensor_height - $distance;
    $water_level = ($water_depth / $max_water_depth) * 10;
    $water_level = max(0, min(10, $water_level)); // Clamp between 0-10
}

// Insert data into database
$sql = "INSERT INTO water_level_readings (distance_cm, water_level, sensor_location) VALUES (?, ?, ?)";
$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("dds", $distance, $water_level, $sensor_location);
    
    if ($stmt->execute()) {
        echo "SUCCESS: Data recorded - Distance: " . $distance . "cm, Water Level: " . round($water_level, 2);
        
        // Check if we should trigger a flood prediction (only if water level is high)
        if ($water_level > 7.0) {
            // First check if flood_predictions table exists and has the right structure
            $table_check = $conn->query("SHOW TABLES LIKE 'flood_predictions'");
            if ($table_check && $table_check->num_rows > 0) {
                // Check if prediction_score column exists
                $column_check = $conn->query("SHOW COLUMNS FROM flood_predictions LIKE 'prediction_score'");
                if ($column_check && $column_check->num_rows > 0) {
                    // Simulate flood prediction
                    $prediction_score = $water_level * 0.8 + (rand(0, 20) / 10); // Simulated prediction
                    $risk_level = $prediction_score < 3.5 ? "Low" : ($prediction_score < 6.5 ? "Moderate" : "High");
                    
                    $prediction_sql = "INSERT INTO flood_predictions (prediction_score, risk_level, parameters_used) 
                                       VALUES (?, ?, ?)";
                    $prediction_stmt = $conn->prepare($prediction_sql);
                    $params = json_encode(["water_level" => $water_level, "distance" => $distance]);
                    
                    if ($prediction_stmt) {
                        $prediction_stmt->bind_param("dss", $prediction_score, $risk_level, $params);
                        $prediction_stmt->execute();
                        $prediction_stmt->close();
                        
                        echo " | Flood Prediction: " . round($prediction_score, 2) . " ($risk_level Risk)";
                    }
                }
            }
        }
    } else {
        http_response_code(500);
        echo "ERROR: Failed to insert data: " . $stmt->error;
    }
    
    $stmt->close();
} else {
    http_response_code(500);
    echo "ERROR: Failed to prepare statement: " . $conn->error;
}

$conn->close();
?>