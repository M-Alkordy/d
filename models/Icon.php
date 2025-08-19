<?php
require __DIR__ . '/../vendor/autoload.php';

class Icon
{
    private static $table_name = 'icons';

    public static function insertIcon($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->insertOne($data);
    }
    public static function getIconByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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

    private static function findProductsWithIcon($connection, $iconId)
    {
        $productsCollection = $connection->selectCollection('products');
        return $productsCollection->find([
            'icons' => new MongoDB\BSON\ObjectId($iconId)
        ])->toArray();
    }

    private static function updateProductIcons($connection, $products, $iconId)
    {
        $productsCollection = $connection->selectCollection('products');
        foreach ($products as $product) {
            $product = self::convertToArray($product);

            if (isset($product['icons'])) {
                $icons = self::convertToArray($product['icons']);
                $icons = array_filter($icons, function ($icon) use ($iconId) {
                    return (string) $icon !== (string) $iconId;
                });

                $productsCollection->updateOne(
                    ['_id' => $product['_id']],
                    ['$set' => ['icons' => array_values($icons)]]
                );
            }
        }
    }

    public static function deleteIcon($connection, $condition)
    {
        $collection = $connection->selectCollection(self::$table_name);

        // Get the icon before deleting it
        $iconToDelete = $collection->findOne($condition);
        if (!$iconToDelete) {
            return false;
        }

        $iconId = (string) $iconToDelete['_id'];

        // Find and update products using this icon
        $products = self::findProductsWithIcon($connection, $iconId);
        self::updateProductIcons($connection, $products, $iconId);

        // Delete the icon's image if it exists
        if (isset($iconToDelete['image']) && !empty($iconToDelete['image'])) {
            $imagePath = $_SERVER['DOCUMENT_ROOT'] . '/images/' . $iconToDelete['image'];
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }

        // Finally delete the icon
        return $collection->deleteOne($condition);
    }

    public static function updateData($connection, $condition, $data, $iconId)
    {
        $collection = $connection->selectCollection(self::$table_name);

        $updateResult = $collection->updateOne(
            $condition,
            ['$set' => $data]
        );
        return $updateResult;
    }


}
