<?php

require_once realpath(__DIR__ . '/../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../models/Admin.php');

$mongoDBConnection = new MongoDBConnection();

if (isset($_POST['id']) && isset($_POST['status'])) {
    $id = new MongoDB\BSON\ObjectId($_POST['id']);
    
    $status = (int) $_POST['status'];
    $condition = ['_id' => $id];
    $update_arr = ['status' => $status];

    $update_obj = (object) $update_arr;
    $update = Admin::updateData($mongoDBConnection, $condition, $update_obj);

    if ($update) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
}
?>
