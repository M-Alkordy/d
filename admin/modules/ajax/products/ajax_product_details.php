<?php
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../../models/DetailProduct.php');
require_once realpath(__DIR__ . '/../../../../models/DetailProductValues.php');

$mongoDBConnection = new MongoDBConnection();

header('Content-Type: application/json');

if (isset($_GET['categoryId'])) {
    try {
        $categoryId = new MongoDB\BSON\ObjectId($_GET['categoryId']);
        
        $allCategoryIds = Category::getParentIds($mongoDBConnection, $_GET['categoryId']);
        $allCategoryIds[] = $categoryId;
        
        $productDetails = DetailProduct::getDetailProductByCondition($mongoDBConnection, [
            'category' => ['$in' => $allCategoryIds]
        ]);

        foreach ($productDetails as &$productDetail) {
            if (isset($productDetail['values']) && !empty($productDetail['values'])) {
                $valueIds = $productDetail['values']->getArrayCopy();
                $valuesCondition = ['_id' => ['$in' => $valueIds]];
                $productDetail['values'] = DetailProductValues::getDetailProductValuesByCondition($mongoDBConnection, $valuesCondition);
            } else {
                $productDetail['values'] = [];
            }
        }

        echo json_encode($productDetails);
    } catch (Exception $e) {
        echo json_encode([
            'error' => true,
            'message' => $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'error' => true,
        'message' => 'Category ID is required'
    ]);
}