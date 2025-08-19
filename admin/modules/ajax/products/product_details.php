<?php

require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../../models/DetailProduct.php');
$mongoDBConnection = new MongoDBConnection();

$categoryId = $_POST['category_id'];

// Fetch product details based on the category ID
$productDetails = DetailProduct::getDetailProductByCondition($mongoDBConnection, ['category' => new MongoDB\BSON\ObjectId($categoryId)]);

$result = [];
foreach ($productDetails as $detail) {
    $result[] = [
        '_id' => $detail['_id'],
        'name' => $detail['name']
    ];
}

// Return the product details as JSON
echo json_encode($result);
?>