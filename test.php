<?php


require_once 'includes/database.php';

try {
    $db = new Database();
    $conn = $db->connect();
    echo "✅ Connection successful!";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>