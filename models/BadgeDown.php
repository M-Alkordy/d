<?php
require __DIR__ . '/../vendor/autoload.php';

class BadgeDown
{
    private static $table_name = 'badge_downs';


    public static function insertBadgeDown($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->insertOne($data);
    }

    public static function getBadgeUpDownCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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

    private static function convertToArray($data)
    {
        if ($data instanceof MongoDB\Model\BSONArray || $data instanceof MongoDB\Model\BSONDocument) {
            return iterator_to_array($data);
        }
        return $data;
    }

    private static function findProductsWithBadgeDown($connection, $badgeDownId)
    {
        $productsCollection = $connection->selectCollection('products');
        return $productsCollection->find([
            'badge_down' => new MongoDB\BSON\ObjectId($badgeDownId)
        ])->toArray();
    }

    private static function updateProductBadgeDowns($connection, $products, $badgeDownId)
    {
        $productsCollection = $connection->selectCollection('products');
        foreach ($products as $product) {
            $product = self::convertToArray($product);

            if (isset($product['badge_down']) && (string) $product['badge_down'] === (string) $badgeDownId) {
                $productsCollection->updateOne(
                    ['_id' => $product['_id']],
                    ['$unset' => ['badge_down' => '']]
                );
            }
        }
    }

    public static function deleteBadgeDown($connection, $condition, $badgeDownId)
    {
        $collection = $connection->selectCollection(self::$table_name);

        // Get the badge down before deleting it
        $badgeDownToDelete = $collection->findOne($condition);
        if (!$badgeDownToDelete) {
            return false;
        }

        // Find and update products using this badge down
        $products = self::findProductsWithBadgeDown($connection, $badgeDownId);
        self::updateProductBadgeDowns($connection, $products, $badgeDownId);

        // Delete the badge down's image if it exists
        if (isset($badgeDownToDelete['image']) && !empty($badgeDownToDelete['image'])) {
            $imagePath = $_SERVER['DOCUMENT_ROOT'] . '/images/' . $badgeDownToDelete['image'];
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }

        // Finally delete the badge down
        return $collection->deleteOne($condition);
    }



    public static function updateData($connection, $condition, $data, $badgeDownId)
    {
        $collection = $connection->selectCollection(self::$table_name);

        $updateResult = $collection->updateOne(
            $condition,
            ['$set' => $data]
        );

        return $updateResult;
    }

}
