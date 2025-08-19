<?php
session_start();
require_once '../includes/MongoDBConnection.php';
require_once '../models/Product.php';
require_once '../models/Category.php';

header('Content-Type: application/json');
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}
if (empty($_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'معرّف المنتج مفقود']);
    exit;
}

$mongoDBConnection = new MongoDBConnection();
$id = $_POST['id'];
$products = Product::getProductByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($id)]);
if (empty($products)) {
    echo json_encode(['success' => false, 'message' => 'المنتج غير موجود']);
    exit;
}
$product = $products[0];
$update = [];
// تحديث category إذا كان ناقصاً
if (
    (!isset($product['category']) || !$product['category'] || (is_string($product['category']) && trim($product['category']) === '') || (is_array($product['category']) && empty($product['category'])))
    && !empty($product['parentsCategory'])
) {
    // تحويل parentsCategory إلى مصفوفة عادية إذا كانت BSONArray
    $parentsArray = is_array($product['parentsCategory']) ? $product['parentsCategory'] : iterator_to_array($product['parentsCategory']);
    $validParent = null;
    foreach (array_reverse($parentsArray) as $parent) {
        if ($parent instanceof MongoDB\BSON\ObjectId) {
            $validParent = $parent;
            break;
        } elseif (is_string($parent) && strlen($parent) === 24) {
            $validParent = new MongoDB\BSON\ObjectId($parent);
            break;
        } elseif (is_array($parent) && isset($parent['$oid']) && strlen($parent['$oid']) === 24) {
            $validParent = new MongoDB\BSON\ObjectId($parent['$oid']);
            break;
        }
    }
    if ($validParent) {
        $update['category'] = $validParent;
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'parentsCategory لا يحتوي على قيمة صالحة',
            'debug' => $parentsArray
        ]);
        exit;
    }
}
// تحديث Country_sale_id إذا كان ناقصاً
if (empty($product['Country_sale_id'])) {
    $update['Country_sale_id'] = new MongoDB\BSON\ObjectId('675aa47aeb6b0a2f19025807');
}
if (empty($update)) {
    echo json_encode(['success' => false, 'message' => 'لا يحتاج تحديث']);
    exit;
}
Product::updateData($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($id)], $update, $id);
echo json_encode(['success' => true]); 