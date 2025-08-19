<?php
require __DIR__ . '/../vendor/autoload.php';

class Package
{
    private static $table_name = 'packages';

    public static function insertPackage($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $result = $collection->insertOne($data);
        return $result->getInsertedId();
    }

    public static function getPackageByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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

    public static function deletePackage($connection, $condition, $packageId)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $condition = ['_id' => new MongoDB\BSON\ObjectId($packageId)];

        // Get the package before deleting it
        $package = Package::getPackageByCondition($connection, $condition);
        if (!$package || empty($package)) {
            return false;
        }

        // Remove package references from pages
        $pagesCollection = $connection->selectCollection('pages');
        $pagesCollection->updateMany(
            ['rows.type' => 'package'],
            ['$pull' => ['rows.$.package' => ['package' => ['$in' => [new MongoDB\BSON\ObjectId($packageId), $packageId]]]]]
        );

        // Delete the package
        $collection->deleteOne($condition);
    }


    public static function updateData($connection, $condition, $data, $operation = '$set')
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->updateOne($condition, [$operation => $data]);
    }

}
