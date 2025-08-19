<?php
require __DIR__ . '/../vendor/autoload.php';

class SliderProduct
{
    private static $table_name = 'slider_products';

    public static function insertSliderProduct($connection, $data)
    {
        try {
            // Initialize products as an empty array if not set
            if (!isset($data['products'])) {
                $data['products'] = [];
            }

            $result = $connection->selectCollection(self::$table_name)
                ->insertOne($data);

            return $result->getInsertedId();
        } catch (Exception $e) {
            error_log("Error inserting slider product: " . $e->getMessage());
            return false;
        }
    }

    public static function getSliderProductArrayByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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

    public static function deleteSliderProduct($connection, $condition, $SliderProductId = null)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->deleteOne($condition);
    }

    public static function updateData($connection, $condition, $data, $operation = '$set')
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->updateOne($condition, [$operation => $data]);
    }

    public static function updateProductOrder($connection, $sliderId, $products) {
        try {
            $result = $connection->selectCollection(self::$table_name)
                ->updateOne(
                    ['_id' => new MongoDB\BSON\ObjectId($sliderId)],
                    ['$set' => ['products' => $products]]
                );
            return $result->getModifiedCount() > 0;
        } catch (Exception $e) {
            error_log("Error updating product order: " . $e->getMessage());
            return false;
        }
    }

    public static function getSliderProductByCondition($connection, $condition) {
        try {
            $cursor = $connection->selectCollection(self::$table_name)
                ->find($condition);
            return $cursor->toArray();
        } catch (Exception $e) {
            error_log("Error getting slider products: " . $e->getMessage());
            return [];
        }
    }
}
