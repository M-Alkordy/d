<?php
require __DIR__ . '/../vendor/autoload.php';

class Admin
{
    private static $table_name = 'admins';

    public static function insertAdmin($connection, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $existingAdmin = $collection->findOne(['email' => $data['email']]);
        if ($existingAdmin) {
            throw new Exception("Email already exists.");
        }

        $collection->insertOne($data);
    }


    public static function getAdminByCondition($connection, $condition)
    {
        $collection = $connection->selectCollection(self::$table_name);

        $adminDocument = $collection->findOne($condition);

        if (!empty($adminDocument)) {
            return $adminDocument;
        } else {
            return null;
        }
    }


    public static function getAdminArrayByCondition($connection, $condition, $start = null, $length = null, $columnName = null, $columnSortOrder = null, $countOnly = false)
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
        if ($countOnly) {
            return $collection->countDocuments($condition); // Return only the count
        }
        $cursor = $collection->find($condition, $options);
        return $cursor->toArray(); // Ensure the cursor is converted to an array
    }

    public static function deleteAdmin($connection, $condition)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $collection->deleteOne($condition);
    }
    
    private static function findProductsWithOwner($connection, $ownerId)
    {
        $productsCollection = $connection->selectCollection('products');
        return $productsCollection->find([
            'owner' => new MongoDB\BSON\ObjectId($ownerId)
        ])->toArray();
    }

    private static function deleteProductsWithOwner($connection, $products)
    {
        foreach ($products as $product) {
            $product = self::convertToArray($product);
            Product::deleteProduct($connection, ['_id' => $product['_id']]);
        }
    }

    public static function updateData($connection, $condition, $data)
    {
        $collection = $connection->selectCollection(self::$table_name);
        $updateResult = $collection->updateOne($condition, ['$set' => $data]);
        error_log(print_r($updateResult, true)); // Debug: Log the update result
        return $updateResult;
    }
   
    public static function deleteAdmins($connection, $condition)
    {
        try {
            $collection = $connection->selectCollection(self::$table_name);

            // Get the admin/seller before deleting
            $adminToDelete = $collection->findOne($condition);
            if (!$adminToDelete) {
                return false;
            }

            // Find and delete all products owned by this seller
            $products = self::findProductsWithOwner($connection, (string) $adminToDelete['_id']);
            self::deleteProductsWithOwner($connection, $products);

            // Delete the seller's image if it exists
            if (isset($adminToDelete['image']) && !empty($adminToDelete['image'])) {
                $imagePath = $_SERVER['DOCUMENT_ROOT'] . '/images/' . $adminToDelete['image'];
                if (file_exists($imagePath)) {
                    unlink($imagePath);
                }
            }

            // Finally delete the admin/seller
            return $collection->deleteOne($condition);

        } catch (Exception $e) {
            error_log('Error deleting admin/seller: ' . $e->getMessage());
            throw $e;
        }
    }


}
