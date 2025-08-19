<?php
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../../models/AttributeClass.php');
require_once realpath(__DIR__ . '/../../../../models/AttributeValue.php');

$mongoDBConnection = new MongoDBConnection();

header('Content-Type: application/json');

if (isset($_GET['categoryId'])) {
    try {
        $categoryId = new MongoDB\BSON\ObjectId($_GET['categoryId']);
        
        $allCategoryIds = Category::getParentIds($mongoDBConnection, $_GET['categoryId']);
        $allCategoryIds[] = $categoryId; 
        $attributes = AttributeClass::getAttributeArrayByCondition($mongoDBConnection, [
            'category' => ['$in' => $allCategoryIds]
        ]);

        foreach ($attributes as &$attribute) {
            if (isset($attribute['values']) && !empty($attribute['values'])) {
                $valueIds = $attribute['values']->getArrayCopy();
                $valuesCondition = ['_id' => ['$in' => $valueIds]];
                $attribute['values'] = AttributeValue::getAttributeValuesArrayByCondition($mongoDBConnection, $valuesCondition);
            } else {
                $attribute['values'] = [];
            }
        }

        echo json_encode($attributes);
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