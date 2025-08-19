<?php
require __DIR__ . '/../vendor/autoload.php';

class Coupon
{
    private static $table_name = 'coupons';

    public static function checkCouponExists($connection, $code)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $coupon = $collection->findOne(['code' => $code]);

        return $coupon != null;
    }

    public static function insertCoupon($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->insertOne($data);
    }

    public static function getCouponByCode($connection, $code_coupon)
    {
        $collection = $connection->selectCollection(self::$table_name);
        return $collection->findOne(['code_coupon' => $code_coupon]);
    }

    public static function getCouponArrayByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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
    public static function deleteCoupon($connection, $condition)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->deleteOne($condition);
    }
    public static function updateData($connection, $condition, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $updateResult = $collection->updateOne($condition, ['$set' => $data]);
        error_log(print_r($updateResult, true)); // Debug: Log the update result
        return $updateResult;
    }


}
