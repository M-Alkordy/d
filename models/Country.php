<?php
require __DIR__ . '/../vendor/autoload.php';
require_once realpath(__DIR__ . '/Product.php');

class Country
{
    private static $table_name = 'countries';

    public static function insertCountry($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);

        $result = $collection->insertOne($data);
        return $result->getInsertedId();
    }

    public static function getCountryByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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

    public static function getCountryArrayByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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

    public static function deleteCountry($connection, $condition, $countryId)
    {
        $collection = $connection->selectCollection(self::$table_name);
            $collection->deleteOne($condition);
    }

    public static function updateData($connection, $condition, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);

        $updateResult = $collection->updateOne(
            $condition,
            ['$set' => $data]
        );
        return $updateResult;
    }

    /**
     * Set a country as default and ensure only one country is default at a time
     */
    public static function setDefaultCountry($connection, $countryId)
    {
        $collection = $connection->selectCollection(self::$table_name);
        
        // First, set all countries to non-default
        $collection->updateMany(
            ['default' => 1],
            ['$set' => ['default' => 0]]
        );
        
        // Then set the selected country as default
        $updateResult = $collection->updateOne(
            ['_id' => new MongoDB\BSON\ObjectId($countryId)],
            ['$set' => ['default' => 1]]
        );
        
        return $updateResult;
    }

    /**
     * Get the current default country
     */
    public static function getDefaultCountry($connection)
    {
        $collection = $connection->selectCollection(self::$table_name);
        return $collection->findOne(['default' => 1]);
    }

    /**
     * Update free delivery days for a country
     * @param $connection - MongoDB connection
     * @param $countryId - Country ID
     * @param $days - Array of days (0=Sunday, 1=Monday, etc.)
     */
    public static function updateFreeDeliveryDays($connection, $countryId, $days)
    {
        $collection = $connection->selectCollection(self::$table_name);
        
        $updateResult = $collection->updateOne(
            ['_id' => new MongoDB\BSON\ObjectId($countryId)],
            ['$set' => ['free_delivery_days' => $days]]
        );
        
        return $updateResult;
    }

    /**
     * Add free delivery period for a country
     * @param $connection - MongoDB connection
     * @param $countryId - Country ID
     * @param $startDate - Start date (Y-m-d format)
     * @param $endDate - End date (Y-m-d format)
     * @param $description - Description of the period
     */
    public static function addFreeDeliveryPeriod($connection, $countryId, $startDate, $endDate, $description = '')
    {
        $collection = $connection->selectCollection(self::$table_name);
        
        $newPeriod = [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'description' => $description,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $updateResult = $collection->updateOne(
            ['_id' => new MongoDB\BSON\ObjectId($countryId)],
            ['$push' => ['free_delivery_periods' => $newPeriod]]
        );
        
        return $updateResult;
    }

    /**
     * Remove free delivery period for a country
     * @param $connection - MongoDB connection
     * @param $countryId - Country ID
     * @param $periodIndex - Index of the period to remove
     */
    public static function removeFreeDeliveryPeriod($connection, $countryId, $periodIndex)
    {
        $collection = $connection->selectCollection(self::$table_name);
        
        // First get the country to get current periods
        $country = $collection->findOne(['_id' => new MongoDB\BSON\ObjectId($countryId)]);
        
        if ($country && isset($country['free_delivery_periods'])) {
            // Convert BSONArray to regular PHP array properly
            $periods = [];
            if ($country['free_delivery_periods'] instanceof MongoDB\Model\BSONArray) {
                foreach ($country['free_delivery_periods'] as $period) {
                    $periods[] = $period;
                }
            } else {
                $periods = $country['free_delivery_periods'];
            }
            
            // Remove the period at the specified index
            if (isset($periods[$periodIndex])) {
                unset($periods[$periodIndex]);
                $periods = array_values($periods); // Re-index the array
                
                $updateResult = $collection->updateOne(
                    ['_id' => new MongoDB\BSON\ObjectId($countryId)],
                    ['$set' => ['free_delivery_periods' => $periods]]
                );
                
                return $updateResult;
            }
        }
        
        return false;
    }

    /**
     * Check if free delivery is available for a specific date and day
     * @param $connection - MongoDB connection
     * @param $countryId - Country ID
     * @param $date - Date to check (Y-m-d format)
     */
    public static function isFreeDeliveryAvailable($connection, $countryId, $date)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $country = $collection->findOne(['_id' => new MongoDB\BSON\ObjectId($countryId)]);
        
        if (!$country) {
            return false;
        }
        
        $dayOfWeek = date('w', strtotime($date)); // 0=Sunday, 1=Monday, etc.
        
        // Check if the day of week is in free delivery days
        if (isset($country['free_delivery_days'])) {
            $freeDays = [];
            if ($country['free_delivery_days'] instanceof MongoDB\Model\BSONArray) {
                foreach ($country['free_delivery_days'] as $day) {
                    $freeDays[] = $day;
                }
            } else {
                $freeDays = $country['free_delivery_days'];
            }
            
            if (in_array($dayOfWeek, $freeDays)) {
                return true;
            }
        }
        
        // Check if date falls within any free delivery period
        if (isset($country['free_delivery_periods'])) {
            $periods = [];
            if ($country['free_delivery_periods'] instanceof MongoDB\Model\BSONArray) {
                foreach ($country['free_delivery_periods'] as $period) {
                    $periods[] = $period;
                }
            } else {
                $periods = $country['free_delivery_periods'];
            }
            
            foreach ($periods as $period) {
                if ($date >= $period['start_date'] && $date <= $period['end_date']) {
                    return true;
                }
            }
        }
        
        return false;
    }
}
