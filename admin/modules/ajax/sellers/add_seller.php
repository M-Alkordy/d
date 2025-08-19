<?php
require_once realpath(__DIR__ . '/../../../../models/Country.php');
require_once realpath(__DIR__ . '/../../../../models/Admin.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../modules/upload.php');

$mongoDBConnection = new MongoDBConnection();

try {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $time = time();
        $currentDateTime = date('Y-m-d H:i:s');

        // Check if email already exists
        $existingUser = Admin::getAdminByCondition($mongoDBConnection, ['email' => $_POST['email']]);
        if ($existingUser) {
            echo json_encode([
                "status" => "error",
                "message" => "البريد الالكتروني مسجل مسبقاً"
            ]);
            exit;
        }

        // Prepare the data to be inserted
        $insert_arr = [
            'name' => $_POST['name'],
            'phone' => $_POST['phone'],
            'email' => $_POST['email'],
            'country_sale_id' => new MongoDB\BSON\ObjectId($_POST['country_sale_id']),
            'name_store' => $_POST['name_store'],
            'commercial_registration_no' => $_POST['commercial_registration_no'],
            'date_commercial_registry' => $_POST['date_commercial_registry'],
            'gender' => $_POST['gender'],
            'address' => $_POST['address'],
            'is_basic' => 0,
            'status' => 2,
            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime
        ];

        // Handle image upload if provided
        if (!empty($_FILES['image']['name'])) {
            $img = upload_images('image', '../../../../images/sellers/', $time . rand(0, 9) . '_main');
            $insert_arr['image'] = 'sellers/' . $img;
        } else {
            $insert_arr['image'] = null;
        }

        // Handle password if provided
        if (isset($_POST['password']) && !empty($_POST['password'])) {
            $password_jwt = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $insert_arr['password'] = $password_jwt;
        }

        // Define default modules for the seller
        $insert_arr['modules'] = [
            [
                "edit" => 1,
                "add" => 1,
                "update" => 1,
                "delete" => 1,
                "name" => "منتجات",
                "links" => "products",
                "show" => 1,
                "icon" => "icon-copy",
                "status" => 1
            ],
            [
                "edit" => 1,
                "add" => 1,
                "update" => 1,
                "delete" => 1,
                "name" => "اضافة منتج",
                "links" => "addProduct",
                "show" => 1,
                "icon" => "icon-users",
                "status" => 0
            ],
            [
                "edit" => 1,
                "add" => 1,
                "update" => 1,
                "delete" => 1,
                "name" => "ادارة منتجات البائعون",
                "links" => "productSellerManage",
                "show" => 1,
                "icon" => "icon-copy",
                "status" => 1
            ]
        ];

        // Insert the new seller into the database
        Admin::insertAdmin($mongoDBConnection, $insert_arr);

        // Respond with success message
        echo json_encode([
            "status" => "success",
            "message" => "تم تسجيل طلبك وبانتظار موافقة الادمن"
        ]);
        exit;
    }
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => "حدث خطأ أثناء التسجيل. يرجى المحاولة لاحقاً."
    ]);
    exit;
}
?>
