<?php
require_once realpath(__DIR__ . '/../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../models/BadgeDown.php');



$mongoDBConnection = new MongoDBConnection();

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $badgeDown = BadgeDown::getBadgeUpDownCondition($mongoDBConnection,['_id' => new MongoDB\BSON\ObjectID($id)]);
    echo json_encode($badgeDown[0]);
}
?>

