<?php
require_once realpath(__DIR__ . '/../../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');

$mongoDBConnection = new MongoDBConnection();

if (isset($_POST['id']) && isset($_POST['status'])) {
    $id = $_POST['id'];
    $status = (int) $_POST['status'];
    function updateCategoryAndChildren($connection, $categoryId, $status)
    {
        Category::updateData($connection, ['_id' => new MongoDB\BSON\ObjectId($categoryId)], ['status' => $status]);
        $category = Category::getCategoryByCondition($connection, ['_id' => new MongoDB\BSON\ObjectId($categoryId)]);
        if (empty($category)) {
            return false;
        }
        $children = $category[0]['children'] ?? [];
        foreach ($children as $childId) {
            updateCategoryAndChildren($connection, $childId, $status);
        }
        return true;
    }

    $success = updateCategoryAndChildren($mongoDBConnection, $id, $status);

    echo json_encode(['success' => $success]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update category status']);
}