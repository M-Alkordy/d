<?php

require_once realpath(__DIR__ . '/../../../models/Guarantee.php');
require_once realpath(__DIR__ . '/../../../includes/MongoDBConnection.php');
$mongoDBConnection = new MongoDBConnection();

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $guarantee = Guarantee::getGuaranteeByCondition($mongoDBConnection,['_id' => new MongoDB\BSON\ObjectID($id)]);
    echo json_encode($guarantee[0]);
}
?>
