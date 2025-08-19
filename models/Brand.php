<?php
require __DIR__ . '/../vendor/autoload.php';
require_once realpath(__DIR__ . '/Product.php');

class Brand
{
    private static $table_name = 'brands';

    private static function convertToArray($data)
    {
        if ($data instanceof MongoDB\Model\BSONArray || $data instanceof MongoDB\Model\BSONDocument) {
            return iterator_to_array($data);
        }
        return $data;
    }

    private static function findProductsWithBrand($connection, $brandId)
    {
        $productsCollection = $connection->selectCollection('products');
        return $productsCollection->find([
            'brand' => new MongoDB\BSON\ObjectId($brandId)
        ])->toArray();
    }

    private static function deleteProductsWithBrand($connection, $products)
    {
        foreach ($products as $product) {
            $product = self::convertToArray($product);
            Product::deleteProduct($connection, ['_id' => $product['_id']]);
        }
    }


    public static function insertBrand($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->insertOne($data);
    }
    public static function getBrandByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null, $countOnly = false)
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

    public static function deleteBrand($connection, $condition, $brandId)
    {
        try {
            $collection = $connection->selectCollection(self::$table_name);

            // Get the brand before deleting it
            $brandToDelete = $collection->findOne($condition);
            if (!$brandToDelete) {
                return false;
            }

            // Find and delete all products associated with this brand
            $products = self::findProductsWithBrand($connection, $brandId);
            self::deleteProductsWithBrand($connection, $products);

            // Remove brand from pages' brandSlider sections
            $pagesCollection = $connection->selectCollection('pages');
            $pagesCollection->updateMany(
                ['rows.type' => 'brandSlider'],
                ['$pull' => ['rows.$.brandSlider' => ['$in' => [$brandToDelete['_id'], (string) $brandToDelete['_id']]]]]
            );

            // Delete the brand's image if it exists
            if (isset($brandToDelete['image']) && !empty($brandToDelete['image'])) {
                $imagePath = $_SERVER['DOCUMENT_ROOT'] . '/images/' . $brandToDelete['image'];
                if (file_exists($imagePath)) {
                    unlink($imagePath);
                }
            }

            // Finally delete the brand
            return $collection->deleteOne($condition);

        } catch (Exception $e) {
            error_log('Error deleting brand: ' . $e->getMessage());
            throw $e;
        }
    }



    public static function updateData($connection, $condition, $data, $brandId)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $updateResult = $collection->updateOne(
            $condition,
            ['$set' => $data]
        );
        return $updateResult;
    }


}
