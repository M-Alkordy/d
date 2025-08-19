<?php
require __DIR__ . '/../vendor/autoload.php';

class DetailProductValues
{
    private static $table_name = 'detailProductValues';


    public static function insertDetailProductValues($connection, $data)
    {
        $detailProductValues_collection = $connection->selectCollection(self::$table_name);
        $result = $detailProductValues_collection->insertMany($data);
        return $result->getInsertedIds();

    }
    public static function insertOneDetailProductValue($mongoDBConnection, $document)
    {
        $collection = $mongoDBConnection->selectCollection(self::$table_name);
        $collection->insertOne($document);
    }
    public static function getDetailProductValuesByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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
    private static function convertToArray($data)
    {
        if ($data instanceof MongoDB\Model\BSONArray || $data instanceof MongoDB\Model\BSONDocument) {
            return iterator_to_array($data);
        }
        return $data;
    }

    private static function findProductsWithDetailValue($connection, $valueId)
    {
        $productsCollection = $connection->selectCollection('products');
        return $productsCollection->find([
            'detailProduct.values' => new MongoDB\BSON\ObjectId($valueId)
        ])->toArray();
    }

    private static function updateProductDetailValues($connection, $products, $valueId)
    {
        $productsCollection = $connection->selectCollection('products');
        foreach ($products as $product) {
            $product = self::convertToArray($product);

            if (isset($product['detailProduct'])) {
                $details = self::convertToArray($product['detailProduct']);

                // Remove the value from each detail's values array
                foreach ($details as &$detail) {
                    if (isset($detail['values'])) {
                        $values = self::convertToArray($detail['values']);
                        $values = array_filter($values, function ($value) use ($valueId) {
                            return (string) $value !== (string) $valueId;
                        });
                        $detail['values'] = array_values($values);
                    }
                }

                $productsCollection->updateOne(
                    ['_id' => $product['_id']],
                    ['$set' => ['detailProduct' => $details]]
                );
            }
        }
    }

    public static function deleteDetailProductValues($connection, $condition)
    {
        $collection = $connection->selectCollection(self::$table_name);

        // Get the values before deleting them
        $valuesToDelete = $collection->find($condition)->toArray();

        foreach ($valuesToDelete as $valueToDelete) {
            $valueId = (string) $valueToDelete['_id'];

            // Find and update products using this value
            $products = self::findProductsWithDetailValue($connection, $valueId);
            self::updateProductDetailValues($connection, $products, $valueId);

            // Delete the value's image if it exists
            if (isset($valueToDelete['image']) && !empty($valueToDelete['image'])) {
                $imagePath = $_SERVER['DOCUMENT_ROOT'] . '/images/' . $valueToDelete['image'];
                if (file_exists($imagePath)) {
                    unlink($imagePath);
                }
            }
        }

        // Finally delete the values
        return $collection->deleteMany($condition);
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


}
