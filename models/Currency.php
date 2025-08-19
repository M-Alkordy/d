<?php
use MongoDB\BSON\ObjectId;

class Currency
{
    protected static $table_name = 'currencies';

    public static function insertCurrency($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        
        $currentTime = new MongoDB\BSON\UTCDateTime(time() * 1000);
        $data['createdAt'] = $currentTime;
        $data['updatedAt'] = $currentTime;
        $data['created_at'] = date('d/m/Y، H:i:s');
        
        $result = $collection->insertOne($data);
        return $result;
    }

    public static function getCurrencyByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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

    public static function getCurrencyById($connection, $id)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $result = $collection->findOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
        return $result;
    }

    public static function getLatestCurrencyRates($connection)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $result = $collection->findOne(
            [], 
            ['sort' => ['last_updated' => -1]]
        );
        return $result;
    }

    public static function updateCurrency($connection, $condition, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        
        $data['updatedAt'] = new MongoDB\BSON\UTCDateTime(time() * 1000);
        $data['last_updated'] = new MongoDB\BSON\UTCDateTime(time() * 1000);
        
        if (isset($data['$set']) || isset($data['$push']) || isset($data['$pull'])) {
            $updateResult = $collection->updateOne($condition, $data);
        } else {
            $updateResult = $collection->updateOne($condition, ['$set' => $data]);
        }
        
        return $updateResult;
    }

    public static function deleteCurrency($connection, $id)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $result = $collection->deleteOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
        return $result;
    }

    public static function getCurrencyCount($connection, $condition = [])
    {
        $collection = $connection->selectCollection(self::$table_name);
        return $collection->countDocuments($condition);
    }

    public static function getCurrencyByCode($connection, $code)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $result = $collection->findOne(['rates.' . $code => ['$exists' => true]]);
        return $result;
    }

    public static function updateCurrencyRates($connection, $rates, $source = null, $method = null)
    {
        $collection = $connection->selectCollection(self::$table_name);
        
        $currentTime = new MongoDB\BSON\UTCDateTime(time() * 1000);
        $timestamp = time();
        
        $data = [
            'rates' => $rates,
            'last_updated' => $currentTime,
            'updatedAt' => $currentTime,
            'timestamp' => $timestamp,
            'created_at' => date('d/m/Y، H:i:s')
        ];
        
        if ($source) {
            $data['source'] = $source;
        }
        
        if ($method) {
            $data['method'] = $method;
        }
        
        $existingRecord = $collection->findOne([], ['sort' => ['last_updated' => -1]]);
        
        if ($existingRecord) {
            $result = $collection->updateOne(
                ['_id' => $existingRecord['_id']], 
                ['$set' => $data]
            );
        } else {
            $data['createdAt'] = $currentTime;
            $data['__v'] = 0;
            $result = $collection->insertOne($data);
        }
        
        return $result;
    }
}
?> 