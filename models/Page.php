<?php
require __DIR__ . '/../vendor/autoload.php';

class Page
{
    private static $table_name = 'pages';

    public static function insertPage($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);

        $result = $collection->insertOne($data);
        return $result;
    }


    public static function getPageArrayByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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
    public static function deletePage($connection, $condition)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->deleteMany($condition);
    }


    public static function deletePages($connection, $condition)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->deleteMany($condition);
    }

    public static function updateData($connection, $condition, $data, $onlyDataAdded = null, $pageId = null, $rowId = null, $type = null)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $updateResult = $collection->updateOne($condition, ['$set' => $data]);
        return $updateResult;
    }

    public static function findRowById(array $rows, string $rowId): ?array
    {
        foreach ($rows as $row) {
            if ((string) $row['_id'] === (string) $rowId) {
                return iterator_to_array($row->getIterator()); // Convert BSONDocument to array
            }
        }
        return null;
    }
}
