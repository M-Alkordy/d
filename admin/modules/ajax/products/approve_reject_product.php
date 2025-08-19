<?php
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../enum/ProductStatusEnum.php');
require_once realpath(__DIR__ . '/../../../enum/ProductRequestEnum.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$mongoDBConnection = new MongoDBConnection();

try {
    $action = $_POST['action'] ?? '';
    $productId = $_POST['product_id'] ?? '';
    $reason = $_POST['reason'] ?? '';

    if (empty($productId)) {
        echo json_encode(['success' => false, 'message' => 'معرف المنتج مطلوب']);
        exit;
    }

    if (!in_array($action, ['approve', 'reject'])) {
        echo json_encode(['success' => false, 'message' => 'عملية غير صحيحة']);
        exit;
    }

    $condition = ['_id' => new MongoDB\BSON\ObjectId($productId)];
    
    if ($action === 'approve') {
        $update_arr = [
            'status' => (int) ProductStatusEnum::ACTIVE->value,
            'rejection_reason' => null
        ];
        $message = 'تم قبول المنتج بنجاح';
    } else { // reject
        if (empty($reason)) {
            echo json_encode(['success' => false, 'message' => 'سبب الرفض مطلوب']);
            exit;
        }
        
        $update_arr = [
            'status' => (int) ProductStatusEnum::REJECTED->value,
            'rejection_reason' => $reason
        ];
        $message = 'تم رفض المنتج بنجاح';
    }

    $result = Product::updateData($mongoDBConnection, $condition, $update_arr);
    
    if ($result) {
        echo json_encode([
            'success' => true, 
            'message' => $message,
            'action' => $action
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'فشل في تحديث المنتج']);
    }

} catch (Exception $e) {
    error_log('Error in approve_reject_product.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'حدث خطأ في الخادم']);
}
?> 