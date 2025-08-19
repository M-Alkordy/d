<?php

require_once realpath(__DIR__ . '/../../../../models/PaymentMethod.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
$mongoDBConnection = new MongoDBConnection();

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $paymentMethod = PaymentMethod::getBPaymentMethodByCondition($mongoDBConnection,['_id' => new MongoDB\BSON\ObjectID($id)]);
    echo json_encode($paymentMethod[0]);
}
?>
