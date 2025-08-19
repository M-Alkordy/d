<?php
require_once realpath(__DIR__ . '/../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../models/BadgeUp.php');



$mongoDBConnection = new MongoDBConnection();

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $badgeUp = BadgeUp::getBadgeUpByCondition($mongoDBConnection,['_id' => new MongoDB\BSON\ObjectID($id)]);
    echo json_encode($badgeUp[0]);
}
?>

