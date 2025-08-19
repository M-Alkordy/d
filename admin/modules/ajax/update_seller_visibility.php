<?php
require_once realpath(__DIR__ . '/../../../models/Admin.php');
require_once realpath(__DIR__ . '/../../../includes/MongoDBConnection.php');

$mongoDBConnection = new MongoDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sellerId = $_POST['id'];
    $isSeenValue = intval($_POST['is_seen']);
    
    try {
        // Update the seller's is_seen status
        $condition = ['_id' => new MongoDB\BSON\ObjectId($sellerId)];
        $updateData = ['is_seen' => $isSeenValue];
        
        $result = Admin::updateData($mongoDBConnection, $condition, $updateData);
        
        if ($result->getModifiedCount() > 0) {
            echo json_encode([
                'success' => true, 
                'message' => 'تم تحديث حالة الظهور بنجاح',
                'is_seen' => $isSeenValue
            ]);
        } else {
            echo json_encode([
                'success' => false, 
                'message' => 'لم يتم العثور على البائع أو لم تتغير الحالة'
            ]);
        }
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'حدث خطأ أثناء التحديث: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'طريقة الطلب غير صحيحة'
    ]);
}
?> 