<?php

class ProductLog
{
    private static $table_name = 'product_logs';

    public static function logAction($connection, $data)
    {
        try {
            $collection = $connection->selectCollection(self::$table_name);
            $data['timestamp'] = new MongoDB\BSON\UTCDateTime();
            $result = $collection->insertOne($data);
            return $result->getInsertedId();
        } catch (Exception $e) {
            error_log("Error logging product action: " . $e->getMessage());
            // Don't throw the exception to prevent disrupting the main operation
            return false;
        }
    }

    public static function getLogsByCondition($connection, $condition = [], $limit = null, $skip = null, $sort = ['timestamp' => -1])
    {
        try {
            $collection = $connection->selectCollection(self::$table_name);
            $options = ['sort' => $sort];
            
            if ($limit) {
                $options['limit'] = $limit;
            }
            
            if ($skip) {
                $options['skip'] = $skip;
            }

            $cursor = $collection->find($condition, $options);
            return $cursor->toArray();
        } catch (Exception $e) {
            error_log("Error retrieving product logs: " . $e->getMessage());
            return [];
        }
    }

    public static function getLogsByAdmin($connection, $adminId, $options = [])
    {
        try {
            $condition = ['admin_id' => new MongoDB\BSON\ObjectId($adminId)];
            
            // Add date range filter if provided
            if (isset($options['start_date']) && isset($options['end_date'])) {
                $condition['timestamp'] = [
                    '$gte' => new MongoDB\BSON\UTCDateTime(strtotime($options['start_date']) * 1000),
                    '$lte' => new MongoDB\BSON\UTCDateTime(strtotime($options['end_date']) * 1000)
                ];
            }

            // Add action type filter if provided
            if (isset($options['action']) && !empty($options['action'])) {
                $condition['action'] = $options['action'];
            }

            $limit = isset($options['limit']) ? $options['limit'] : null;
            $skip = isset($options['skip']) ? $options['skip'] : null;
            $sort = isset($options['sort']) ? $options['sort'] : ['timestamp' => -1];

            return self::getLogsByCondition($connection, $condition, $limit, $skip, $sort);
        } catch (Exception $e) {
            error_log("Error retrieving admin logs: " . $e->getMessage());
            return [];
        }
    }

    public static function countLogsByAdmin($connection, $adminId, $options = [])
    {
        try {
            $collection = $connection->selectCollection(self::$table_name);
            $condition = ['admin_id' => new MongoDB\BSON\ObjectId($adminId)];
            
            // Add date range filter if provided
            if (isset($options['start_date']) && isset($options['end_date'])) {
                $condition['timestamp'] = [
                    '$gte' => new MongoDB\BSON\UTCDateTime(strtotime($options['start_date']) * 1000),
                    '$lte' => new MongoDB\BSON\UTCDateTime(strtotime($options['end_date']) * 1000)
                ];
            }

            // Add action type filter if provided
            if (isset($options['action']) && !empty($options['action'])) {
                $condition['action'] = $options['action'];
            }

            return $collection->countDocuments($condition);
        } catch (Exception $e) {
            error_log("Error counting admin logs: " . $e->getMessage());
            return 0;
        }
    }

    public static function getAdminActivitySummary($connection, $adminId, $days = 30)
    {
        try {
            $collection = $connection->selectCollection(self::$table_name);
            
            $startDate = new MongoDB\BSON\UTCDateTime(strtotime("-$days days") * 1000);
            
            $pipeline = [
                [
                    '$match' => [
                        'admin_id' => new MongoDB\BSON\ObjectId($adminId),
                        'timestamp' => ['$gte' => $startDate]
                    ]
                ],
                [
                    '$group' => [
                        '_id' => '$action',
                        'count' => ['$sum' => 1],
                        'last_action' => ['$max' => '$timestamp']
                    ]
                ]
            ];

            $result = $collection->aggregate($pipeline);
            return iterator_to_array($result);
        } catch (Exception $e) {
            error_log("Error getting admin activity summary: " . $e->getMessage());
            return [];
        }
    }
} 