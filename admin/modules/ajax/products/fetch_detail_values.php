<?php

require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../../models/DetailProduct.php');
$mongoDBConnection = new MongoDBConnection();

$detailId = $_POST['detail_id'];

// Fetch the detail values based on the detail ID
$detail = DetailProduct::getDetailProductByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($detailId)]);

$result = [];
if ($detail) {
    foreach ($detail[0]['values'] as $value) {
        $result[] = [
            '_id' => $value['_id'],
            'name' => $value['name']
        ];
    }
}

// Return the values as JSON
echo json_encode($result);
?>
