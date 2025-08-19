<?php
require_once realpath(__DIR__ . '/../../../models/VersionMobile.php');
require_once realpath(__DIR__ . '/../../../includes/MongoDBConnection.php');

$mongoDBConnection = new MongoDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id = $_POST['id'];
        $is_new = $_POST['is_new'] === 'true';
        $status = (int)$_POST['status'];
        
        // Validate status based on is_new
        if ($is_new) {
            if (!in_array($status, [0, 1, 2])) {
                throw new Exception('Invalid status for new version');
            }
        } else {
            if (!in_array($status, [0, 1])) {
                throw new Exception('Invalid status for old version');
            }
        }

        $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
        $update = [
            'is_new' => $is_new,
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        VersionMobile::updateData($mongoDBConnection, $condition, $update, '$set');
        
        echo json_encode([
            'success' => true,
            'message' => 'تم تحديث الحالة بنجاح'
        ]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
}
?>
