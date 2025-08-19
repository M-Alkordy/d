<?php

require_once realpath(__DIR__ . '/../../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
$mongoDBConnection = new MongoDBConnection();


if (isset($_GET['parent_id']) && !empty($_GET['parent_id'])) {
    $categoriesDocument = Category::getRootCategories($mongoDBConnection, []);
    $parent_id = $_GET['parent_id'];
    $children = getChildrenOfParent($categoriesDocument, $parent_id);
    $dataForDatatable = array();
    if (!empty($children)) {
        foreach ($children as $child) {
            $result = $child;
            $dataForDatatable[] = $result;
        }
    }
    header('Content-Type: application/json');
    echo json_encode($dataForDatatable);
} else {
    $categoriesDocument = Category::getRootCategories($mongoDBConnection, []);
    foreach ($categoriesDocument as $category) {
        $result = $category;
        $dataForDatatable[] = $result;
    }
    header('Content-Type: application/json');
    echo json_encode($dataForDatatable);
}
function getChildrenOfParent($categories, $parentId)
{
    foreach ($categories as $category) {
        if ($category['_id'] == $parentId) {
            return $category['children'];
        }
        if (!empty($category['children'])) {
            $children = getChildrenOfParent($category['children'], $parentId);
            if ($children !== null) {
                return $children;
            }
        }
    }
    return null;
}
?>