<?php

require_once realpath(__DIR__ . '/ProductLog.php');

class Product
{
    private static $table_name = 'products';

    public static function insertProduct($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $result = $collection->insertOne($data);
        $insertedId = $result->getInsertedId();

        // Log the insert action
        ProductLog::logAction($connection, [
            'action' => 'create',
            'product_id' => $insertedId,
            'admin_id' => isset($_SESSION['admin_id']) ? new MongoDB\BSON\ObjectId($_SESSION['admin_id']) : null,
            'admin_name' => isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : null,
            'details' => [
                'product_data' => $data
            ]
        ]);

        return $insertedId;
    }

    private static function generateProductNumber($connection, $categoryId, $sellerName)
    {
        $category = Category::findCategory($connection, $categoryId, true);
        if (!$category) {
            throw new Exception('Category not found.');
        }

        $categoryCode = strtoupper(substr($category[0]['name']['EN'], 0, 2));
        $sellerCode = strtoupper(substr($sellerName, 0, 2));

        $serialNumber = self::getNextSequence($connection, 'product_serial_number');
        $serialFormatted = str_pad($serialNumber, 4, '0', STR_PAD_LEFT);

        $productNumber = "{$categoryCode}-{$sellerCode}-{$serialFormatted}";

        return $productNumber;
    }

    private static function getNextSequence($connection, $name)
    {
        $countersCollection = $connection->selectCollection('counters');

        $updateResult = $countersCollection->findOneAndUpdate(
            ['_id' => $name],
            ['$inc' => ['sequence_value' => 1]],
            [
                'returnDocument' => MongoDB\Operation\FindOneAndUpdate::RETURN_DOCUMENT_AFTER,
                'upsert' => true
            ]
        );

        return $updateResult['sequence_value'];
    }

    public static function getProductByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null)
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

    private static function getNestedValue($array, $keys)
    {
        foreach ($keys as $key) {
            if (isset($array[$key])) {
                $array = $array[$key];
            } else {
                return null;
            }
        }
        return $array;
    }

    public static function updateData($connection, $condition, $data, $productId = null)
    {
        $collection = $connection->selectCollection(self::$table_name);

        // Get the old data before update for logging
        $oldData = null;
        if ($productId) {
            $oldData = self::getProductByCondition($connection, ['_id' => new MongoDB\BSON\ObjectId($productId)]);
            $oldData = !empty($oldData) ? $oldData[0] : null;
        }

        $updateResult = $collection->updateOne(
            $condition,
            ['$set' => $data]
        );

        // Log the update action
        ProductLog::logAction($connection, [
            'action' => 'update',
            'product_id' => $productId ? new MongoDB\BSON\ObjectId($productId) : null,
            'admin_id' => isset($_SESSION['admin_id']) ? new MongoDB\BSON\ObjectId($_SESSION['admin_id']) : null,
            'admin_name' => isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : null,
            'details' => [
                'old_data' => $oldData,
                'updated_fields' => $data
            ]
        ]);

        return $updateResult;
    }

    public static function calculateFinalPrice($product, $variant)
    {
        $basePrice = $variant['price'];

        if (isset($variant['attributes']) && count($variant['attributes']) > 0) {
            $firstAttribute = $variant['attributes'][0];
            if (isset($firstAttribute['price'])) {
                $basePrice = $firstAttribute['price'];
            }
        }

        $finalPrice = $basePrice;
        if (isset($product['discount'])) {
            if ($product['discount']['type'] === 'percent') {
                $finalPrice = $basePrice * (1 - $product['discount']['value'] / 100);
            } elseif ($product['discount']['type'] === 'value') {
                $finalPrice = $basePrice - $product['discount']['value'];
            }
        }

        if (isset($variant['offerPrice'])) {
            $finalPrice = $variant['offerPrice'];
        }

        return $finalPrice;
    }

    // public static function deleteProduct($connection, $condition)
    // {
    //     $collection = $connection->selectCollection(self::$table_name);

    //     // Get the product data before deletion for logging
    //     $products = self::getProductByCondition($connection, $condition);

    //     $deleteResult = $collection->deleteMany($condition);

    //     // Log each deleted product
    //     foreach ($products as $product) {
    //         ProductLog::logAction($connection, [
    //             'action' => 'delete',
    //             'product_id' => $product['_id'],
    //             'admin_id' => isset($_SESSION['admin_id']) ? new MongoDB\BSON\ObjectId($_SESSION['admin_id']) : null,
    //             'admin_name' => isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : null,
    //             'details' => [
    //                 'deleted_product' => $product
    //             ]
    //         ]);
    //     }

    //     return $deleteResult;
    // }

    public static function deleteProduct($connection, $condition)
    {
        $collection = $connection->selectCollection(self::$table_name);

        // Get the product before deleting it
        $productToDelete = $collection->findOne($condition);
        if (!$productToDelete) {
            return false;
        }

        // Remove the product from any offers that contain it
        $offersCollection = $connection->selectCollection('offers');
        $offersCollection->updateMany(
            ['products.product' => $productToDelete['_id']],
            ['$pull' => ['products' => ['product' => $productToDelete['_id']]]]
        );

        // Remove the product from any packages that contain it
        $packagesCollection = $connection->selectCollection('packages');
        $packagesCollection->updateMany(
            ['products.product' => ['$in' => [$productToDelete['_id'], (string) $productToDelete['_id']]]],
            ['$pull' => ['products' => ['product' => ['$in' => [$productToDelete['_id'], (string) $productToDelete['_id']]]]]]
        );

        // Remove the product from any slider_products that contain it
        $sliderProductsCollection = $connection->selectCollection('slider_products');
        $sliderProductsCollection->updateMany(
            ['products' => ['$in' => [$productToDelete['_id'], (string) $productToDelete['_id']]]],
            ['$pull' => ['products' => ['$in' => [$productToDelete['_id'], (string) $productToDelete['_id']]]]]
        );

        // Delete the product
        $collection->deleteMany($condition);
        $products = self::getProductByCondition($connection, $condition);
        // Log each deleted product
        foreach ($products as $product) {
            ProductLog::logAction($connection, [
                'action' => 'delete',
                'product_id' => $product['_id'],
                'admin_id' => isset($_SESSION['admin_id']) ? new MongoDB\BSON\ObjectId($_SESSION['admin_id']) : null,
                'admin_name' => isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : null,
                'details' => [
                    'deleted_product' => $product
                ]
            ]);
        }
    }



    public static function countProducts($connection, $filterQuery)
    {
        $collection = $connection->selectCollection(self::$table_name);

        return $collection->countDocuments($filterQuery);
    }

    public static function generateUniqueProductNumber($connection)
    {
        try {
            $collection = $connection->selectCollection('counters');

            $result = $collection->findOneAndUpdate(
                ['_id' => 'product_sequence'],
                ['$inc' => ['sequence_value' => 1]],
                [
                    'upsert' => true,
                    'returnDocument' => MongoDB\Operation\FindOneAndUpdate::RETURN_DOCUMENT_AFTER
                ]
            );

            if (!$result || !isset($result['sequence_value'])) {
                throw new Exception("فشل في إنشاء رقم منتج فريد");
            }
            return (int) $result['sequence_value'];
        } catch (Exception $e) {
            error_log("Error generating unique product number: " . $e->getMessage());
            throw new Exception("فشل في إنشاء رقم منتج فريد");
        }
    }
}

