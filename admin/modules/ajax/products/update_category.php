<?php
require_once realpath(__DIR__ . '/../../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../../models/AttributeClass.php');
require_once realpath(__DIR__ . '/../../../../models/DetailProduct.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');

$mongoDBConnection = new MongoDBConnection();

$productId = $_POST['product_id'] ?? null;
$newCategoryId = $_POST['category_id'] ?? null;

if (!$productId || !$newCategoryId) {
    echo json_encode(['success' => false, 'message' => 'Missing product_id or category_id']);
    exit;
}

$product = Product::getProductByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($productId)]);
if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Product not found']);
    exit;
}
$product = $product[0];

$parents = Category::getParentIds($mongoDBConnection, $newCategoryId);
$allCategories = array_merge([new MongoDB\BSON\ObjectId($newCategoryId)], $parents);


$allowedAttributes = AttributeClass::getAttributeArrayByCondition($mongoDBConnection, ['category' => ['$in' => $allCategories]]);

$allowedAttributeIds = array_map(fn($attr) => (string)$attr['_id'], $allowedAttributes);

// حذف الاتربيوت غير المسموحة من بقية الـ variants (ما عدا الأول)
if (!empty($product['variants'])) {
    foreach ($product['variants'] as $i => &$variant) {
        if ($i === 0) continue; // لا تعدل أول عنصر
        if (!empty($variant['attributes'])) {
            $attributes = is_array($variant['attributes']) ? $variant['attributes'] : iterator_to_array($variant['attributes']);
            $filteredAttributes = array_filter(
                $attributes,
                fn($attr) => in_array((string)$attr['attribute'], $allowedAttributeIds)
            );
            $variant['attributes'] = array_values($filteredAttributes);
        }
    }
    unset($variant); // good practice after reference in foreach
}

// تحقق من تفاصيل المنتج (detailProduct)
if (!empty($product['detail_products'])) {
    $detailProducts = DetailProduct::getDetailProductByCondition($mongoDBConnection, ['_id' => ['$in' => $product['detail_products']]]);
    $filteredDetails = array_filter($detailProducts, function($detail) use ($allCategories) {
        return in_array((string)$detail['category'], array_map('strval', $allCategories));
    });
    $product['detail_products'] = array_map(fn($d) => $d['_id'], $filteredDetails);
}

// تحديث parentsCategory
$product['parentsCategory'] = $parents;

// تحديث الفئة
$product['category'] = new MongoDB\BSON\ObjectId($newCategoryId);

// حفظ التعديلات
Product::updateData($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($productId)], $product);

echo json_encode(['success' => true]); 