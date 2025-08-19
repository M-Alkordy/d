<?php
require __DIR__. '/../vendor/autoload.php';
class DetailProduct
{
    private static $table_name = 'details_product';

    private static function convertToArray($data)
    {
        if ($data instanceof MongoDB\Model\BSONArray || $data instanceof MongoDB\Model\BSONDocument) {
            return iterator_to_array($data);
        }
        return $data;
    }

    private static function findProductsWithDetail($connection, $detailId)
    {
        $productsCollection = $connection->selectCollection('products');
        return $productsCollection->find([
            'detailProduct' => new MongoDB\BSON\ObjectId($detailId)
        ])->toArray();
    }

    private static function updateProductDetails($connection, $products, $detailId)
    {
        $productsCollection = $connection->selectCollection('products');
        foreach ($products as $product) {
            $product = self::convertToArray($product);
            
            // Remove the detail from the product's detailProduct array
            if (isset($product['detailProduct'])) {
                $details = self::convertToArray($product['detailProduct']);
                $details = array_filter($details, function($detail) use ($detailId) {
                    return (string)$detail !== (string)$detailId;
                });
                
                $productsCollection->updateOne(
                    ['_id' => $product['_id']],
                    ['$set' => ['detailProduct' => array_values($details)]]
                );
            }
        }
    }

    public static function deleteDetailProduct($connection, $condition)
    {
        $collection = $connection->selectCollection(self::$table_name);
        
        // Get the detail before deleting it
        $detailToDelete = $collection->findOne($condition);
        if (!$detailToDelete) {
            return false;
        }

        $detailId = (string)$detailToDelete['_id'];

        // Find and update products using this detail
        $products = self::findProductsWithDetail($connection, $detailId);
        self::updateProductDetails($connection, $products, $detailId);

        // Delete all values associated with this detail
        DetailProductValues::deleteDetailProductValues($connection, [
            'detail' => new MongoDB\BSON\ObjectId($detailId)
        ]);

        // Finally delete the detail
        return $collection->deleteOne($condition);
    }

    public static function insertDetailProduct($connection, $data)
    {  
        $collection = $connection->selectCollection(self::$table_name);
        $collection->insertOne($data);
    }

    public static function getDetailProductByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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
