<?php
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../../models/Product.php');

$mongoDBConnection = new MongoDBConnection();
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $product = Product::getProductByCondition($mongoDBConnection, $condition);

    if ($product) {
        echo json_encode($product[0]['discount']);
    } else {
        echo json_encode([]);
    }
}
?>
