<?php
require __DIR__ . '/../vendor/autoload.php';

class Setting
{
    private static $table_name = 'settings';

    public static function insertSetting($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->insertOne($data);
    }


    public static function getsettingByCondition($connection, $condition)
    {
        $collection = $connection->selectCollection(self::$table_name);

        $adminDocument = $collection->findOne($condition);

        if (!empty($adminDocument)) {
            return $adminDocument;
        } else {
            return null;
        }
    }


    public static function getsettingArrayByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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
    public static function deletesetting($connection, $condition)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->deleteOne($condition);
    }
    public static function updateData($connection, $condition, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $updateResult = $collection->updateOne($condition, ['$set' => $data]);
        return $updateResult;
    }


}
