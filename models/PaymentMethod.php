<?php
require __DIR__ . '/../vendor/autoload.php';
require_once realpath(__DIR__ . '/Product.php');

class PaymentMethod
{
    private static $table_name = 'payment_methods';

    public static function insertPaymentMethod($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->insertOne($data);
    }
    public static function getBPaymentMethodByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null, $countOnly = false)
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

