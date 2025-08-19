<?php
require_once realpath(__DIR__ . '/../../../../models/Notification.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');

header('Content-Type: application/json');

$mongoDBConnection = new MongoDBConnection();

$count_notifications = count(Notification::getNotificationByCondition($mongoDBConnection, [
    'to' => 'admin',
    'read_by' => ['$ne' => $adminId]
]));

$notifications = Notification::getNotificationByCondition($mongoDBConnection, [
    'to' => 'admin'
]);
$response = [
    'count' => $count_notifications,
    'notifications' => $notifications
];

echo json_encode($response);
?>