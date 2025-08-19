<?php
session_start();
require_once realpath(__DIR__ . '/../../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

$mongoDBConnection = new MongoDBConnection();

if (isset($_POST['category_id']) && !empty($_POST['category_id'])) {
    $categoryId = $_POST['category_id'];
    
    try {
        $category = Category::getCategoryByCondition($mongoDBConnection, [
            '_id' => new MongoDB\BSON\ObjectId($categoryId)
        ]);
        
        if (!empty($category)) {
            echo json_encode([
                'success' => true,
                'data' => [
                    '_id' => $category[0]['_id']->__toString(),
                    'name' => $category[0]['name']
                ]
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'الفئة غير موجودة'
            ]);
        }
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'خطأ في الحصول على معلومات الفئة: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'معرف الفئة مطلوب'
    ]);
}
?> 