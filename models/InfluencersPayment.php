<?php
require __DIR__ . '/../vendor/autoload.php';

class InfluencersPayment
{
    private static $table_name = 'influencersPayments';

    public static function insertInfluencersPayment($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->insertOne($data);
    }

    public static function getInfluencersPaymentArrayByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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
        return $cursor->toArray(); // Ensure the cursor is converted to an array
    }

    public static function updateInfluencersPayment($connection, $InfluencersPaymentId, $updateData)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $filter = ['_id' => new MongoDB\BSON\ObjectId($InfluencersPaymentId)];
        $update = ['$set' => $updateData];

        $result = $collection->updateOne($filter, $update);
        return $result->getModifiedCount() > 0; 
    }
}