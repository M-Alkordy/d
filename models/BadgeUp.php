<?php
require __DIR__ . '/../vendor/autoload.php';

class BadgeUp
{
    private static $table_name = 'badge_ups';

    private static function convertToArray($data)
    {
        if ($data instanceof MongoDB\Model\BSONArray || $data instanceof MongoDB\Model\BSONDocument) {
            return iterator_to_array($data);
        }
        return $data;
    }

    private static function findProductsWithBadgeUp($connection, $badgeUpId)
    {
        $productsCollection = $connection->selectCollection('products');
        return $productsCollection->find([
            'badge_up' => new MongoDB\BSON\ObjectId($badgeUpId)
        ])->toArray();
    }

    private static function updateProductBadgeUps($connection, $products, $badgeUpId)
    {
        $productsCollection = $connection->selectCollection('products');
        foreach ($products as $product) {
            $product = self::convertToArray($product);

            if (isset($product['badge_up']) && (string) $product['badge_up'] === (string) $badgeUpId) {
                $productsCollection->updateOne(
                    ['_id' => $product['_id']],
                    ['$unset' => ['badge_up' => '']]
                );
            }
        }
    }

    public static function insertBadgeUp($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->insertOne($data);
    }

    public static function getBadgeUpByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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

    public static function deleteBadgeUp($connection, $condition, $badgeUpId)
    {
        $collection = $connection->selectCollection(self::$table_name);

        // Get the badge up before deleting it
        $badgeUpToDelete = $collection->findOne($condition);
        if (!$badgeUpToDelete) {
            return false;
        }

        // Find and update products using this badge up
        $products = self::findProductsWithBadgeUp($connection, $badgeUpId);
        self::updateProductBadgeUps($connection, $products, $badgeUpId);

        // Delete the badge up's image if it exists
        if (isset($badgeUpToDelete['image']) && !empty($badgeUpToDelete['image'])) {
            $imagePath = $_SERVER['DOCUMENT_ROOT'] . '/images/' . $badgeUpToDelete['image'];
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }

        // Finally delete the badge up
        return $collection->deleteOne($condition);
    }


    public static function updateData($connection, $condition, $data, $badgeUpId)
    {
        $collection = $connection->selectCollection(self::$table_name);

        $updateResult = $collection->updateOne(
            $condition,
            ['$set' => $data]
        );

        return $updateResult;
    }

}
