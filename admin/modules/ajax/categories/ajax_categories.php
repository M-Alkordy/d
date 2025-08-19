<?php

require_once realpath(__DIR__ . '/../../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');

$mongoDBConnection = new MongoDBConnection();

if (isset($_POST['id']) && !empty($_POST['id'])) {
    try {
        $parent_id = $_POST['id'];
        $parentCategory = Category::getCategoryByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($parent_id)]);

        if (!empty($parentCategory)) {
            $childrenCategoryIds = $parentCategory[0]['children'];
            $childrenCategories = Category::getCategoryByCondition($mongoDBConnection, ['_id' => ['$in' => $childrenCategoryIds]]);

            $dataForDatatable = [];
            foreach ($childrenCategories as $category) {
                $dataForDatatable[] = [
                    'id' => (string) $category['_id'],
                    'name' => $category['name'],
                ];
            }

            header('Content-Type: application/json');
            echo json_encode(['data' => $dataForDatatable]);
        } else {
            throw new Exception("Parent category not found.");
        }
    } catch (Exception $e) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
} else {
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request.']);
}
?>