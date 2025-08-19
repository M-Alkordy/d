<?php
require __DIR__ . '/../vendor/autoload.php';

class Guarantee
{
    private static $table_name = 'guarantees';

    public static function insertGuarantee($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->insertOne($data);
    }

    public static function getGuaranteeByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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

    private static function convertToArray($data)
    {
        if ($data instanceof MongoDB\Model\BSONArray || $data instanceof MongoDB\Model\BSONDocument) {
            return iterator_to_array($data);
        }
        return $data;
    }

    private static function findProductsWithGuarantee($connection, $guaranteeId)
    {
        $productsCollection = $connection->selectCollection('products');
        return $productsCollection->find([
            'guarantee' => new MongoDB\BSON\ObjectId($guaranteeId)
        ])->toArray();
    }

    private static function updateProductGuarantees($connection, $products, $guaranteeId)
    {
        $productsCollection = $connection->selectCollection('products');
        foreach ($products as $product) {
            $product = self::convertToArray($product);

            if (isset($product['guarantee']) && (string) $product['guarantee'] === (string) $guaranteeId) {
                $productsCollection->updateOne(
                    ['_id' => $product['_id']],
                    ['$unset' => ['guarantee' => '']]
                );
            }
        }
    }
    public static function deleteGuarantee($connection, $condition, $guaranteeId)
    {
        $collection = $connection->selectCollection(self::$table_name);

        // Get the guarantee before deleting it
        $guaranteeToDelete = $collection->findOne($condition);
        if (!$guaranteeToDelete) {
            return false;
        }

        // Find and update products using this guarantee
        $products = self::findProductsWithGuarantee($connection, $guaranteeId);
        self::updateProductGuarantees($connection, $products, $guaranteeId);

        // Finally delete the guarantee
        return $collection->deleteOne($condition);
    }

    public static function updateData($connection, $condition, $data, $guaranteeId)
    {
        $collection = $connection->selectCollection(self::$table_name);

        $updateResult = $collection->updateOne(
            $condition,
            ['$set' => $data]
        );
        return $updateResult;
    }

}
