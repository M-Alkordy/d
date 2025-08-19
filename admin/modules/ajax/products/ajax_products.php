<?php
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../../models/AttributeClass.php');
require_once realpath(__DIR__ . '/../../../../models/AttributeValue.php');

$mongoDBConnection = new MongoDBConnection();

$categoryId = isset($_POST['category_id']) ? $_POST['category_id'] : null;
$countrySaleId = isset($_POST['country_sale_id']) ? $_POST['country_sale_id'] : null;

$condition = [];
if ($categoryId) {
    $condition['category'] = new MongoDB\BSON\ObjectId($categoryId);
}
if ($countrySaleId) {
    $condition['Country_sale_id'] = new MongoDB\BSON\ObjectId($countrySaleId);
}

$productsCursor = Product::getProductByCondition($mongoDBConnection, $condition);

$products = [];
foreach ($productsCursor as $product) {
    $productData = [
        '_id' => ['oid' => (string) $product->_id],
        'name' => $product->name,
        'main_image' => $product->main_image,
        'variants' => []
    ];

    if (isset($product->variants) && !empty($product->variants)) {
        foreach ($product->variants as $variant) {
            $variantData = [
                '_id' => isset($variant->_id) ? ['$oid' => (string) $variant->_id] : null,
                'price' => isset($variant->price) ? $variant->price : null,
                'display_text' => '',
                'attributes' => []
            ];

            // Handle attributes if they exist
            if (isset($variant->attributes) && !empty($variant->attributes)) {
                $attributeTexts = [];
                foreach ($variant->attributes as $attr) {
                    // Get attribute details
                    $attributeId = (string) $attr->attribute;
                    $valueId = (string) $attr->value;
                    
                    $attributeCondition = ['_id' => new MongoDB\BSON\ObjectId($attributeId)];
                    $valueCondition = ['_id' => new MongoDB\BSON\ObjectId($valueId)];
                    
                    $attribute = AttributeClass::getAttributeArrayByCondition($mongoDBConnection, $attributeCondition);
                    $attributeValue = AttributeValue::getAttributeValuesArrayByCondition($mongoDBConnection, $valueCondition);

                    if ($attribute && $attributeValue) {
                        $attributeName = $attribute[0]['name']['AR'];
                        $valueName = $attributeValue[0]['name']['AR'];
                        $attributeTexts[] = $attributeName . ': ' . $valueName;
                    }
                }
                
                if (!empty($attributeTexts)) {
                    $variantData['display_text'] = implode(' + ', $attributeTexts);
                }
            }

            // Add price to display text
            $priceText = isset($variant->offerPrice) ? $variant->offerPrice : $variant->price;
            $variantData['display_text'] .= ' (' . $priceText . ')';

            // Add offer price if exists
            if (isset($variant->offerPrice)) {
                $variantData['offerPrice'] = $variant->offerPrice;
            }

            $productData['variants'][] = $variantData;
        }
    }

    $products[] = $productData;
}

// Output JSON
header('Content-Type: application/json');
echo json_encode([
    'products' => $products
], JSON_PRETTY_PRINT);
?>