<?php
use MongoDB\BSON\ObjectId;

class AttributeClass
{
    private static $table_name = 'attributes';


    public static function insertAttribute($connection, $data)
    {

        $attributes_collection = $connection->selectCollection(self::$table_name);
        $attributes_collection->insertOne($data);
    }


    public static function getAttributeArrayByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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

    private static function getAttributeIdsToDelete($collection, $condition)
    {
        $attributesToDelete = $collection->find($condition)->toArray();
        return array_map(function($attr) {
            return new MongoDB\BSON\ObjectId($attr['_id']);
        }, $attributesToDelete);
    }

    private static function findProductsWithAttributes($connection, $attributeIds)
    {
        $productsCollection = $connection->selectCollection('products');
        return $productsCollection->find([
            'variants.attributes.attribute' => ['$in' => $attributeIds]
        ])->toArray();
    }

    private static function convertToArray($data)
    {
        if ($data instanceof MongoDB\Model\BSONArray || $data instanceof MongoDB\Model\BSONDocument) {
            return iterator_to_array($data);
        }
        return $data;
    }

    private static function updateProductVariants($connection, $products, $attributeIds)
    {
        $productsCollection = $connection->selectCollection('products');
        foreach ($products as $product) {
            // Convert product to array if needed
            $product = self::convertToArray($product);
            
            $updatedVariants = self::filterVariantsWithoutAttribute($product['variants'], $attributeIds);
            $productsCollection->updateOne(
                ['_id' => $product['_id']],
                ['$set' => ['variants' => array_values($updatedVariants)]]
            );
        }
    }

    public static function deleteAttribute($connection, $condition)
    {
        $collection = $connection->selectCollection(self::$table_name);
        
        // 1. Get attribute IDs to delete
        $attributeIds = self::getAttributeIdsToDelete($collection, $condition);
        
        // 2. Find affected products
        $products = self::findProductsWithAttributes($connection, $attributeIds);
        
        // 3. Update products by removing affected variants
        self::updateProductVariants($connection, $products, $attributeIds);
        
        // 4. Delete the attributes
        $collection->deleteMany($condition);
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
