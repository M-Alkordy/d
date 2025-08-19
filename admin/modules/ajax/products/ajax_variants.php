<?php
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../../models/AttributeClass.php');
require_once realpath(__DIR__ . '/../../../../models/AttributeValue.php');

$mongoDBConnection = new MongoDBConnection();

$productId = isset($_POST['product_id']) ? $_POST['product_id'] : null;

if (!$productId) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Product ID is required'], JSON_PRETTY_PRINT);
    exit;
}

$condition = ['_id' => new MongoDB\BSON\ObjectId($productId)];
$product = Product::getProductByCondition($mongoDBConnection, $condition);

if (empty($product)) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Product not found'], JSON_PRETTY_PRINT);
    exit;
}

$product = $product[0];
$variants = [];

if (isset($product['variants']) && !empty($product['variants'])) {
    foreach ($product['variants'] as $variant) {
        $variantData = [
            '_id' => ['$oid' => (string) $variant['_id']],
            'price' => isset($variant['price']) ? $variant['price'] : null,
            'display_text' => '',
            'attributes' => []
        ];

        // Handle attributes if they exist
        if (isset($variant['attributes']) && !empty($variant['attributes'])) {
            $attributeTexts = [];
            foreach ($variant['attributes'] as $attr) {
                // Get attribute details
                $attributeId = (string) $attr['attribute'];
                $valueId = (string) $attr['value'];
                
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
        $priceText = isset($variant['offerPrice']) ? $variant['offerPrice'] : $variant['price'];
        $variantData['display_text'] .= ' (' . $priceText . ')';

        // Add offer price if exists
        if (isset($variant['offerPrice'])) {
            $variantData['offerPrice'] = $variant['offerPrice'];
        }

        $variants[] = $variantData;
    }
}

// Output JSON
header('Content-Type: application/json');
echo json_encode([
    'variants' => $variants
], JSON_PRETTY_PRINT);
?>