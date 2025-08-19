<?php
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../enum/ProductStatusEnum.php');
require_once realpath(__DIR__ . '/../../../enum/ProductRequestEnum.php');
session_start();

$mongoDBConnection = new MongoDBConnection();
$token = $_SESSION['token'];
$adminData = $mongoDBConnection->getAdminDataFromToken($token);
$is_basic = $adminData->is_basic;
$admin_id = $adminData->id;


if (isset($_POST['id'])) {
    $id = $_POST['id']; // Get the ID from the POST data

    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    if ($is_basic == 0) {
        $update_arr['type_request'] = (int)ProductRequestEnum::EDITREQUEST->value;
        $update_arr['status'] = (int)ProductStatusEnum::PENDING->value;
        $update = Product::updateData($mongoDBConnection, $condition, $update_arr);
    }
    // Delete the 'offer' field from the product
    $result = Product::deleteField($mongoDBConnection, $condition, 'discount');

    if ($result) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete offer']);
    }
}
?>
