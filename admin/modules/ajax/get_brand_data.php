<?php

require_once realpath(__DIR__ . '/../../../models/Brand.php');
require_once realpath(__DIR__ . '/../../../includes/MongoDBConnection.php');
$mongoDBConnection = new MongoDBConnection();

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $brand = Brand::getBrandByCondition($mongoDBConnection,['_id' => new MongoDB\BSON\ObjectID($id)]);
    echo json_encode($brand[0]);
}
?>
