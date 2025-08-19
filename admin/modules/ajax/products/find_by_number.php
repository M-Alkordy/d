<?php
require_once realpath(__DIR__ . '/../../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
session_start();
header('Content-Type: application/json; charset=utf-8');

// تحقق من وجود جلسة admin
if (!isset($_SESSION['token'])) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

if (!isset($_POST['product_number']) || trim($_POST['product_number']) === '') {
    echo json_encode(['success' => false, 'message' => 'يرجى إدخال رقم المنتج']);
    exit;
}

$product_number = trim($_POST['product_number']);
$mongoDBConnection = new MongoDBConnection();

$condition = [
    '$or' => [
        ['product_number' => $product_number],
        ['product_number' => (int)$product_number]
    ]
];
$product = Product::getProductByCondition($mongoDBConnection, $condition);

if ($product && count($product) > 0) {
    $p = $product[0];
    echo json_encode([
        'success' => true,
        '_id' => (string)$p['_id'],
        'name' => isset($p['name']['AR']) ? $p['name']['AR'] : (isset($p['name']) ? $p['name'] : 'بدون اسم'),
        'status' => $p['status'],
    ]);
    exit;
} else {
    echo json_encode(['success' => false, 'message' => 'المنتج غير موجود']);
    exit;
} 