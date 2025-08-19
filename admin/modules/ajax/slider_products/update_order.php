<?php
session_start();
require_once realpath(__DIR__ . '/../../../../models/SliderProduct.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

try {
    $mongoDBConnection = new MongoDBConnection();
    
    $sliderId = $_POST['slider_id'];
    $products = json_decode($_POST['products'], true);
    
    // Get current products array
    $slider = SliderProduct::getSliderProductByCondition($mongoDBConnection, [
        '_id' => new MongoDB\BSON\ObjectId($sliderId)
    ])[0];
    
    // Create new products array maintaining order
    $orderedProducts = array_map(function($item) {
        return $item['product_id'];
    }, $products);
    
    // Update the slider with the new product order
    $success = SliderProduct::updateData(
        $mongoDBConnection,
        ['_id' => new MongoDB\BSON\ObjectId($sliderId)],
        ['products' => $orderedProducts],
        '$set'
    );
    
    echo json_encode([
        'success' => true,
        'message' => 'تم تحديث ترتيب المنتجات بنجاح'
    ]);
} catch (Exception $e) {
    error_log("Error updating product order: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'حدث خطأ أثناء تحديث ترتيب المنتجات'
    ]);
} 