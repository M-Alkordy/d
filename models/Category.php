<?php
use MongoDB\BSON\ObjectId;
require_once 'Page.php';
require_once 'AttributeClass.php';
require_once 'Product.php';
require_once 'DetailProduct.php';
require_once 'CategoryLog.php';

class Category
{
    protected static $table_name = 'categories';

    public static function insertCategory($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $result = $collection->insertOne($data);

        // Log the create action
        CategoryLog::logAction($connection, [
            'action' => 'create',
            'category_id' => $result->getInsertedId(),
            'admin_id' => isset($_SESSION['admin_id']) ? new MongoDB\BSON\ObjectId($_SESSION['admin_id']) : null,
            'admin_name' => isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : null,
            'details' => [
                'category_data' => $data
            ]
        ]);

        return $result;
    }

    public static function getNextSortOrder($connection)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $maxSortOrder = $collection->findOne(
            [],
            [
                'sort' => ['sort_order' => -1],
                'projection' => ['sort_order' => 1]
            ]
        );
        if ($maxSortOrder && isset($maxSortOrder['sort_order'])) {
            return $maxSortOrder['sort_order'] + 1;
        }
        return 1;
    }
    public static function getCategoryByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $options = [];
        if ($start !== null && $length !== null) {
            $options['skip'] = (int) $start;
            $options['limit'] = (int) $length;
        }
        if ($columnName !== null && $columnSortOrder !== null) {
            $sortOrder = ($columnSortOrder === 'desc') ? -1 : 1;
            $options['sort'] = [$columnName => $sortOrder];
        }
        $cursor = $collection->find($condition, $options);
        return $cursor->toArray();
    }

    public static function getParentIds($connection, $categoryId)
    {
        $parentIds = [];
        $currentCategory = self::getCategoryByCondition($connection, ['_id' => new MongoDB\BSON\ObjectID($categoryId)])[0];
        while ($currentCategory && isset($currentCategory['parent'])) {
            $parentId = (string) $currentCategory['parent'];
            $parentIds[] = new MongoDB\BSON\ObjectID($parentId); // Add parent ID to the list
            $currentCategory = self::getCategoryByCondition($connection, ['_id' => new MongoDB\BSON\ObjectID($parentId)]);
            $currentCategory = $currentCategory[0];
        }
        return array_reverse($parentIds);
    }

    private static function getAllChildrenIds($connection, $categoryId)
    {
        $childrenIds = [];
        $collection = $connection->selectCollection(self::$table_name);
        $category = $collection->findOne(['_id' => new MongoDB\BSON\ObjectId($categoryId)]);

        if ($category && !empty($category['children'])) {
            foreach ($category['children'] as $childId) {
                $childrenIds[] = $childId;
                $childrenIds = array_merge($childrenIds, self::getAllChildrenIds($connection, $childId));
            }
        }

        return $childrenIds;
    }


    public static function deleteCategory($connection, $id)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $category = $collection->findOne(['_id' => new MongoDB\BSON\ObjectId($id)]);

        if (!$category) {
            return false;
        }

        // Get all children IDs including nested ones
        $allCategoryIds = array_merge([$id], self::getAllChildrenIds($connection, $id));

        // Convert string IDs to ObjectId for MongoDB query
        $objectIds = array_map(function ($categoryId) {
            return new MongoDB\BSON\ObjectId($categoryId);
        }, $allCategoryIds);

        // Delete all attributes for the category and its children in one query
        AttributeClass::deleteAttribute($connection, [
            'category' => ['$in' => $objectIds]
        ]);

        // Delete all products associated with the category and its children
        Product::deleteProduct($connection, [
            '$or' => [
                ['category' => ['$in' => $objectIds]],
                ['parentsCategory' => ['$in' => $objectIds]]
            ]
        ]);

        // Delete all detail products associated with the products in these categories
        DetailProduct::deleteDetailProduct($connection, [
            'category' => ['$in' => $objectIds]
        ]);

        // Delete all pages associated with the category and its children
        Page::deletePage($connection, [
            'type' => 'category',
            'typeId' => ['$in' => array_map('strval', $allCategoryIds)]
        ]);

        // Update parent's children array if parent exists
        if (!empty($category['parent'])) {
            $collection->updateOne(
                ['_id' => $category['parent']],
                ['$pull' => ['children' => $id]]
            );
        }

        // Delete all categories in one query
        $collection->deleteMany([
            '_id' => ['$in' => $objectIds]
        ]);
        $categoryData = $category;

        CategoryLog::logAction($connection, [
            'action' => 'delete',
            'category_id' => new MongoDB\BSON\ObjectId($id),
            'admin_id' => isset($_SESSION['admin_id']) ? new MongoDB\BSON\ObjectId($_SESSION['admin_id']) : null,
            'admin_name' => isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : null,
            'details' => [
                'deleted_category' => $categoryData
            ]
        ]);

        return true;
    }

    public static function updateData($connection, $condition, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);

        // Get old data for logging
        $oldData = null;
        if (isset($condition['_id'])) {
            $oldData = $collection->findOne($condition);
        }

        if (isset($data['$set']) || isset($data['$push']) || isset($data['$pull'])) {
            $updateResult = $collection->updateOne($condition, $data);
        } else {
            $updateResult = $collection->updateOne($condition, ['$set' => $data]);
        }

        // Log the update action
        if ($oldData) {
            CategoryLog::logAction($connection, [
                'action' => 'update',
                'category_id' => $oldData['_id'],
                'admin_id' => isset($_SESSION['admin_id']) ? new MongoDB\BSON\ObjectId($_SESSION['admin_id']) : null,
                'admin_name' => isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : null,
                'details' => [
                    'old_data' => $oldData,
                    'updated_fields' => $data instanceof MongoDB\Model\BSONDocument ? iterator_to_array($data) : $data
                ]
            ]);
        }

        return $updateResult;
    }

}
