<?php

class CategoryLog
{
    private static $table_name = 'category_logs';

    /**
     * Log a category action
     * @param MongoDBConnection $connection MongoDB connection instance
     * @param array $data The log data containing action, admin details, and other information
     * @return bool Success status
     */
    public static function logAction($connection, $data)
    {
        try {
            $collection = $connection->selectCollection(self::$table_name);


            $result = $collection->insertOne($data);

            return $result->getInsertedCount() > 0;
        } catch (Exception $e) {
            error_log("Error logging category action: " . $e->getMessage());
            return false;
        }
    }


    public static function getLogs($connection, $filters = [], $options = [])
    {
        try {
            $collection = $connection->selectCollection(self::$table_name);

            $cursor = $collection->find($filters, $options);

            $logs = [];
            foreach ($cursor as $log) {
                // Convert MongoDB\BSON\UTCDateTime to readable format
                $timestamp = $log['timestamp']->toDateTime();
                $log['timestamp'] = $timestamp->format('Y-m-d H:i:s');

                $logs[] = $log;
            }

            return $logs;
        } catch (Exception $e) {
            error_log("Error getting category logs: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Count total logs with optional filters
     * @param MongoDBConnection $connection MongoDB connection instance
     * @param array $filters Optional filters
     * @return int Total count
     */
    public static function countLogs($connection, $filters = [])
    {
        try {
            $collection = $connection->selectCollection(self::$table_name);

            return $collection->countDocuments($filters);
        } catch (Exception $e) {
            error_log("Error counting category logs: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get activity summary for an admin
     * @param MongoDBConnection $connection MongoDB connection instance
     * @param string $adminId Admin ID
     * @return array Activity summary
     */
    public static function getActivitySummary($connection, $adminId)
    {
        try {
            $collection = $connection->selectCollection(self::$table_name);

            // Get counts for each action type
            $createCount = $collection->countDocuments([
                'admin_id' => $adminId,
                'action' => 'create'
            ]);

            $updateCount = $collection->countDocuments([
                'admin_id' => $adminId,
                'action' => 'update'
            ]);

            $deleteCount = $collection->countDocuments([
                'admin_id' => $adminId,
                'action' => 'delete'
            ]);

            return [
                'create' => $createCount,
                'update' => $updateCount,
                'delete' => $deleteCount,
                'total' => $createCount + $updateCount + $deleteCount
            ];
        } catch (Exception $e) {
            error_log("Error getting activity summary: " . $e->getMessage());
            return [
                'create' => 0,
                'update' => 0,
                'delete' => 0,
                'total' => 0
            ];
        }
    }
}