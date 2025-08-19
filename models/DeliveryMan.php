<?php
require __DIR__ . '/../vendor/autoload.php';
require_once realpath(__DIR__ . '/DeliveryMan.php');

class DeliveryMan
{
    private static $table_name = 'delivery_men';

    public static function insertDeliveryMan($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->insertOne($data);
    }

    public static function getDeliveryManByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null, $countOnly = false)
    {
        $collection = $connection->selectCollection(self::$table_name);
        if ($countOnly) {
            return $collection->countDocuments($condition); // Return only the count
        }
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

    public static function deleteDeliveryMan($connection, $condition, $BrandId)
    {
        try {
            $collection = $connection->selectCollection(self::$table_name);
            $collection->deleteOne($condition);
        } catch (Exception $e) {
            error_log('Error deleting brand: ' . $e->getMessage());
            throw $e; 
        }
    }
   
    public static function updateData($connection, $condition, $data, $brandId)
    {
        $collection = $connection->selectCollection(self::$table_name);

        $updateResult = $collection->updateOne(
            $condition,
            ['$set' => $data]
        );
        return $updateResult;
    }

}
