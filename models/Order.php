<?php
require __DIR__ . '/../vendor/autoload.php';
require_once 'User.php';
require_once 'Notification.php';
require_once 'OrderLog.php';

class Order
{
    private static $table_name = 'orders';

    public static function getOrderByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null, $countOnly = false)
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
        return $cursor->toArray(); // Ensure the cursor is converted to an array
    }
    
    public static function addField($connection, $condition, $field, $value)
    {
        $collection = $connection->selectCollection(self::$table_name);

        $updateResult = $collection->updateMany(
            $condition,
            ['$set' => [$field => $value]]
        );

        return $updateResult;
    }

    public static function getOrderUserIds($connection)
    {
        $collection = $connection->selectCollection(self::$table_name);

        $orders = $collection->find([], ['projection' => ['user' => 1]]);
        $userIds = [];

        foreach ($orders as $order) {
            $userIds[] = $order['user'];
        }

        return array_unique($userIds);
    }

    public static function updateOrderStatus($connection, $orderId, $newStatus)
    {
        try {

            $collection = $connection->selectCollection(self::$table_name);

            $filter = ['_id' => new MongoDB\BSON\ObjectId($orderId)];
            $update = ['$set' => ['orderStatus' => $newStatus]];

            $result = $collection->updateOne($filter, $update);
            $order = $collection->findOne($filter);
            $user = User::getUserByCondition($connection, ['_id' => $order->user]);
            if ($user && isset($user[0]['firebaseToken'])) {
                $to = $user[0]['firebaseToken'];

                // Set title and body based on user language
                if (isset($user[0]['language']) && $user[0]['language'] == 'AR') {
                    $title = "حالة الطلب";
                    $body = "تم تغيير حالة الطلب الى " . self::translateStatus($newStatus, 'AR');
                } else {
                    $title = "Order Status";
                    $body = "Order status updated to " . self::translateStatus($newStatus, 'EN');
                }

                // Send notification
                Notification::sendNotification($to, $title, $body, $title, $body, $user[0]['language'] ?? 'EN');
            }

            // Check if the update was successful
            if ($result->getModifiedCount() > 0) {
                return true;
            } else {
                return false; // No records were updated
            }
        } catch (Exception $e) {
            // Log error or handle it as needed
            error_log("Failed to update order status: " . $e->getMessage());
            return false;
        }
    }
    private static function translateStatus($status, $language)
    {
        $translations = [
            'pending' => ['EN' => 'pending', 'AR' => 'قيد الانتظار'],
            'confirmed' => ['EN' => 'confirmed', 'AR' => 'تم التأكيد'],
            'shipped' => ['EN' => 'shipped', 'AR' => 'تم الشحن'],
            'cancelled' => ['EN' => 'cancelled', 'AR' => 'تم الإلغاء'],
            'delivered' => ['EN' => 'delivered', 'AR' => 'تم التوصيل'],
        ];

        return $translations[$status][$language] ?? $status;
    }
    public static function deleteOrder($connection, $condition, $orderId)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->deleteOne($condition);
    }



    public static function getOrderChart($connection)
    {
        $collection = $connection->selectCollection(self::$table_name);

        $pipeline = [
            [
                '$group' => [
                    '_id' => [
                        'month' => ['$month' => '$timestamps.orderedAt'],
                        'year' => ['$year' => '$timestamps.orderedAt'],
                        'status' => '$orderStatus'
                    ],
                    'count' => ['$sum' => 1]
                ]
            ],
            [
                '$sort' => ['_id.year' => 1, '_id.month' => 1]
            ]
        ];

        $monthlyData = $collection->aggregate($pipeline);

        // Formatting the data for the chart
        $chartData = [];
        foreach ($monthlyData as $data) {
            $yearMonth = $data['_id']['year'] . '-' . str_pad($data['_id']['month'], 2, '0', STR_PAD_LEFT);
            $status = $data['_id']['status'];
            $chartData[$yearMonth][$status] = $data['count'];
        }

        // Fill missing data with zeros
        foreach (range(1, 12) as $month) {
            $yearMonth = date('Y') . '-' . str_pad($month, 2, '0', STR_PAD_LEFT);
            foreach (['pending', 'confirmed', 'shipped', 'cancelled', 'delivered'] as $status) {
                if (!isset($chartData[$yearMonth][$status])) {
                    $chartData[$yearMonth][$status] = 0;
                }
            }
        }

        // Return the formatted data
        return $chartData;
    }

    public static function updateOrder($connection, $orderId, $updateData, $admin_id = null)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $filter = ['_id' => new MongoDB\BSON\ObjectId($orderId)];
        $order = $collection->findOne($filter);
        $orderNumber = $order['orderNumber'] ?? null;
        $update = [];
        foreach ($updateData as $operation => $data) {
            if (in_array($operation, ['$set', '$push', '$unset', '$inc'])) {
                $update[$operation] = $data;
            }
        }
        $result = $collection->updateOne($filter, $update);
        if ($result->getModifiedCount() > 0) {
            $logData = [
                'orderId' => new MongoDB\BSON\ObjectId($orderId),
                'action' => 'status_update',
                'oldStatus' => $updateData['$set']['orderStatus'] ?? null,
                'newStatus' => $updateData['$set']['orderStatus'] ?? null,
                'orderNumber' => $orderNumber,  // Include the orderNumber from the fetched order
                'updatedBy' => $admin_id ?? null,
                'timestamp' => new MongoDB\BSON\UTCDateTime((new DateTime())->getTimestamp() * 1000)
            ];
            OrderLog::insertOrderLog($connection, $logData);
        }
        return $result->getModifiedCount() > 0;
    }




}