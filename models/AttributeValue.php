<?php
use MongoDB\BSON\ObjectId;

class AttributeValue
{
    private static $attributes_table_name = 'attributeValues';


    public static function insertAttributeValue($connection, $data)
    {
        $attribute_values_collection = $connection->selectCollection(self::$attributes_table_name);
        $result = $attribute_values_collection->insertMany($data);
        return $result->getInsertedIds();
    }
    public static function insertOneAttributeValue($mongoDBConnection, $document)
    {
        $collection = $mongoDBConnection->selectCollection(self::$attributes_table_name);
        $collection->insertOne($document);
    }

    public static function getAttributeValuesArrayByCondition($connection, $condition, $limit = null, $offset = null)
    {
        $collection = $connection->selectCollection(self::$attributes_table_name);
        $query = [];
        if (!empty($condition)) {
            $query = $condition;
        }
        $options = [];
        if ($limit !== null && $offset !== null) {
            $options = [
                'limit' => $limit,
                'skip' => $offset
            ];
        }
        $cursor = $collection->find($query, $options);
        return $cursor->toArray();

    }
    private static function findProductsWithAttributeValue($connection, $valueId)
    {
        $productsCollection = $connection->selectCollection('products');
        return $productsCollection->find([
            'variants.attributes.value' => new MongoDB\BSON\ObjectId($valueId)
        ])->toArray();
    }
    private static function convertToArray($data)
    {
        if ($data instanceof MongoDB\Model\BSONArray || $data instanceof MongoDB\Model\BSONDocument) {
            return iterator_to_array($data);
        }
        return $data;
    }
    private static function filterVariantsWithoutValue($variants, $valueId)
    {
        $variantsArray = self::convertToArray($variants);

        return array_filter($variantsArray, function ($variant) use ($valueId) {
            $variantAttributes = self::convertToArray($variant['attributes']);

            foreach ($variantAttributes as $attr) {
                $attr = self::convertToArray($attr);
                if ((string) $attr['value'] === (string) $valueId) {
                    return false;
                }
            }
            return true;
        });
    }


    private static function updateProductVariants($connection, $products, $valueId)
    {
        $productsCollection = $connection->selectCollection('products');
        foreach ($products as $product) {
            $product = self::convertToArray($product);

            $updatedVariants = self::filterVariantsWithoutValue($product['variants'], $valueId);

            // Only update if there are changes
            if (count($updatedVariants) !== count($product['variants'])) {
                $productsCollection->updateOne(
                    ['_id' => $product['_id']],
                    ['$set' => ['variants' => array_values($updatedVariants)]]
                );
            }
        }
    }

    public static function deleteAttributeValue($connection, $condition)
    {
        $collection = $connection->selectCollection(self::$attributes_table_name);

        // Get the value before deleting it
        $valueToDelete = $collection->findOne($condition);
        if (!$valueToDelete) {
            return false;
        }

        $valueId = (string) $valueToDelete['_id'];

        // Find and update products using this value
        $products = self::findProductsWithAttributeValue($connection, $valueId);
        self::updateProductVariants($connection, $products, $valueId);

        // Delete the value's image if it exists
        if (isset($valueToDelete['image']) && !empty($valueToDelete['image'])) {
            $imagePath = $_SERVER['DOCUMENT_ROOT'] . '/images/' . $valueToDelete['image'];
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }

        // Finally delete the value
        return $collection->deleteOne($condition);
    }



    public static function updateData($connection, $condition, $data)
    {
        $collection = $connection->selectCollection(self::$attributes_table_name);

        $updateResult = $collection->updateOne(
            $condition,
            ['$set' => $data]
        );
        return $updateResult;
    }

}
