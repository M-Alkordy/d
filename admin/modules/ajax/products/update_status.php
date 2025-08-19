<?php
require_once realpath(__DIR__ . '/../../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
$mongoDBConnection = new MongoDBConnection();

if (isset($_POST['id']) && isset($_POST['status'])) {
    $id = $_POST['id'];
    $status = $_POST['status'];

    // Validate status value to avoid any tampering
    if ($status != 1 && $status != 0) {
        echo json_encode(array('success' => false, 'message' => 'Invalid status value.'));
        exit;
    }

    // Perform the update in the database
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $update_obj = ['status' => (int) $status];

    // Example MongoDB update query
    $updateResult = Product::updateData($mongoDBConnection, $condition, $update_obj);
    echo json_encode(array('success' => true));
} else {
    echo json_encode(array('success' => false, 'message' => 'Invalid request.'));
    exit;
}
?>