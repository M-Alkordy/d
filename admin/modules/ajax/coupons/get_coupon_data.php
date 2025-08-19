<?php

require_once realpath(__DIR__ . '/../../../../models/Coupon.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
$mongoDBConnection = new MongoDBConnection();

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $coupon = Coupon::getCouponArrayByCondition($mongoDBConnection,['_id' => new MongoDB\BSON\ObjectID($id)]);
    echo json_encode($coupon[0]);
}
?>

