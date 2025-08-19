<?php
require_once realpath(__DIR__ . '/../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../models/Admin.php');



$mongoDBConnection = new MongoDBConnection();

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $employee = Admin::getAdminArrayByCondition($mongoDBConnection,['_id' => new MongoDB\BSON\ObjectID($id)]);
    echo json_encode($employee[0]);
}
?>

