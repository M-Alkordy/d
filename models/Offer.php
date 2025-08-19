<?php
require __DIR__ . '/../vendor/autoload.php';
require_once realpath(__DIR__ . '/Product.php');


class Offer
{
    private static $table_name = 'offers';


    public static function insertOffer($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $result = $collection->insertOne($data);
        return $result->getInsertedId();
    }

    public static function getOfferArrayByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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
    public static function deleteOffer($connection, $condition, $offerId = null)
    {
        $collection = $connection->selectCollection(self::$table_name);

        // Get the offer before deleting it
        $offerToDelete = $collection->findOne($condition);
        if (!$offerToDelete) {
            return false;
        }

        // Remove any rows in pages that reference this offer
        $pagesCollection = $connection->selectCollection('pages');
        $pagesCollection->updateMany(
            ['rows' => ['$elemMatch' => ['type' => 'offerSlider', 'offerSlider' => ['$in' => [$offerToDelete['_id'], (string) $offerToDelete['_id']]]]]],
            ['$pull' => ['rows' => ['type' => 'offerSlider', 'offerSlider' => ['$in' => [$offerToDelete['_id'], (string) $offerToDelete['_id']]]]]]
        );

        // Delete the offer
        $collection->deleteOne($condition);
    }


    public static function updateData($connection, $condition, $data, $operation = '$set')
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->updateOne($condition, [$operation => $data]);
    }


}
