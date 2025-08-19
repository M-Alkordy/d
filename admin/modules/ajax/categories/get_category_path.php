<?php

require_once realpath(__DIR__ . '/../../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
header('Content-Type: application/json; charset=utf-8');
$mongoDBConnection = new MongoDBConnection();

try {
    if (!isset($_POST['category_id'])) {
        throw new Exception('Category ID is required');
    }

    $categoryId = $_POST['category_id'];
    
    if (!preg_match('/^[0-9a-fA-F]{24}$/', $categoryId)) {
        throw new Exception('Invalid category ID format');
    }

    function getCategoryPath($mongoDBConnection, $categoryId) {
        $path = [];
        $currentId = $categoryId;

        while ($currentId) {
            try {
                $category = Category::getCategoryByCondition($mongoDBConnection, [
                    '_id' => new MongoDB\BSON\ObjectId($currentId)
                ]);

                if (empty($category)) {
                    break;
                }
                $categoryData = [
                    '_id' => ['$oid' => (string)$category[0]['_id']],
                    'name' => $category[0]['name'],
                ];

                array_unshift($path, $categoryData);
                
                $currentId = isset($category[0]['parent']) ? (string)$category[0]['parent'] : null;
            } catch (Exception $e) {
                error_log("Error processing category: " . $e->getMessage());
                break;
            }
        }
        return $path;
    }

    $path = getCategoryPath($mongoDBConnection, $categoryId);
    
    echo json_encode([
        'success' => true,
        'path' => $path
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 