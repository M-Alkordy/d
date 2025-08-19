<?php

require_once realpath(__DIR__ . '/../../../../models/DeliveryMan.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
$mongoDBConnection = new MongoDBConnection();

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $deliveryMan = DeliveryMan::getDeliveryManByCondition($mongoDBConnection,['_id' => new MongoDB\BSON\ObjectID($id)]);
    echo json_encode($deliveryMan[0]);
}
?>
