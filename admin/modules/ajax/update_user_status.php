<?php

require_once realpath(__DIR__ . '/../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../models/User.php');

$mongoDBConnection = new MongoDBConnection();

if (isset($_POST['id']) && isset($_POST['status'])) {
    $id = $_POST['id'];
    $status = (int) $_POST['status'];
    
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $update_arr = ['status' => $status];
    $update = User::updateData($mongoDBConnection, $condition, $update_arr);

    if ($update) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
}
?>
