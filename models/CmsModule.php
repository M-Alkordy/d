<?php
require '../vendor/autoload.php';

class CmsModule
{
    private static $table_name = 'cms_modules';

    public static function getCmsModulesByCondition($connection, $condition) {
        $collection = $connection->selectCollection(self::$table_name);
        $cmsDocuments = $collection->find($condition)->toArray();
        return !empty($cmsDocuments) ? $cmsDocuments : null;
    }
}
