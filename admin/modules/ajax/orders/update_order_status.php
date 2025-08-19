<?php
require_once realpath(__DIR__ . '/../../../../models/Order.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
$mongoDBConnection = new MongoDBConnection();
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'], $_POST['status'])) {
    $orderId = $_POST['id'];
    $newStatus = $_POST['status'];
    $updateData = [
        '$set' => ['orderStatus' => $newStatus]
    ];
    if ($newStatus === 'delivered') {
        $updateData['$set']['completedAt'] = new MongoDB\BSON\UTCDateTime((new DateTime())->getTimestamp() * 1000); // وقت بالميلي ثانية
    }

    $token = $_SESSION['token'];
    $adminData = $mongoDBConnection->getAdminDataFromToken($token);
    $is_basic = $adminData->is_basic;
    $admin_id = $adminData->id;
    $result = Order::updateOrder($mongoDBConnection, $orderId, $updateData, $admin_id);
    if ($result) {
        echo json_encode(['status' => 'success', 'message' => 'Order status updated successfully.']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to update order status.']);
    }
}
?>