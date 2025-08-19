<?php

require_once realpath(__DIR__ . '/../../../../models/ShippingMethod.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
$mongoDBConnection = new MongoDBConnection();

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $shippingMethod = ShippingMethod::getShippingMethodByCondition($mongoDBConnection,['_id' => new MongoDB\BSON\ObjectID($id)]);
    echo json_encode($shippingMethod[0]);
}
?>
