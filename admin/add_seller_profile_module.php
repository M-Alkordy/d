<?php
require_once '../includes/MongoDBConnection.php';
$mongoDBConnection = new MongoDBConnection();

$adminCollection = $mongoDBConnection->selectCollection('admins');
$email = 'admin@gmail.com';

// تعريف الموديول الجديد
$newModule = [
    "edit" => 1,
    "add" => 1,
    "update" => 1,
    "delete" => 1,
    "name" => "seller_profile",
    "links" => "seller_profile",
    "show" => "1",
    "icon" => "icon-grid5",
    "status" => 0
];

$admin = $adminCollection->findOne(["email" => $email]);
if ($admin) {
    $modules = isset($admin['modules']) ? $admin['modules'] : [];
    $exists = false;
    foreach ($modules as $mod) {
        if (isset($mod['name']) && $mod['name'] === 'seller_profile') {
            $exists = true;
            break;
        }
    }
    if (!$exists) {
        $modules[] = $newModule;
        $adminCollection->updateOne(
            ['_id' => $admin['_id']],
            ['$set' => ['modules' => $modules]]
        );
        echo json_encode(["success" => true, "message" => "Module added."]);
    } else {
        echo json_encode(["success" => false, "message" => "Module already exists."]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Admin not found."]);
} 