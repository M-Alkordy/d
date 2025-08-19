<?php
require_once realpath(__DIR__ . '/../../../../models/InfluencersPayment.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
$mongoDBConnection = new MongoDBConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'], $_POST['status'])) {
    $influencersPaymentId = $_POST['id'];
    $newStatus = $_POST['status'];

    $updateData = ['status' => $newStatus];

    $result = InfluencersPayment::updateInfluencersPayment($mongoDBConnection, $influencersPaymentId, $updateData);

    if ($result) {
        echo json_encode(['status' => 'success', 'message' => 'Order status updated successfully.']);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to update order status.']);
    }
}
?>
