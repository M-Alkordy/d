<?php
require __DIR__ . '/../vendor/autoload.php';
class VersionMobile
{
    private static $table_name = 'versions_mobile';

    public static function insertVersionMobile($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->insertOne($data);
    }

    public static function getVersionMobileByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null, $countOnly = false)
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

    public static function deleteVersionMobile($connection, $condition, $VersionMobileId)
    {
        try {
            $collection = $connection->selectCollection(self::$table_name);
            $collection->deleteOne($condition);
        } catch (Exception $e) {
            error_log('Error deleting VersionMobile: ' . $e->getMessage());
            throw $e;
        }
    }

    public static function updateData($connection, $condition, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);

        if (isset($condition['_id']) && !$condition['_id'] instanceof MongoDB\BSON\ObjectId) {
            $condition['_id'] = new MongoDB\BSON\ObjectId($condition['_id']);
        }

        $updateResult = $collection->updateOne(
            $condition,
            ['$set' => $data]
        );

        return $updateResult;
    }


}
