<?php
require_once realpath(__DIR__ . '/../../../../models/Notification.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
session_start();

// Simulated user ID, replace with your actual user session or authentication mechanism
$userId = $_SESSION['admin_id'] ?? 'default_user_id'; 

$mongoDBConnection = new MongoDBConnection();

$result = Notification::markAllAsRead($mongoDBConnection, $userId);

if ($result) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
?>
