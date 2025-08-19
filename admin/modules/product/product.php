<?php
require_once realpath(__DIR__ . '/../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../models/Brand.php');
require_once realpath(__DIR__ . '/../../../models/CountryOrigin.php');
require_once realpath(__DIR__ . '/../../../models/Country.php');
require_once realpath(__DIR__ . '/../../../models/Icon.php');
require_once realpath(__DIR__ . '/../../../models/Guarantee.php');
require_once realpath(__DIR__ . '/../../../models/BadgeUp.php');
require_once realpath(__DIR__ . '/../../../models/BadgeDown.php');
require_once realpath(__DIR__ . '/../../enum/ProductRequestEnum.php');
require_once realpath(__DIR__ . '/../../enum/ProductStatusEnum.php');
require_once realpath(__DIR__ . '/../../../models/AttributeClass.php');
require_once realpath(__DIR__ . '/../../../models/AttributeValue.php');
require_once realpath(__DIR__ . '/../../../models/DetailProductValues.php');

function getAttribute($mongoDBConnection, $attributeId)
{
    $condition = ['_id' => new MongoDB\BSON\ObjectId($attributeId)];
    $attributes = AttributeClass::getAttributeArrayByCondition($mongoDBConnection, $condition);
    return !empty($attributes) ? $attributes[0] : null;
}

function getAttributeValue($mongoDBConnection, $valueId)
{
    $condition = ['_id' => new MongoDB\BSON\ObjectId($valueId)];
    $values = AttributeValue::getAttributeValuesArrayByCondition($mongoDBConnection, $condition);
    return !empty($values) ? $values[0] : null;
}

$id = $_GET['id'];
$token = $_SESSION['token'];
$adminData = $mongoDBConnection->getAdminDataFromToken($token);
$is_basic = $adminData->is_basic;
$admin_id = $adminData->id;
$sellers = Admin::getAdminArrayByCondition($mongoDBConnection, ['is_basic' => 0]);
$token = $_SESSION['token'];
$adminData = $mongoDBConnection->getAdminDataFromToken($token);
$admin = Admin::getAdminByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($adminData->id)]);

if ($id) {
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $product = Product::getProductByCondition($mongoDBConnection, $condition)[0];
    
    // Check if product exists
    if (!$product) {
        die('المنتج غير موجود');
    }
    
    // For basic admin (is_basic = 0), check if product belongs to them
    if ($is_basic == 0) {
        $productOwnerId = null;
        
        // Get product owner ID - handle different formats
        if (isset($product['owner'])) {
            if (is_object($product['owner']) && $product['owner'] instanceof MongoDB\BSON\ObjectId) {
                // owner is direct ObjectId
                $productOwnerId = $product['owner']->__toString();
            } elseif (is_object($product['owner']) && isset($product['owner']['_id'])) {
                // owner is object with _id property
                $productOwnerId = $product['owner']['_id']->__toString();
            } elseif (is_string($product['owner'])) {
                // owner is string
                $productOwnerId = $product['owner'];
            }
        }
        
                // Check if product belongs to current admin
        if ($productOwnerId !== $admin_id) {
            // Product doesn't belong to this basic admin - redirect to products page
            header('Location: index.php?cmd=productSellerManage');
            exit;
        }
    }
    
    $existingImages = $product['images'];
    if (isset($product['detail_description'])) {
        $detail_description_json = json_encode($product['detail_description'], JSON_UNESCAPED_UNICODE);
    } else {
        $detail_description_json = json_encode([], JSON_UNESCAPED_UNICODE);
    }
} else
    die();

if (isset($_POST['edit'])) {

    $id = $_POST['edit'];
    $time = time();
    $currentDateTime = date('Y-m-d H:i:s');

    $arr = array();
    $update_arr = array(
        'product_number' => isset($_POST['product_number']) ? $_POST['product_number'] : $product['product_number'],
        'name.AR' => $_POST['nameAr'],
        'name.EN' => $_POST['nameEn'],
        'description.AR' => $_POST['descriptionAr'],
        'description.EN' => $_POST['descriptionEn'],
        'brand' => new MongoDB\BSON\ObjectID($_POST['brand_id']),
        'is_warehouse' => (int) $_POST['is_warehouse'],
        'Country_sale_id' => new MongoDB\BSON\ObjectId($_POST['Country_sale_id']),
        'countryOrigin' => $_POST['country_origin'],
        'status' => isset($_POST['status']) ? 1 : 0,
        'for_me' => isset($_POST['for_me']) ? (int) $_POST['for_me'] : 1,
        'model_number' => $_POST['model_number'],
        'points' => 1,
        'seo' => [
            'title' => isset($_POST['seo_title']) ? trim($_POST['seo_title']) : '',
            'description' => isset($_POST['seo_description']) ? trim($_POST['seo_description']) : '',
            'keywords' => isset($_POST['seo_keywords']) ? trim($_POST['seo_keywords']) : '',
            'seo_img' => ''
        ],
        'updatedAt' => $currentDateTime,
    );

    // معالجة البائع
    if (isset($_POST['for_me'])) {
        if ($_POST['for_me'] == 0 && !empty($_POST['seller_id'])) {
            $update_arr['owner'] = new MongoDB\BSON\ObjectId($_POST['seller_id']);
        } elseif ($_POST['for_me'] == 1) {
            $update_arr['owner'] = null;
        }
    } else {
        // إذا لم يتم إرسال for_me، تأكد من إصلاح owner القديم إذا وجد
        if (isset($product['owner']) && is_object($product['owner']) && isset($product['owner']['_id'])) {
            // إصلاح التنسيق القديم للـ owner
            $update_arr['owner'] = $product['owner']['_id'];
        }
    }
    if (isset($product['seo']['seo_img']) && !empty($product['seo']['seo_img'])) {
        $update_arr['seo']['seo_img'] = $product['seo']['seo_img'];
    }
    if ($_FILES['seo_img']['size']) {
        $img = upload_images('seo_img', '../images/products/', $time . '_main');
        $update_arr['seo']['seo_img'] = 'products/' . $img;
    }

    if (!empty($_POST['offer_type'])) {
        $offer = array();
        $offer['type'] = $_POST['offer_type'];

        if ($_POST['offer_type'] === 'value' && !empty($_POST['offer_value'])) {
            $offer['value'] = (float) $_POST['offer_value'];
            $update_arr['discount'] = $offer;
        } elseif ($_POST['offer_type'] === 'percent' && !empty($_POST['offer_percentage'])) {
            $offer['value'] = (float) $_POST['offer_percentage'];
            $update_arr['discount'] = $offer;
        }
    } else {
        $update_arr['discount'] = null;
    }

    if (isset($_POST['badges_down']) && !empty($_POST['badges_down'])) {
        $badges_down = array_map(function ($badgeId) {
            return new MongoDB\BSON\ObjectId($badgeId);
        }, $_POST['badges_down']);
        $update_arr['badges_down'] = $badges_down;
    } else {
        $update_arr['badges_down'] = [];
    }

    if (isset($_POST['icons']) && !empty($_POST['icons'])) {
        $icons = array_map(function ($iconId) {
            return new MongoDB\BSON\ObjectId($iconId);
        }, $_POST['icons']);
        $update_arr['icons'] = $icons;
    } else {
        $update_arr['icons'] = [];
    }

    if (isset($_POST['badge_up']) && !empty($_POST['badge_up'])) {
        $update_arr['badge_up'] = new MongoDB\BSON\ObjectId($_POST['badge_up']);
    }


    if (!empty($_POST['guarantee'])) {
        $update_arr['guarantee'] = $_POST['guarantee'];

    } else {
        $update_arr['guarantee'] = null;
    }

    if ($_FILES['main_image']['size']) {
        $img = upload_images('main_image', '../images/products/', $time . '_main');
        $update_arr['main_image'] = 'products/' . $img;
    }

    $newImages = isset($_FILES['imgs']) ? $_FILES['imgs'] : null;
    $replaceAllImages = isset($_POST['replace_all_images']) && $_POST['replace_all_images'] == 1;
    $existingImagesFromForm = isset($_POST['existing_images']) ? $_POST['existing_images'] : [];

    // رفع الصور الجديدة فقط إذا كانت موجودة
    if ($newImages && !empty($newImages['name'][0])) {
        // إذا تم اختيار استبدال جميع الصور، نبدأ بمصفوفة فارغة
        if ($replaceAllImages) {
            $update_arr['images'] = [];
            // Add debug message
            $_SESSION['debug_message'] = "استبدال جميع الصور: تم حذف الصور القديمة";
        } else {
            // وإلا نحتفظ بالصور القديمة التي لم يتم حذفها
            $update_arr['images'] = $existingImagesFromForm;
            // Add debug message
            $existingCount = count($update_arr['images']);
            $_SESSION['debug_message'] = "الاحتفاظ بالصور القديمة: {$existingCount} صورة موجودة";
        }

        // إضافة الصور الجديدة
        $newImagesCount = 0;
        for ($i = 0; $i < count($newImages['name']); $i++) {
            $imgPath = upload_multi_images($newImages['name'][$i], $newImages['tmp_name'][$i], '../images/products/', time(), $i);

            // التأكد من نجاح عملية الرفع قبل إضافة المسار
            if ($imgPath) {
                $update_arr['images'][] = 'products/' . $imgPath;
                $newImagesCount++;
            }
        }

        // Update debug message
        $_SESSION['debug_message'] .= " | تمت إضافة {$newImagesCount} صورة جديدة | الإجمالي: " . count($update_arr['images']) . " صورة";
    } else {
        $update_arr['images'] = $existingImagesFromForm;
        $_SESSION['debug_message'] = "لم يتم تحميل صور جديدة: " . count($update_arr['images']) . " صورة موجودة";
    }

    // Handle variants update
    if (isset($_POST['variants'])) {
        $updatedVariants = [];
        
        // معالجة المتغيرات المحذوفة
        $deletedVariants = isset($_POST['deleted_variants']) ? $_POST['deleted_variants'] : [];
        
        foreach ($_POST['variants'] as $variantId => $variantData) {
            // تجاهل المتغيرات المحذوفة
            if (in_array($variantId, $deletedVariants)) {
                // حذف صور المتغير المحذوف من السيرفر
                if (isset($product['variants'])) {
                    foreach ($product['variants'] as $existingVariant) {
                        if ((string)$existingVariant['_id'] == $variantId) {
                            $variantImages = isset($existingVariant['images']) ? 
                                (is_array($existingVariant['images']) ? $existingVariant['images'] : iterator_to_array($existingVariant['images'])) : [];
                            foreach ($variantImages as $img) {
                                $filePath = realpath(__DIR__ . '/../../../images/' . $img);
                                if ($filePath && file_exists($filePath)) {
                                    @unlink($filePath);
                                }
                            }
                            break;
                        }
                    }
                }
                continue; // تجاهل هذا المتغير
            }
            // Check if this is a new variant (ID starts with "new_")
            if (strpos($variantId, 'new_') === 0) {
                // For new variants, generate a new ObjectId
                $variant = [
                    '_id' => new MongoDB\BSON\ObjectId(), // Generate a new ObjectId
                    'price' => (float) $variantData['price'],
                    'cost_price' => (float) $variantData['cost_price'],
                    'stock' => (int) $variantData['stock'],
                    'weight' => (float) $variantData['weight'],
                ];

                // Handle SKU for new variants
                if (!empty($variantData['sku'])) {
                    $variant['sku'] = trim($variantData['sku']);
                } else {
                    // Generate SKU based on product info if not provided
                    $brand_name = '';
                    if (!empty($_POST['brand_id'])) {
                        $brand = Brand::getBrandByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($_POST['brand_id'])]);
                        if (!empty($brand)) {
                            $brand_name = strtoupper(substr($brand[0]['name']['EN'], 0, 3));
                        }
                    }
                    $product_name = '';
                    if (!empty($_POST['nameEn'])) {
                        $product_name = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $_POST['nameEn']), 0, 3));
                    }
                    $product_number = isset($product['product_number']) ? $product['product_number'] : time();
                    // تجميع البادئات مع التأكد من عدم وجود خطوط زائدة
                    $base_parts = [];
                    if (!empty($brand_name)) $base_parts[] = $brand_name;
                    if (!empty($product_name)) $base_parts[] = $product_name;
                    $base_sku = !empty($base_parts) ? implode('', $base_parts) . '-' . $product_number : 'PRD-' . $product_number;
                    $variant['sku'] = $base_sku . '-V' . substr(uniqid(), -4);
                }

                // Handle attributes for new variants
                if (isset($variantData['attributes']) && is_array($variantData['attributes'])) {
                    $variant['attributes'] = [];
                    $attributePairs = array_chunk($variantData['attributes'], 2);
                    foreach ($attributePairs as $pair) {
                        if (isset($pair[0]['attribute']) && isset($pair[1]['value'])) {
                            $variant['attributes'][] = [
                                'attribute' => new MongoDB\BSON\ObjectId($pair[0]['attribute']),
                                'value' => new MongoDB\BSON\ObjectId($pair[1]['value'])
                            ];
                        }
                    }
                }
            } else {
                // For existing variants, use the existing ObjectId
                $variant = [
                    '_id' => new MongoDB\BSON\ObjectId($variantId),
                    'price' => (float) $variantData['price'],
                    'cost_price' => (float) $variantData['cost_price'],
                    'stock' => (int) $variantData['stock'],
                    'weight' => (float) $variantData['weight'],
                ];

                // Handle SKU for existing variants
                if (!empty($variantData['sku'])) {
                    $variant['sku'] = trim($variantData['sku']);
                } else {
                    // Generate SKU for existing variant if not provided
                    $brand_name = '';
                    if (!empty($_POST['brand_id'])) {
                        $brand = Brand::getBrandByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($_POST['brand_id'])]);
                        if (!empty($brand)) {
                            $brand_name = strtoupper(substr($brand[0]['name']['EN'], 0, 3));
                        }
                    }
                    $product_name = '';
                    if (!empty($_POST['nameEn'])) {
                        $product_name = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $_POST['nameEn']), 0, 3));
                    }
                    $product_number = isset($product['product_number']) ? $product['product_number'] : time();
                    // تجميع البادئات مع التأكد من عدم وجود خطوط زائدة
                    $base_parts = [];
                    if (!empty($brand_name)) $base_parts[] = $brand_name;
                    if (!empty($product_name)) $base_parts[] = $product_name;
                    $base_sku = !empty($base_parts) ? implode('', $base_parts) . '-' . $product_number : 'PRD-' . $product_number;
                    
                    // Try to use existing variant attributes for SKU
                    $sku_suffix = '';
                    if (isset($product['variants'])) {
                        foreach ($product['variants'] as $existingVariant) {
                            if ((string)$existingVariant['_id'] == $variantId && isset($existingVariant['attributes'])) {
                                $attributes_text = '';
                                foreach ($existingVariant['attributes'] as $attr) {
                                    $valueObj = getAttributeValue($mongoDBConnection, $attr['value']);
                                    if ($valueObj && isset($valueObj['name']['EN'])) {
                                        $attributes_text .= strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $valueObj['name']['EN']), 0, 3));
                                    }
                                }
                                if (!empty($attributes_text)) {
                                    $sku_suffix = substr($attributes_text, 0, 6);
                                }
                                break;
                            }
                        }
                    }
                    
                    if (empty($sku_suffix)) {
                        $sku_suffix = 'V' . substr(uniqid(), -4);
                    }
                    
                    $variant['sku'] = $base_sku . '-' . $sku_suffix;
                }

                // Handle attributes for existing variants
                if (isset($variantData['attributes']) && is_array($variantData['attributes'])) {
                    $variant['attributes'] = [];
                    $attributePairs = array_chunk($variantData['attributes'], 2);
                    foreach ($attributePairs as $pair) {
                        if (isset($pair[0]['attribute']) && isset($pair[1]['value'])) {
                            $variant['attributes'][] = [
                                'attribute' => new MongoDB\BSON\ObjectId($pair[0]['attribute']),
                                'value' => new MongoDB\BSON\ObjectId($pair[1]['value'])
                            ];
                        }
                    }
                }
            }

            $variant['images'] = isset($variantData['images']) ? $variantData['images'] : [];

            if (isset($_FILES['variants']['name'][$variantId]['new_images'])) {
                foreach ($_FILES['variants']['name'][$variantId]['new_images'] as $key => $imageName) {
                    if (!empty($imageName)) {
                        $tmpName = $_FILES['variants']['tmp_name'][$variantId]['new_images'][$key];
                        $newImageName = time() . '_' . $variantId . '_' . $key . '_' . $imageName;
                        move_uploaded_file($tmpName, '../images/products/variants/' . $newImageName);
                        $variant['images'][] = 'products/variants/' . $newImageName;
                    }
                }
            }

            $oldImages = [];
            if (isset($product['variants'][$variantId]['images'])) {
                $oldImages = is_array($product['variants'][$variantId]['images']) ? $product['variants'][$variantId]['images'] : iterator_to_array($product['variants'][$variantId]['images']);
            }
            $deletedImages = array_diff($oldImages, $variant['images']);
            foreach ($deletedImages as $deletedImg) {
                $filePath = realpath(__DIR__ . '/../../../images/' . $deletedImg);
                if ($filePath && file_exists($filePath)) {
                    @unlink($filePath); 
                }
            }

            $updatedVariants[] = $variant;
        }

        $update_arr['variants'] = $updatedVariants;
    }

    if (isset($_POST['details']) || isset($_POST['new_details'])) {
        $productDetails = [];

        if (isset($_POST['details']) && is_array($_POST['details'])) {
            foreach ($_POST['details'] as $detail) {
                if (!empty($detail['key']) && !empty($detail['value'])) {
                    $productDetails[] = [
                        'key' => new MongoDB\BSON\ObjectId($detail['key']),
                        'value' => new MongoDB\BSON\ObjectId($detail['value'])
                    ];
                }
            }
        }

        if (isset($_POST['new_details']) && is_array($_POST['new_details'])) {
            foreach ($_POST['new_details'] as $detail) {
                if (!empty($detail['key']) && !empty($detail['value'])) {
                    $productDetails[] = [
                        'key' => new MongoDB\BSON\ObjectId($detail['key']),
                        'value' => new MongoDB\BSON\ObjectId($detail['value'])
                    ];
                }
            }
        }

        $update_arr['detailProduct'] = $productDetails;
    }

    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $update_obj = (object) $update_arr;

    if (isset($update_arr['discount']) && $update_arr['discount'] === null) {
        unset($update_arr['discount']);

        Product::updateData($mongoDBConnection, $condition, $update_obj, $id);

        // $mongoDBConnection->getCollection('products')->updateOne(
        // 	['_id' => new MongoDB\BSON\ObjectId($id)],
        // 	['$unset' => ['discount' => '']]
        // );
    } else {
        Product::updateData($mongoDBConnection, $condition, $update_obj, $id);
    }

    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&id=' . $id . '&success=1" />';
    die;
}

$countriesOrigin = CountryOrigin::getCountryByCondition($mongoDBConnection, []);
$brands = Brand::getBrandByCondition($mongoDBConnection, []);
$countries_sales = Country::getCountryByCondition($mongoDBConnection, []);
$guarantees = Guarantee::getGuaranteeByCondition($mongoDBConnection, []);
$icons = Icon::getIconByCondition($mongoDBConnection, []);
$badges_up = BadgeUp::getBadgeUpByCondition($mongoDBConnection, []);
$badges_down = BadgeDown::getBadgeUpDownCondition($mongoDBConnection, []);
$categoryResult = Category::getCategoryByCondition($mongoDBConnection, ['_id' => $product['category']]);
$category = !empty($categoryResult) ? $categoryResult[0] : null;
$categoryPatents = Category::getParentIds($mongoDBConnection, $product['category']);
$parentCategoryNames = [];
foreach ($categoryPatents as $parentId) {
    $parentCategory = Category::getCategoryByCondition($mongoDBConnection, ['_id' => $parentId])[0];
    if ($parentCategory) {
        $parentCategoryNames[] = $parentCategory['name']['AR'];
    }
}
$allCategoryNames = array_merge(
    $parentCategoryNames,
    $category ? [$category['name']['AR']] : ['غير معروف']
);
?>


<div class="container-fluid py-4">
    <div class="profile-cover">
        <div class="profile-cover-img"
            style="background-image: url('<?php echo '../images/' . $product['main_image']; ?>')"></div>
        <div class="media">
            <div class="media-body">
                <h1><?php echo $product['name']['AR']; ?></h1>
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs mb-4" id="productTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="basic-tab" data-bs-toggle="tab" data-bs-target="#basic" type="button"
                role="tab" aria-controls="basic" aria-selected="true">
                <i class="bi bi-info-circle me-1"></i> المعلومات الأساسية
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="images-tab" data-bs-toggle="tab" data-bs-target="#images" type="button"
                role="tab" aria-controls="images" aria-selected="false">
                <i class="bi bi-images me-1"></i> الصور
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="variants-tab" data-bs-toggle="tab" data-bs-target="#variants" type="button"
                role="tab" aria-controls="variants" aria-selected="false">
                <i class="bi bi-grid-3x3-gap me-1"></i> المتغيرات
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="details-tab" data-bs-toggle="tab" data-bs-target="#details" type="button"
                role="tab" aria-controls="details" aria-selected="false">
                <i class="bi bi-list-check me-1"></i> التفاصيل
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="seo-tab" data-bs-toggle="tab" data-bs-target="#seo" type="button" role="tab"
                aria-controls="seo" aria-selected="false">
                <i class="bi bi-search me-1"></i> تحسين محركات البحث
            </button>
        </li>
    </ul>

    <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal">
        <div class="tab-content" id="productTabsContent">
            <div class="tab-pane fade show active" id="basic" role="tabpanel" aria-labelledby="basic-tab">
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <i class="bi bi-info-circle"></i> المعلومات العامة
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="nameAr" class="form-label">الاسم بالعربي <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="nameAr" name="nameAr"
                                            value="<?php echo $product['name']['AR']; ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="nameEn" class="form-label">الاسم بالانجليزي <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="nameEn" name="nameEn"
                                            value="<?php echo $product['name']['EN']; ?>" required>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="model_number" class="form-label">رقم الموديل</label>
                                        <input type="text" class="form-control" id="model_number" name="model_number"
                                            value="<?php echo $product['model_number']; ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="product_number" class="form-label">رقم المنتج</label>
                                        <input type="text" class="form-control" id="product_number"
                                            name="product_number"
                                            value="<?php echo isset($product['product_number']) ? $product['product_number'] : ''; ?>"
                                            readonly>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="brand_id" class="form-label">العلامة التجارية <span
                                                class="text-danger">*</span></label>
                                        <select class="form-control form-control-select2" id="brand_id" name="brand_id"
                                            required>
                                            <option value="">اختر العلامة التجارية</option>
                                            <?php foreach ($brands as $brand) { ?>
                                                <option value="<?php echo $brand['_id']; ?>" <?php echo ($brand['_id'] == $product['brand']) ? 'selected' : ''; ?>>
                                                    <?php echo $brand['name']['AR']; ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="category" class="form-label">الصنف</label>
                                        <input type="text" class="form-control" id="category"
                                            value="<?php echo implode(' -> ', $allCategoryNames); ?>" readonly>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="country_origin" class="form-label">بلد المنشأ</label>
                                        <select class="form-control form-control-select2" id="country_origin"
                                            name="country_origin">
                                            <option value="">اختر بلد المنشأ</option>
                                            <?php foreach ($countriesOrigin as $country) { ?>
                                                <option value="<?php echo $country['name']; ?>" <?php echo ($country['name'] == $product['countryOrigin']) ? 'selected' : ''; ?>>
                                                    <?php echo $country['name']; ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="Country_sale_id" class="form-label">بلد المبيع <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select" id="Country_sale_id" name="Country_sale_id"
                                            required>
                                            <option value="">اختر بلد المبيع</option>
                                            <?php foreach ($countries_sales as $country_sale) { ?>
                                                <option value="<?php echo $country_sale['_id']; ?>" <?php echo ($country_sale['_id'] == $product['Country_sale_id']) ? 'selected' : ''; ?>>
                                                    <?php echo $country_sale['name']['AR']; ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label d-block">مكان التواجد</label>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="is_warehouse"
                                                id="is_warehouse_1" value="1" <?php echo ($product['is_warehouse'] == 1) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="is_warehouse_1">ضمن
                                                مستوعاتي</label>
                                        </div>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="is_warehouse"
                                                id="is_warehouse_0" value="0" <?php echo ($product['is_warehouse'] == 0) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="is_warehouse_0">خارجي</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label d-block">لمن</label>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="for_me" id="for_me_1"
                                                value="1" <?php echo (isset($product['for_me']) && $product['for_me'] == 1) ? 'checked' : ''; ?>
                                                onclick="toggleSellerField()">
                                            <label class="form-check-label" for="for_me_1">لي</label>
                                        </div>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="for_me" id="for_me_0"
                                                value="0" <?php echo (isset($product['for_me']) && $product['for_me'] == 0) ? 'checked' : ''; ?>
                                                onclick="toggleSellerField()">
                                            <label class="form-check-label" for="for_me_0">لبائع</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3" id="sellerContainer"
                                    style="<?php echo (isset($product['for_me']) && $product['for_me'] == 1) ? 'display: none;' : ''; ?>">
                                    <div class="col-md-12">
                                        <label for="seller_id" class="form-label">البائع <span
                                                class="text-danger">*</span></label>
                                        <select class="form-control form-control-select2" id="seller_id"
                                            name="seller_id" <?php echo (!isset($product['for_me']) || $product['for_me'] == 0) ? 'required' : ''; ?>>
                                            <option value="">اختر البائع</option>
                                            <?php foreach ($sellers as $seller) { ?>
                                                <?php
                                                // تحديد معرف البائع
                                                $sellerId = (string) $seller['_id'];
                                                $isSelected = false;
                                                
                                                // فحص ما إذا كان المنتج مخصص لبائع وليس للمدير
                                                if (isset($product['for_me']) && $product['for_me'] == 0 && isset($product['owner'])) {
                                                    // التعامل مع التنسيقات المختلفة للـ owner
                                                    $ownerId = '';
                                                    
                                                    if ($product['owner'] instanceof MongoDB\BSON\ObjectId) {
                                                        // ObjectId مباشرة
                                                        $ownerId = (string) $product['owner'];
                                                    } elseif (is_object($product['owner']) && isset($product['owner']['_id'])) {
                                                        // BSONDocument يحتوي على _id
                                                        $ownerId = (string) $product['owner']['_id'];
                                                    } elseif (is_array($product['owner']) && isset($product['owner']['_id'])) {
                                                        // مصفوفة تحتوي على _id
                                                        $ownerId = (string) $product['owner']['_id'];
                                                    } else {
                                                        // أي تنسيق آخر - محاولة تحويل مباشر
                                                        $ownerId = (string) $product['owner'];
                                                    }
                                                    
                                                    $isSelected = (!empty($ownerId) && $ownerId === $sellerId);
                                                }
                                                ?>
                                                <option value="<?php echo $sellerId; ?>" <?php echo $isSelected ? 'selected' : ''; ?>>
                                                    <?php echo $seller['name']; ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card mt-4">
                            <div class="card-header">
                                <i class="bi bi-file-text"></i> الوصف
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="descriptionAr" class="form-label">الوصف بالعربي <span
                                            class="text-danger">*</span></label>
                                    <textarea class="tinymce" id="descriptionAr" name="descriptionAr" rows="5"
                                        required><?php echo htmlspecialchars($product['description']['AR'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="descriptionEn" class="form-label">الوصف بالانجليزي <span
                                            class="text-danger">*</span></label>
                                    <textarea class="tinymce" id="descriptionEn" name="descriptionEn" rows="5"
                                        required><?php echo htmlspecialchars($product['description']['EN'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <i class="bi bi-toggle-on"></i> الحالة
                            </div>
                            <div class="card-body">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="statusSwitch" name="status"
                                        value="1" <?php echo ($product['status'] == 1) ? 'checked' : ''; ?>
                                        onchange="toggleStatusLabel()">
                                    <label class="form-check-label" for="statusSwitch"
                                        id="statusLabel"><?php echo ($product['status'] == 1) ? 'نشط' : 'غير نشط'; ?></label>
                                </div>
                            </div>
                        </div>

                        <div class="card mt-4">
                            <div class="card-header">
                                <i class="bi bi-percent"></i> الخصم
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="offer_type" class="form-label">نوع الخصم</label>
                                    <select class="form-select" id="offer_type" name="offer_type">
                                        <option value="">لا يوجد خصم</option>
                                        <option value="percent" <?php echo (isset($product['discount']) && $product['discount']['type'] == 'percent') ? 'selected' : ''; ?>>نسبة
                                        </option>
                                        <option value="value" <?php echo (isset($product['discount']) && $product['discount']['type'] == 'value') ? 'selected' : ''; ?>>قيمة
                                        </option>
                                    </select>
                                </div>

                                <div id="percentageDiscount" class="mb-3"
                                    style="<?php echo (!isset($product['discount']) || $product['discount']['type'] != 'percent') ? 'display: none;' : ''; ?>">
                                    <label for="offer_percentage" class="form-label">النسبة (%)</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control" id="offer_percentage"
                                            name="offer_percentage" min="0" max="100" step="0.01"
                                            value="<?php echo (isset($product['discount']) && $product['discount']['type'] == 'percent') ? $product['discount']['value'] : ''; ?>">
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>

                                <div id="valueDiscount" class="mb-3"
                                    style="<?php echo (!isset($product['discount']) || $product['discount']['type'] != 'value') ? 'display: none;' : ''; ?>">
                                    <label for="offer_value" class="form-label">القيمة</label>
                                    <input type="number" class="form-control" id="offer_value" name="offer_value"
                                        min="0" step="0.01"
                                        value="<?php echo (isset($product['discount']) && $product['discount']['type'] == 'value') ? $product['discount']['value'] : ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="card mt-4">
                            <div class="card-header">
                                <i class="bi bi-shield-check"></i> الضمان
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="guarantee" class="form-label">الضمان</label>
                                    <select class="form-select" id="guarantee" name="guarantee">
                                        <option value="">اختر الضمان</option>
                                        <?php foreach ($guarantees as $guarantee) { ?>
                                            <option value="<?php echo $guarantee['_id']; ?>" <?php echo (isset($product['guarantee']) && $guarantee['_id'] == $product['guarantee']) ? 'selected' : ''; ?>>
                                                <?php echo $guarantee['title']['AR']; ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="card mt-4">
                            <div class="card-header">
                                <i class="bi bi-tags"></i> البادج والأيقونات
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="badge_up" class="form-label">البادج الأعلى</label>
                                    <select class="form-select" id="badge_up" name="badge_up">
                                        <option value="">اختر بادج</option>
                                        <?php foreach ($badges_up as $badge) {
                                            $isSelected = isset($product['badge_up']) && (string) $badge['_id'] == (string) $product['badge_up'];
                                            ?>
                                            <option value="<?php echo $badge['_id']; ?>" <?php echo $isSelected ? 'selected' : ''; ?>>
                                                <?php echo $badge['title']['AR']; ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="badges_down" class="form-label">البادج الأسفل</label>
                                    <select class="form-select" id="badges_down" name="badges_down[]" multiple>
                                        <?php
                                        $selectedBadgeDown = [];

                                        if (isset($product['badges_down']) && !empty($product['badges_down'])) {
                                            foreach ($product['badges_down'] as $badge) {
                                                if (is_array($badge) && isset($badge['$oid'])) {
                                                    $selectedBadgeDown[] = $badge['$oid'];
                                                } elseif (is_object($badge)) {
                                                    $selectedBadgeDown[] = (string) $badge;
                                                } elseif (is_string($badge)) {
                                                    $selectedBadgeDown[] = $badge;
                                                }
                                            }
                                        }

                                        foreach ($badges_down as $badge) {
                                            $badgeId = (string) $badge['_id'];
                                            $selected = in_array($badgeId, $selectedBadgeDown) ? 'selected' : '';
                                            ?>
                                            <option value="<?php echo $badgeId; ?>" <?php echo $selected; ?>>
                                                <?php
                                                if (isset($badge['image']) && !empty($badge['image'])) {
                                                    echo '[' . $badge['title']['AR'] . ']';
                                                } else {
                                                    echo $badge['title']['AR'];
                                                }
                                                ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="icons" class="form-label">الأيقونات</label>
                                    <select class="form-select" id="icons" name="icons[]" multiple>
                                        <?php
                                        $selectedIcons = [];

                                        if (isset($product['icons']) && !empty($product['icons'])) {
                                            foreach ($product['icons'] as $icon) {
                                                if ($icon instanceof MongoDB\BSON\ObjectId) {
                                                    $selectedIcons[] = (string) $icon;
                                                } elseif (is_array($icon) && isset($icon['$oid'])) {
                                                    $selectedIcons[] = $icon['$oid'];
                                                } elseif (is_string($icon)) {
                                                    $selectedIcons[] = $icon;
                                                }
                                            }
                                        }

                                        foreach ($icons as $icon) {
                                            $iconId = (string) $icon['_id'];
                                            $selected = in_array($iconId, $selectedIcons) ? 'selected' : '';
                                            ?>
                                            <option value="<?php echo $iconId; ?>" data-id="<?php echo $iconId; ?>" <?php echo $selected; ?>>
                                                <?php echo htmlspecialchars($icon['title']['AR']); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="images" role="tabpanel" aria-labelledby="images-tab">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <i class="bi bi-image"></i> الصورة الرئيسية
                            </div>
                            <div class="card-body">
                                <div class="main-image-upload">
                                    <div class="upload-area" id="mainImageUpload">
                                        <i class="bi bi-cloud-arrow-up"></i>
                                        <p>اسحب وأفلت أو انقر لتحميل الصورة الرئيسية</p>
                                    </div>
                                    <input type="file" name="main_image" id="mainImageInput" class="d-none"
                                        accept="image/*" onchange="previewMainImage(this)">
                                </div>

                                <div class="main-image-preview mt-3" id="mainImageContainer">
                                    <?php if (isset($product['main_image']) && !empty($product['main_image'])) { ?>
                                        <div class="image-preview">
                                            <img id="mainImageThumb"
                                                src="<?php echo '../images/' . $product['main_image']; ?>"
                                                alt="الصورة الرئيسية">
                                            <button type="button" class="remove-image" onclick="removeMainImage()">
                                                ✖
                                            </button>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <i class="bi bi-images"></i> صور إضافية
                            </div>
                            <div class="card-body">
                                <div class="additional-images-upload">
                                    <div class="upload-area" id="additionalImagesUpload">
                                        <i class="bi bi-cloud-arrow-up"></i>
                                        <p>اسحب وأفلت أو انقر لتحميل صور إضافية</p>
                                    </div>
                                    <input type="file" name="imgs[]" id="additionalImagesInput" class="d-none"
                                        accept="image/*" multiple onchange="previewAdditionalImages(this)">
                                </div>

                                <div class="form-check mt-3">
                                    <input class="form-check-input" type="checkbox" id="replaceAllImages"
                                        name="replace_all_images" value="1" onchange="updateReplaceImagesHelp()">
                                    <label class="form-check-label" for="replaceAllImages">
                                        استبدال جميع الصور القديمة بالصور الجديدة فقط
                                    </label>
                                    <small id="replaceImagesHelp" class="form-text text-muted d-block">
                                        عند تحديد هذا الخيار، سيتم حذف جميع الصور القديمة واستبدالها بالصور الجديدة
                                        فقط.
                                    </small>
                                </div>

                                <div class="image-preview-container" id="additionalImagesContainer">
                                    <?php if (!empty($existingImages)) {
                                        foreach ($existingImages as $index => $image) { ?>
                                            <div class="image-preview">
                                                <img src="<?php echo '../images/' . $image; ?>" alt="صورة المنتج">
                                                <button type="button" class="remove-image"
                                                    onclick="removeAdditionalImage(this)">
                                                    ✖
                                                </button>
                                                <input type="hidden" name="existing_images[]" value="<?php echo $image; ?>">
                                            </div>
                                        <?php }
                                    } ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="variants" role="tabpanel" aria-labelledby="variants-tab">
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="bi bi-plus-circle"></i> إضافة متغير جديد
                    </div>
                    <div class="card-body">
                        <div id="attributes_container">
                            <div class="alert alert-info">
                                يرجى اختيار الخصائص والقيم لإنشاء متغير جديد
                            </div>
                        </div>
                        <button type="button" class="btn btn-primary mt-3" id="add_variant">
                            <i class="bi bi-plus-lg"></i> إضافة متغير جديد
                        </button>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <i class="bi bi-grid-3x3-gap"></i> متغيرات المنتج
                        </div>
                        <div>
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="generateAllMissingSKUs()">
                                <i class="bi bi-arrow-clockwise"></i> توليد جميع الـ SKU المفقودة
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info mb-3" id="skuStatusInfo" style="display: none;">
                            <div class="row">
                                <div class="col-md-6">
                                    <strong>إحصائية SKU:</strong>
                                    <span id="skuStats"></span>
                                </div>
                                <div class="col-md-6 text-end">
                                    <button type="button" class="btn btn-success btn-sm" onclick="refreshSKUStats()" title="تحديث الإحصائية">
                                        <i class="bi bi-arrow-clockwise"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div id="variantsContainer">
                            <?php if (isset($product['variants']) && !empty($product['variants'])) {
                                foreach ($product['variants'] as $index => $variant) {
                                    $stockClass = 'stock-low';
                                    if ($variant['stock'] > 10) {
                                        $stockClass = 'stock-high';
                                    } elseif ($variant['stock'] > 0) {
                                        $stockClass = 'stock-medium';
                                    }
                                    $isFirstVariant = $index === 0;
                                    ?>
                                    <div class="variant-card" data-variant-id="<?php echo $variant['_id']; ?>">
                                        <div class="card-header">
                                            <h5 class="mb-0">
                                                <?php echo $isFirstVariant ? 'المعلومات الأساسية' : 'متغير #' . $index; ?></h5>
                                            <div class="d-flex align-items-center gap-2">
                                                <?php if ($variant['stock'] > 10) { ?>
                                                    <span class="badge bg-success">متوفر</span>
                                                <?php } elseif ($variant['stock'] > 0) { ?>
                                                    <span class="badge bg-warning text-dark">مخزون منخفض</span>
                                                <?php } else { ?>
                                                    <span class="badge bg-danger">غير متوفر</span>
                                                <?php } ?>
                                                
                                                <?php if (!$isFirstVariant) { ?>
                                                    <button type="button" class="btn btn-danger btn-sm" onclick="removeVariant(this)" title="حذف المتغير">
                                                        🗑️
                                                    </button>
                                                <?php } ?>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <?php if (isset($variant['attributes']) && !empty($variant['attributes'])) { ?>
                                                <div class="variant-attributes">
                                                    <?php foreach ($variant['attributes'] as $attr) {
                                                        $attribute = getAttribute($mongoDBConnection, $attr['attribute']);
                                                        $value = getAttributeValue($mongoDBConnection, $attr['value']);
                                                        ?>
                                                        <span class="variant-attribute">
                                                            <?php echo $attribute['name']['AR'] . ': ' . $value['name']['AR']; ?>
                                                        </span>
                                                        <input type="hidden"
                                                            name="variants[<?php echo $variant['_id']; ?>][attributes][][attribute]"
                                                            value="<?php echo $attr['attribute']; ?>">
                                                        <input type="hidden"
                                                            name="variants[<?php echo $variant['_id']; ?>][attributes][][value]"
                                                            value="<?php echo $attr['value']; ?>">
                                                    <?php } ?>
                                                </div>
                                            <?php } ?>

                                            <!-- حقل SKU للمتغير -->
                                            <div class="sku-field-container">
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <label class="form-label">
                                                            <i class="bi bi-upc-scan me-1"></i>
                                                            رمز المتغير (SKU)
                                                        </label>
                                                        <div class="input-group sku-input-group">
                                                            <input type="text" class="form-control" 
                                                                name="variants[<?php echo $variant['_id']; ?>][sku]"
                                                                id="variant_sku_<?php echo $variant['_id']; ?>"
                                                                value="<?php echo isset($variant['sku']) ? $variant['sku'] : ''; ?>" 
                                                                placeholder="سيتم توليده تلقائياً إذا تُرك فارغاً">
                                                            <div class="input-group-append">
                                                                <button type="button" class="btn btn-outline-secondary" 
                                                                    onclick="generateVariantSKU('<?php echo $variant['_id']; ?>')" 
                                                                    title="توليد رمز تلقائي">
                                                                    <i class="bi bi-arrow-clockwise"></i>
                                                                </button>
                                                            </div>
                                                        </div>
                                                        <?php if (!isset($variant['sku']) || empty($variant['sku'])) { ?>
                                                            <small class="sku-missing-warning">
                                                                <i class="bi bi-exclamation-triangle me-1"></i>
                                                                هذا المتغير لا يملك رمز SKU - انقر على زر التوليد لإنشاء رمز
                                                            </small>
                                                        <?php } else { ?>
                                                            <small class="form-text text-success">
                                                                <i class="bi bi-check-circle me-1"></i>
                                                                رمز SKU محفوظ
                                                            </small>
                                                        <?php } ?>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="row mb-3">
                                                <div class="col-md-3">
                                                    <label class="form-label">السعر</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">$</span>
                                                        <input type="number" class="form-control"
                                                            name="variants[<?php echo $variant['_id']; ?>][price]"
                                                            value="<?php echo $variant['price']; ?>" step="0.01" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">سعر التكلفة</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">$</span>
                                                        <input type="number" class="form-control"
                                                            name="variants[<?php echo $variant['_id']; ?>][cost_price]"
                                                            value="<?php echo $variant['cost_price']; ?>" step="0.01" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">المخزون</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">
                                                            <span class="stock-indicator <?php echo $stockClass; ?>"></span>
                                                        </span>
                                                        <input type="number" class="form-control stock-input"
                                                            name="variants[<?php echo $variant['_id']; ?>][stock]"
                                                            value="<?php echo $variant['stock']; ?>" min="0" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">الوزن (كجم)</label>
                                                    <input type="number" class="form-control"
                                                        name="variants[<?php echo $variant['_id']; ?>][weight]"
                                                        value="<?php echo $variant['weight']; ?>" step="0.01" min="0" required>
                                                </div>
                                            </div>

                                            <?php if (!$isFirstVariant) { ?>
                                                <div class="mb-3">
                                                    <label class="form-label">صور المتغير</label>
                                                    <div class="variant-images-container mt-3"
                                                        id="variant-images-<?php echo $variant['_id']; ?>">
                                                        <?php
                                                        $images = [];
                                                        if (isset($variant['images'])) {
                                                            $images = is_array($variant['images']) ? $variant['images'] : iterator_to_array($variant['images']);
                                                        }
                                                        if (count($images) > 0) {
                                                            foreach ($images as $img) {
                                                                ?>
                                                                <div class="variant-image">
                                                                    <img src="<?php echo '../images/' . $img; ?>" alt="صورة المتغير">
                                                                    <button type="button" class="remove-image" onclick="removeVariantImage(this)">
                                                                        ✖
                                                                    </button>
                                                                    <input type="hidden" name="variants[<?php echo $variant['_id']; ?>][images][]" value="<?php echo $img; ?>">
                                                                </div>
                                                                <?php
                                                            }
                                                        }
                                                        ?>
                                                    </div>
                                                    <label class="form-label mt-2">إضافة صور جديدة للمتغير</label>
                                                    <input type="file" name="variants[<?php echo $variant['_id']; ?>][new_images][]" multiple accept="image/*" class="form-control">
                                                </div>
                                            <?php } ?>
                                        </div>
                                    </div>
                                <?php }
                            } ?>
                        </div>

                        <?php if (!isset($product['variants']) || empty($product['variants'])) { ?>
                            <div class="alert alert-info" id="no-variants-message">
                                لا توجد متغيرات لهذا المنتج. يمكنك إضافة متغيرات جديدة باستخدام الزر أعلاه.
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="details" role="tabpanel" aria-labelledby="details-tab">
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-list-check"></i> تفاصيل المنتج
                    </div>
                    <div class="card-body">
                        <div id="detailsContainer">
                            <?php
                            if (isset($product['detailProduct']) && !empty($product['detailProduct'])) {
                                foreach ($product['detailProduct'] as $index => $detail) {
                                    $detailObj = null;
                                    $valueObj = null;

                                    if (isset($detail['key'])) {
                                        $detailId = $detail['key'] instanceof MongoDB\BSON\ObjectId ? $detail['key']->__toString() : (string) $detail['key'];

                                        $detailObj = DetailProduct::getDetailProductByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($detailId)])[0];
                                    }

                                    if (isset($detail['value'])) {
                                        $valueId = $detail['value'] instanceof MongoDB\BSON\ObjectId ? $detail['value']->__toString() : (string) $detail['value'];
                                        $valueObj = DetailProductValues::getDetailProductValuesByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($valueId)])[0];
                                    }

                                    $detailName = isset($detailObj->name->AR) ? $detailObj->name->AR : 'غير معروف';
                                    $valueName = isset($valueObj->name->AR) ? $valueObj->name->AR : 'غير معروف';
                                    ?>
                                    <div class="row mb-3 detail-row" data-detail-index="<?php echo $index; ?>">
                                        <div class="col-md-5">
                                            <label class="form-label">التفصيل</label>
                                            <input type="text" class="form-control" value="<?php echo $detailName; ?>" readonly>
                                            <input type="hidden" name="details[<?php echo $index; ?>][key]"
                                                value="<?php echo $detailId; ?>">
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label">القيمة</label>
                                            <input type="text" class="form-control" value="<?php echo $valueName; ?>" readonly>
                                            <input type="hidden" name="details[<?php echo $index; ?>][value]"
                                                value="<?php echo $valueId; ?>">
                                        </div>
                                        <div class="col-md-2 d-flex align-items-end">
                                            <button type="button" class="btn btn-danger btn-sm"
                                                onclick="removeDetailField(this)">
                                                <i class="bi bi-trash"></i> حذف
                                            </button>
                                        </div>
                                    </div>
                                <?php }
                            } ?>
                        </div>

                        <button type="button" class="btn btn-primary mt-3" onclick="addNewDetail()">
                            <i class="bi bi-plus-lg"></i> إضافة تفصيل جديد
                        </button>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="seo" role="tabpanel" aria-labelledby="seo-tab">
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-search"></i> معلومات تحسين محركات البحث (SEO)
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="seo_title" class="form-label">عنوان السيو</label>
                            <input type="text" class="form-control" id="seo_title" name="seo_title"
                                value="<?php echo isset($product['seo']['title']) ? $product['seo']['title'] : ''; ?>"
                                maxlength="60">
                            <small class="form-text text-muted">الطول الموصى به: 50-60 حرف</small>
                        </div>

                        <div class="mb-3">
                            <label for="seo_description" class="form-label">وصف السيو</label>
                            <textarea class="form-control" id="seo_description" name="seo_description" rows="3"
                                maxlength="160"><?php echo isset($product['seo']['description']) ? $product['seo']['description'] : ''; ?></textarea>
                            <small class="form-text text-muted">الطول الموصى به: 150-160 حرف</small>
                        </div>

                        <div class="mb-3">
                            <label for="seo_keywords" class="form-label">الكلمات المفتاحية</label>
                            <input type="text" class="form-control" id="seo_keywords" name="seo_keywords"
                                value="<?php echo isset($product['seo']['keywords']) ? $product['seo']['keywords'] : ''; ?>">
                            <small class="form-text text-muted">افصل بين الكلمات المفتاحية بفواصل</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">صورة السيو</label>
                            <div class="upload-area" id="seoImageUpload">
                                <i class="bi bi-cloud-arrow-up"></i>
                                <p>اسحب وأفلت أو انقر لتحميل صورة السيو</p>
                            </div>
                            <input type="file" name="seo_img" id="seoImageInput" class="d-none" accept="image/*"
                                onchange="previewSeoImage(this)">

                            <div id="seoImagePreview" class="mt-3">
                                <?php if (isset($product['seo']['seo_img']) && !empty($product['seo']['seo_img'])) { ?>
                                    <div class="image-preview">
                                        <img id="seoImageThumb"
                                            src="<?php echo '../images/' . $product['seo']['seo_img']; ?>" alt="صورة SEO">
                                        <button type="button" class="remove-image" onclick="removeSeoImage()">
                                            ✖
                                        </button>
                                    </div>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="sticky-actions">
            <a href="index.php?cmd=products" class="btn btn-outline-secondary">إلغاء</a>
            <button type="submit" class="btn btn-primary" name="edit"
                value="<?php echo $product['_id']->__toString(); ?>">حفظ التغييرات</button>
        </div>
    </form>
</div>

<template id="detailRowTemplate">
    <div class="row mb-3 detail-row" data-detail-index="__INDEX__">
        <div class="col-md-5">
            <label class="form-label">التفصيل</label>
            <select class="form-select detail-key-select" name="new_details[__INDEX__][key]"
                onchange="loadDetailValues(this, __INDEX__)">
                <option value="">اختر تفصيل</option>
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label">القيمة</label>
            <select class="form-select detail-value-select" name="new_details[__INDEX__][value]">
                <option value="">اختر قيمة</option>
            </select>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="button" class="btn btn-danger btn-sm" onclick="removeDetailField(this)">
                <i class="bi bi-trash"></i> حذف
            </button>
        </div>
    </div>
</template>

<!-- First, load jQuery -->
<!-- <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> -->

<!-- Then Bootstrap Bundle with Popper -->
<!-- <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script> -->

<!-- Then load Select2 -->
<!-- <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script> -->

<!-- Load Summernote dependencies -->
<!-- <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.0/dist/umd/popper.min.js"></script> -->
<!-- <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.min.js"></script> -->

<!-- Finally load Summernote -->
<!-- <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet"> -->
<!-- <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script> -->

<!-- Your custom scripts go here -->
<script>
    $(document).ready(function () {
        // تهيئة Select2 للقوائم المتعددة
        $("#badges_down, #icons").select2({
            dir: "rtl",
            width: '100%',
            placeholder: "اختر الخيارات",
            allowClear: true,
            closeOnSelect: false
        });

        $("#statusSwitch").on("change", function () {
            $("#statusLabel").text(this.checked ? "نشط" : "غير نشط");
        });

        $("input[name='for_me']").on("change", function () {
            toggleSellerField();
        });

        $("#offer_type").on("change", function () {
            const selectedType = $(this).val();
            $("#percentageDiscount, #valueDiscount").hide();

            if (selectedType === "percent") {
                $("#percentageDiscount").show();
                $("#offer_value").val("");
            } else if (selectedType === "value") {
                $("#valueDiscount").show();
                $("#offer_percentage").val("");
            } else {
                $("#offer_percentage").val("");
                $("#offer_value").val("");
            }
        });

        $("#descriptionAr, #descriptionEn").on("input", function () {
            const maxLength = 500;
            const currentLength = $(this).val().length;
            const remaining = maxLength - currentLength;

            if (this.id === "descriptionAr") {
                $("#charCountAr").text(remaining);
            } else {
                $("#charCountEn").text(remaining);
            }
        });

        const descAr = $("#descriptionAr").val().length;
        const descEn = $("#descriptionEn").val().length;
        $("#charCountAr").text(500 - descAr);
        $("#charCountEn").text(500 - descEn);

        $(document).on("input", ".stock-input", function () {
            updateStockIndicator(this);
        });

        $("#mainImageUpload").on("click", function () {
            $("#mainImageInput").click();
        });

        $("#additionalImagesUpload").on("click", function () {
            $("#additionalImagesInput").click();
        });

        $("#seoImageUpload").on("click", function () {
            $("#seoImageInput").click();
        });

        $(".variant-upload").on("click", function () {
            const variantId = $(this).data("variant-id");
            $(this).siblings("input[type='file']").click();
        });

        $("#replaceAllImages").on("change", function () {
            updateReplaceImagesHelp();
        });

        $(".stock-input").each(function () {
            updateStockIndicator(this);
        });

        loadProductDetails();

        let attributesLoaded = false;
        $("#add_variant").on("click", function () {
            if (!attributesLoaded) {
                // Show loading message in the attributes container
                $('#attributes_container').html('<div class="alert alert-info">جاري تحميل الخصائص...</div>');

                // Load attributes via AJAX
                var categoryId = '<?php echo isset($product['category']) ? $product['category'] : ""; ?>';
                if (!categoryId) {
                    $('#attributes_container').html('<div class="alert alert-danger">لا يوجد صنف محدد</div>');
                    return;
                }

                $.ajax({
                    url: './modules/ajax/attributes/ajax_attributes.php',
                    type: 'GET',
                    data: { categoryId: categoryId },
                    dataType: 'json',
                    success: function (data) {
                        attributesLoaded = true;
                        displayAttributes(data);
                    },
                    error: function (xhr, status, error) {
                        console.error('Error fetching attributes:', error);
                        $('#attributes_container').html('<div class="alert alert-danger">حدث خطأ أثناء تحميل الخصائص</div>');
                    }
                });
            } else {
                addNewVariant();
            }
        });

        $(document).on("click", ".remove-variant-btn", function () {
            removeVariant(this);
        });
    });

    function toggleSellerField() {
        const forMe = $("#for_me_1").is(":checked");
        const sellerContainer = $("#sellerContainer");
        const sellerSelect = $("#seller_id");

        if (forMe) {
            sellerContainer.hide();
            sellerSelect.prop("required", false);
            sellerSelect.val(""); // مسح القيمة المحددة
        } else {
            sellerContainer.show();
            sellerSelect.prop("required", true);
        }
    }

    function toggleStatusLabel() {
        const statusSwitch = document.getElementById('statusSwitch');
        const statusLabel = document.getElementById('statusLabel');
        if (statusSwitch && statusLabel) {
            statusLabel.textContent = statusSwitch.checked ? 'نشط' : 'غير نشط';
        }
    }

    function updateStockIndicator(input) {
        const value = parseInt($(input).val());
        const indicator = $(input).closest(".input-group").find(".stock-indicator");

        if (value <= 0) {
            indicator.removeClass("stock-high stock-medium").addClass("stock-low");
        } else if (value <= 10) {
            indicator.removeClass("stock-high stock-low").addClass("stock-medium");
        } else {
            indicator.removeClass("stock-medium stock-low").addClass("stock-high");
        }
    }

    function previewMainImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();

            reader.onload = function (e) {
                const container = $("#mainImageContainer");
                container.html(`
                        <div class="image-preview">
                            <img id="mainImageThumb" src="${e.target.result}" alt="الصورة الرئيسية">
                                                                    <button type="button" class="remove-image" onclick="removeMainImage()">
                                            ✖
                                        </button>
                        </div>
                    `);

                $(".profile-cover-img").css("background-image", `url(${e.target.result})`);
            };

            reader.readAsDataURL(input.files[0]);
        }
    }

    function previewAdditionalImages(input) {
        if (input.files && input.files.length > 0) {
            const container = $("#additionalImagesContainer");
            const replaceAll = $("#replaceAllImages").is(":checked");

            if (replaceAll) {
                container.empty();
            }

            for (let i = 0; i < input.files.length; i++) {
                const file = input.files[i];
                const reader = new FileReader();

                reader.onload = function (e) {
                    const preview = `
                            <div class="image-preview">
                                <img src="${e.target.result}" alt="صورة المنتج">
                                                                            <button type="button" class="remove-image" onclick="removeAdditionalImage(this)">
                                                ✖
                                            </button>
                                <input type="hidden" name="new_images[]" value="${file.name}">
                            </div>
                        `;

                    container.append(preview);
                };

                reader.readAsDataURL(file);
            }
        }
    }

    function previewVariantImages(input, variantId) {
        if (input.files && input.files.length > 0) {
            const container = $(`#variant-images-${variantId}`);

            for (let i = 0; i < input.files.length; i++) {
                const file = input.files[i];
                const reader = new FileReader();

                reader.onload = function (e) {
                    const preview = `
                            <div class="variant-image">
                                <img src="${e.target.result}" alt="صورة المتغير">
                                <button type="button" class="remove-btn" onclick="removeVariantImage(this)">
                                    <i class="bi bi-x"></i>
                                </button>
                                <input type="hidden" name="variants[${variantId}][new_images][]" value="${file.name}">
                            </div>
                        `;

                    container.append(preview);
                };

                reader.readAsDataURL(file);
            }
        }
    }
    function previewSeoImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();

            reader.onload = function (e) {
                const container = $("#seoImagePreview");
                container.html(`
                        <div class="image-preview">
                            <img id="seoImageThumb" src="${e.target.result}" alt="صورة SEO">
                                                                    <button type="button" class="remove-image" onclick="removeSeoImage()">
                                            ✖
                                        </button>
                        </div>
                    `);
            };

            reader.readAsDataURL(input.files[0]);
        }
    }

    function removeMainImage() {
        $("#mainImageContainer").empty();
        $("#mainImageInput").val("");
        $(".profile-cover-img").css("background-image", "");
    }

    function removeAdditionalImage(button) {
        $(button).closest(".image-preview").remove();
    }

    function removeVariantImage(button) {
        if (confirm('هل أنت متأكد من حذف هذه الصورة؟')) {
            const imageDiv = $(button).closest('.variant-image');
            
            // إضافة تأثير بصري للحذف
            imageDiv.addClass('removing').fadeOut(300, function() {
                $(this).remove();
            });
        }
    }

    function removeSeoImage() {
        $("#seoImagePreview").empty();
        $("#seoImageInput").val("");
    }

    function updateReplaceImagesHelp() {
        const checkbox = document.getElementById('replaceAllImages');
        const helpText = document.getElementById('replaceImagesHelp');

        if (checkbox && helpText) {
            if (checkbox.checked) {
                helpText.innerHTML = '<strong class="text-danger">تنبيه:</strong> سيتم حذف جميع الصور القديمة واستبدالها بالصور الجديدة فقط.';
            } else {
                helpText.innerHTML = 'سيتم الاحتفاظ بالصور القديمة وإضافة الصور الجديدة إليها.';
            }
        }
    }

    var productDetails = [];
    var newDetailIndex = <?php echo isset($product['detailProduct']) ? count($product['detailProduct']) : 0; ?>;
    var newVariantIndex = 0;

    function loadProductDetails() {
        var categoryId = '<?php echo isset($product['category']) ? $product['category'] : ""; ?>';
        if (!categoryId) return;

        fetch('./modules/ajax/products/ajax_product_details.php?categoryId=' + categoryId)
            .then(function (response) { return response.json(); })
            .then(function (data) {
                productDetails = data;
                prepareNewDetailTemplate();
            })
            .catch(function (error) { console.error('Error fetching product details:', error); });
    }

    function prepareNewDetailTemplate() {
        if (productDetails.length === 0) return;

        const detailTemplate = document.getElementById('detailRowTemplate');
        if (!detailTemplate) return;

        const detailSelect = detailTemplate.content.querySelector('.detail-key-select');
        if (!detailSelect) return;

        detailSelect.innerHTML = '<option value="">اختر تفصيل</option>';

        productDetails.forEach(detail => {
            const option = document.createElement('option');
            option.value = detail._id.$oid;
            option.textContent = detail.name.AR;
            option.dataset.values = JSON.stringify(detail.values);
            detailSelect.appendChild(option);
        });
    }

    function addNewDetail() {
        if (productDetails.length === 0) {
            loadProductDetails();
            alert('جاري تحميل تفاصيل المنتج، يرجى المحاولة مرة أخرى بعد لحظات');
            return;
        }

        const container = document.getElementById('detailsContainer');
        if (!container) return;

        const template = document.getElementById('detailRowTemplate');
        if (!template) return;

        const templateHtml = template.innerHTML || template.content.innerHTML;
        const newDetail = templateHtml.replace(/__INDEX__/g, newDetailIndex);

        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = newDetail;

        const detailSelect = tempDiv.querySelector('.detail-key-select');
        if (detailSelect) {
            detailSelect.innerHTML = '<option value="">اختر تفصيل</option>';

            productDetails.forEach(detail => {
                const option = document.createElement('option');
                option.value = detail._id.$oid;
                option.textContent = detail.name.AR;
                option.dataset.values = JSON.stringify(detail.values);
                detailSelect.appendChild(option);
            });
        }

        container.appendChild(tempDiv.firstElementChild);

        $(container).find('.detail-key-select, .detail-value-select').last().select2({
            dir: "rtl",
            width: '100%'
        });

        newDetailIndex++;
    }

    function loadDetailValues(selectElement, index) {
        if (!selectElement) return;

        const selectedOption = selectElement.options[selectElement.selectedIndex];
        if (!selectedOption || !selectedOption.value) return;

        const values = JSON.parse(selectedOption.dataset.values || '[]');
        const valueSelect = selectElement.closest('.detail-row').querySelector('.detail-value-select');
        if (!valueSelect) return;

        valueSelect.innerHTML = '<option value="">اختر قيمة</option>';

        values.forEach(value => {
            const option = document.createElement('option');
            option.value = value._id.$oid;
            option.textContent = value.name.AR;
            valueSelect.appendChild(option);
        });

        $(valueSelect).select2({
            dir: "rtl",
            width: '100%'
        });
    }

    function removeDetailField(button) {
        if (!button) return;
        const detailGroup = button.closest('.detail-row');
        if (detailGroup) {
            detailGroup.remove();
        }
    }

    function fetchAttributes() {
        var categoryId = '<?php echo isset($product['category']) ? $product['category'] : ""; ?>';
        if (!categoryId) {
            console.error('لا يوجد صنف محدد');
            return;
        }

        $('#attributes_container').html('<div class="alert alert-info">جاري تحميل الخصائص...</div>');

        $.ajax({
            url: './modules/ajax/attributes/ajax_attributes.php',
            type: 'GET',
            data: { categoryId: categoryId },
            dataType: 'json',
            success: function (data) {
                displayAttributes(data);
            },
            error: function (xhr, status, error) {
                console.error('Error fetching attributes:', error);
                $('#attributes_container').html('<div class="alert alert-danger">حدث خطأ أثناء تحميل الخصائص</div>');
            }
        });
    }

    function displayAttributes(attributes) {
        const container = $('#attributes_container');
        container.empty();

        if (!attributes || attributes.length === 0) {
            container.append('<div class="alert alert-info">لا توجد خصائص متاحة لهذا الصنف</div>');
            return;
        }

        attributes.forEach(attribute => {
            const values = Array.isArray(attribute.values) ? attribute.values : [];

            const attributeElement = `
            <div class="form-group row mb-3">
                <label class="col-form-label col-sm-2">${attribute.name.AR}</label>
                <div class="col-sm-10">
                    <select class="form-select attribute-input" 
                            data-attribute-id="${attribute._id.$oid}" 
                            data-attribute-name="${attribute.name.AR}">
                        <option value="">اختر قيمة</option>
                        ${values.map(value => `
                            <option value="${value._id.$oid}" 
                                    data-value-name="${value.name.AR}">${value.name.AR}</option>
                        `).join('')}
                    </select>
                </div>
            </div>
        `;
            container.append(attributeElement);
        });

        $('.attribute-input').select2({
            dir: "rtl",
            width: '100%',
            placeholder: "اختر قيمة"
        });
    }

    function addNewVariant() {
        const variant = {
            _id: 'new_' + newVariantIndex,
            attributes: [],
            price: 0,
            cost_price: 0,
            stock: 0,
            weight: 0
        };

        $('.attribute-input').each(function () {
            const select = $(this);
            const selectedOption = select.find('option:selected');

            if (selectedOption.val()) {
                variant.attributes.push({
                    attribute: select.data('attribute-id'),
                    value: selectedOption.val(),
                    attribute_name: select.data('attribute-name'),
                    value_name: selectedOption.data('value-name')
                });
            }
        });

        if (variant.attributes.length === 0) {
            alert('يرجى اختيار خاصية واحدة على الأقل للمتغير');
            return;
        }

        displayVariant(variant);

        // توليد SKU تلقائياً للمتغير الجديد
        setTimeout(() => {
            updateNewVariantSKU(variant._id, variant.attributes);
            // تحديث الإحصائية
            refreshSKUStats();
        }, 100);

        $('.attribute-input').val('').trigger('change');

        newVariantIndex++;

        $('#no-variants-message').hide();
    }

    function displayVariant(variant) {
        const variantId = variant._id;
        const variantsContainer = $('#variantsContainer');
        const variantCount = variantsContainer.children('.variant-card').length;
        const isFirstVariant = variantCount === 0;
        const variantNumber = variantCount > 0 ? variantCount : '';

        let attributesHTML = '';
        let attributesInputs = '';

        variant.attributes.forEach(attr => {
            attributesHTML += `
                <span class="variant-attribute">
                    ${attr.attribute_name}: ${attr.value_name}
                </span>
            `;

            attributesInputs += `
                <input type="hidden" name="variants[${variantId}][attributes][][attribute]" value="${attr.attribute}">
                <input type="hidden" name="variants[${variantId}][attributes][][value]" value="${attr.value}">
            `;
        });

        const variantCard = `
            <div class="variant-card" data-variant-id="${variantId}">
                <div class="card-header">
                    <h5 class="mb-0">${isFirstVariant ? 'المعلومات الأساسية' : 'متغير #' + variantNumber}</h5>
                    <div>
                        <span class="badge bg-warning text-dark">جديد</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="variant-attributes">
                        ${attributesHTML}
                        ${attributesInputs}
                    </div>
                    
                    <!-- حقل SKU للمتغير الجديد -->
                    <div class="sku-field-container">
                        <div class="row">
                            <div class="col-md-12">
                                <label class="form-label">
                                    <i class="bi bi-upc-scan me-1"></i>
                                    رمز المتغير (SKU)
                                </label>
                                <div class="input-group sku-input-group">
                                    <input type="text" class="form-control" 
                                        name="variants[${variantId}][sku]"
                                        id="variant_sku_${variantId}"
                                        placeholder="سيتم توليده تلقائياً">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary" 
                                            onclick="generateVariantSKU('${variantId}')" 
                                            title="توليد رمز تلقائي">
                                            <i class="bi bi-arrow-clockwise"></i>
                                        </button>
                                    </div>
                                </div>
                                <small class="form-text text-info">
                                    <i class="bi bi-info-circle me-1"></i>
                                    سيتم توليد رمز SKU تلقائياً عند إضافة المتغير
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <label class="form-label">السعر</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" name="variants[${variantId}][price]" value="0" step="0.01" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">سعر التكلفة</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" name="variants[${variantId}][cost_price]" value="0" step="0.01" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">المخزون</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <span class="stock-indicator stock-medium"></span>
                                </span>
                                <input type="number" class="form-control stock-input" name="variants[${variantId}][stock]" value="0" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">الوزن (كجم)</label>
                            <input type="number" class="form-control" name="variants[${variantId}][weight]" value="0" step="0.01" min="0" required>
                        </div>
                    </div>
                    
                    ${!isFirstVariant ? `
                        <div class="mb-3">
                            <label class="form-label">صور المتغير</label>
                            <div class="variant-images-container mt-3" id="variant-images-${variantId}">
                                <?php
                                $images = [];
                                if (isset($variant['images'])) {
                                    $images = is_array($variant['images']) ? $variant['images'] : iterator_to_array($variant['images']);
                                }
                                if (count($images) > 0) {
                                    foreach ($images as $img) {
                                        ?>
                                        <div class="variant-image">
                                            <img src="<?php echo '../images/' . $img; ?>" alt="صورة المتغير">
                                            <button type="button" class="remove-image" onclick="removeVariantImage(this)">
                                                ✖
                                            </button>
                                            <input type="hidden" name="variants[<?php echo $variant['_id']; ?>][images][]" value="<?php echo $img; ?>">
                                        </div>
                                        <?php
                                    }
                                }
                                ?>
                            </div>
                            <label class="form-label mt-2">إضافة صور جديدة للمتغير</label>
                            <input type="file" name="variants[<?php echo $variant['_id']; ?>][new_images][]" multiple accept="image/*" class="form-control">
                        </div>
                    ` : ''}
                </div>
            </div>
        `;

        variantsContainer.append(variantCard);

        if (!isFirstVariant) {
            $(`#variant-upload-${variantId}`).on("click", function () {
                $(`#variant-images-input-${variantId}`).click();
            });

            $(`#variant-images-input-${variantId}`).on("change", function () {
                previewVariantImages(this, variantId);
            });
        }

        updateStockIndicator($(`input[name="variants[${variantId}][stock]"]`)[0]);
    }

    function removeVariant(button) {
        if (confirm('هل أنت متأكد من حذف هذا المتغير؟ سيتم حذف جميع بياناته وصوره نهائياً.')) {
            const variantCard = $(button).closest('.variant-card');
            const variantId = variantCard.data('variant-id');
            
            // إضافة تأثير بصري للحذف
            variantCard.addClass('removing');
            
            setTimeout(() => {
                // إضافة input مخفي لإخبار السيرفر بحذف هذا المتغير
                $('<input>').attr({
                    type: 'hidden',
                    name: 'deleted_variants[]',
                    value: variantId
                }).appendTo('form[name="CMS_FORM"]');
                
                // حذف المتغير من الواجهة
                variantCard.slideUp(300, function() {
                    $(this).remove();
                    
                    // إذا لم تعد هناك متغيرات، أظهر رسالة "لا توجد متغيرات"
                    if ($('#variantsContainer .variant-card').length === 0) {
                        $('#no-variants-message').fadeIn();
                    }
                    
                    // إعادة ترقيم المتغيرات المتبقية
                    $('#variantsContainer .variant-card').each(function(index) {
                        const isFirst = index === 0;
                        $(this).find('.card-header h5').text(
                            isFirst ? 'المعلومات الأساسية' : 'متغير #' + (index + 1)
                        );
                    });
                    
                    // تحديث إحصائية SKU
                    refreshSKUStats();
                });
            }, 200);
        }
    }

    function generateVariantSKU(variantId) {
        try {
            // جمع معلومات المنتج الأساسية
            const brandSelect = $('#brand_id');
            const nameEn = $('#nameEn').val() || '';
            const productNumber = $('#product_number').val() || '';
            
            let brandName = '';
            if (brandSelect.val()) {
                const selectedBrand = brandSelect.find('option:selected').text();
                brandName = selectedBrand.replace(/[^A-Za-z0-9]/g, '').substr(0, 3).toUpperCase();
            }
            
            const productName = nameEn.replace(/[^A-Za-z0-9]/g, '').substr(0, 3).toUpperCase();
            
            // تجميع البادئات مع التأكد من عدم وجود خطوط زائدة
            let baseParts = [];
            if (brandName) baseParts.push(brandName);
            if (productName) baseParts.push(productName);
            
            const baseSku = baseParts.length > 0 ? baseParts.join('') + '-' + productNumber : 'PRD-' + productNumber;
            let finalSku = '';
            
            // العثور على المتغير وجمع خصائصه
            const variantCard = $(`[data-variant-id="${variantId}"]`);
            const variantAttributes = variantCard.find('.variant-attribute');
            
            if (variantAttributes.length > 0) {
                let attributesText = '';
                variantAttributes.each(function() {
                    const text = $(this).text();
                    const parts = text.split(':');
                    if (parts.length > 1) {
                        const value = parts[1].trim();
                        // استخدام أول 3 أحرف من كل قيمة
                        attributesText += value.replace(/[^A-Za-z0-9]/g, '').substr(0, 3).toUpperCase();
                    }
                });
                
                // تحديد الـ SKU بناءً على الخصائص
                if (attributesText.length > 0) {
                    const suffix = attributesText.substr(0, 6); // أقصى 6 أحرف
                    finalSku = baseSku + '-' + suffix;
                } else {
                    finalSku = baseSku + '-BASE';
                }
            } else if (variantId.startsWith('new_0') || $('.variant-card').index(variantCard) === 0) {
                // المتغير الأساسي
                finalSku = baseSku + '-BASE';
            } else {
                // متغير جديد بدون خصائص
                finalSku = baseSku + '-V' + Math.random().toString(36).substr(2, 4).toUpperCase();
            }
            
            // تحديث حقل SKU
            $(`#variant_sku_${variantId}`).val(finalSku);
            
            // إظهار رسالة نجاح
            const skuInput = $(`#variant_sku_${variantId}`);
            const originalBorder = skuInput.css('border-color');
            skuInput.css('border-color', '#28a745');
            setTimeout(() => {
                skuInput.css('border-color', originalBorder);
            }, 1000);
            
        } catch (error) {
            console.error('خطأ في توليد SKU:', error);
            alert('حدث خطأ أثناء توليد رمز SKU');
        }
    }

    // تحديث توليد SKU عند إضافة متغير جديد
    function updateNewVariantSKU(variantId, attributes) {
        try {
            const brandSelect = $('#brand_id');
            const nameEn = $('#nameEn').val() || '';
            const productNumber = $('#product_number').val() || '';
            
            let brandName = '';
            if (brandSelect.val()) {
                const selectedBrand = brandSelect.find('option:selected').text();
                brandName = selectedBrand.replace(/[^A-Za-z0-9]/g, '').substr(0, 3).toUpperCase();
            }
            
            const productName = nameEn.replace(/[^A-Za-z0-9]/g, '').substr(0, 3).toUpperCase();
            
            // تجميع البادئات مع التأكد من عدم وجود خطوط زائدة
            let baseParts = [];
            if (brandName) baseParts.push(brandName);
            if (productName) baseParts.push(productName);
            
            const baseSku = baseParts.length > 0 ? baseParts.join('') + '-' + productNumber : 'PRD-' + productNumber;
            let finalSku = '';
            
            if (attributes && attributes.length > 0) {
                let attributesText = '';
                attributes.forEach(attr => {
                    if (attr.value_name) {
                        attributesText += attr.value_name.replace(/[^A-Za-z0-9]/g, '').substr(0, 3).toUpperCase();
                    }
                });
                
                if (attributesText.length > 0) {
                    const suffix = attributesText.substr(0, 6);
                    finalSku = baseSku + '-' + suffix;
                } else {
                    finalSku = baseSku + '-V' + Math.random().toString(36).substr(2, 4).toUpperCase();
                }
            } else {
                finalSku = baseSku + '-BASE';
            }
            
            // تحديث حقل SKU للمتغير الجديد
            $(`#variant_sku_${variantId}`).val(finalSku);
            
                 } catch (error) {
             console.error('خطأ في توليد SKU للمتغير الجديد:', error);
         }
     }

    // دالة لتوليد جميع الـ SKU المفقودة
    function generateAllMissingSKUs() {
        let generatedCount = 0;
        let totalVariants = 0;
        
        // البحث عن جميع المتغيرات
        $('.variant-card').each(function() {
            const variantId = $(this).data('variant-id');
            const skuInput = $(`#variant_sku_${variantId}`);
            totalVariants++;
            
            // التحقق من وجود SKU
            if (!skuInput.val() || skuInput.val().trim() === '') {
                generateVariantSKU(variantId);
                generatedCount++;
            }
        });
        
        // عرض رسالة نتيجة العملية
        if (generatedCount > 0) {
            const message = `تم توليد ${generatedCount} رمز SKU من أصل ${totalVariants} متغير`;
            showNotification(message, 'success');
        } else {
            showNotification('جميع المتغيرات تملك رموز SKU بالفعل', 'info');
        }
    }

    // دالة لعرض الإشعارات
    function showNotification(message, type = 'info') {
        const alertClass = {
            'success': 'alert-success',
            'info': 'alert-info',
            'warning': 'alert-warning',
            'danger': 'alert-danger'
        }[type] || 'alert-info';
        
        const notification = $(`
            <div class="alert ${alertClass} alert-dismissible fade show position-fixed" 
                style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
                <strong>${message}</strong>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `);
        
        $('body').append(notification);
        
        // إزالة الإشعار تلقائياً بعد 3 ثوانٍ
                 setTimeout(() => {
             notification.fadeOut(() => notification.remove());
         }, 3000);
     }

    // دالة لتحديث إحصائية SKU
    function refreshSKUStats() {
        let totalVariants = 0;
        let variantsWithSKU = 0;
        let variantsWithoutSKU = 0;
        
        $('.variant-card').each(function() {
            const variantId = $(this).data('variant-id');
            const skuInput = $(`#variant_sku_${variantId}`);
            totalVariants++;
            
            if (skuInput.val() && skuInput.val().trim() !== '') {
                variantsWithSKU++;
            } else {
                variantsWithoutSKU++;
            }
        });
        
        if (totalVariants > 0) {
            const percentage = Math.round((variantsWithSKU / totalVariants) * 100);
            $('#skuStats').html(`
                <span class="badge bg-primary">${totalVariants} إجمالي</span>
                <span class="badge bg-success">${variantsWithSKU} يملك SKU</span>
                <span class="badge bg-warning">${variantsWithoutSKU} بدون SKU</span>
                <span class="badge bg-info">${percentage}% مكتمل</span>
            `);
            $('#skuStatusInfo').show();
        } else {
            $('#skuStatusInfo').hide();
        }
    }

    // تحديث الإحصائية عند تحميل الصفحة وعند تغيير المتغيرات
    $(document).ready(function() {
        // تحديث الإحصائية إذا كانت هناك متغيرات
        setTimeout(() => {
            refreshSKUStats();
        }, 500);
        
        // مراقبة تغييرات حقول SKU
        $(document).on('input', '[id^="variant_sku_"]', function() {
            setTimeout(() => {
                refreshSKUStats();
            }, 100);
        });
    });
</script>
<style>
    :root {
        --primary-color: #3f51b5;
        --primary-dark: #303f9f;
        --secondary-color: #f50057;
        --light-gray: #f5f5f5;
        --border-color: #e0e0e0;
        --success-color: #4caf50;
        --warning-color: #ff9800;
        --danger-color: #f44336;
    }

    body {
        background-color: #f9f9f9;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .card {
        border: none;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        border-radius: 8px;
        margin-bottom: 1.5rem;
        overflow: hidden;
    }

    .card-header {
        background-color: white;
        border-bottom: 1px solid var(--border-color);
        padding: 1rem 1.25rem;
        font-weight: 600;
        display: flex;
        align-items: center;
    }

    .card-header i {
        margin-left: 10px;
        color: var(--primary-color);
    }

    .form-label {
        font-weight: 500;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.25rem rgba(63, 81, 181, 0.25);
    }

    .btn-primary {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
    }

    .btn-primary:hover,
    .btn-primary:focus {
        background-color: var(--primary-dark);
        border-color: var(--primary-dark);
    }

    .btn-outline-primary {
        color: var(--primary-color);
        border-color: var(--primary-color);
    }

    .btn-outline-primary:hover,
    .btn-outline-primary:focus {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
        color: white;
    }

    .profile-cover {
        position: relative;
        height: 200px;
        background-color: #e9ecef;
        margin-bottom: 1.5rem;
        border-radius: 8px;
        overflow: hidden;
    }

    .profile-cover-img {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-size: cover;
        background-position: center;
        filter: blur(0px);
        transition: filter 0.3s;
    }

    .profile-cover:hover .profile-cover-img {
        filter: blur(3px);
    }

    .profile-cover .media {
        position: relative;
        z-index: 1;
        height: 100%;
        padding: 1.25rem;
        background: linear-gradient(to bottom, rgba(0, 0, 0, 0) 0%, rgba(0, 0, 0, 0.7) 100%);
        display: flex;
        align-items: flex-end;
    }

    .profile-cover h1 {
        color: white;
        text-shadow: 0 1px 3px rgba(0, 0, 0, 0.6);
    }

    .image-preview-container {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin-top: 15px;
    }

    .image-preview {
        position: relative;
        width: 150px;
        height: 150px;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        transition: transform 0.2s;
    }

    .image-preview:hover {
        transform: scale(1.05);
    }

    .image-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .image-preview .remove-image {
        position: absolute;
        top: 5px;
        right: 5px;
        background-color: rgba(244, 67, 54, 0.8);
        color: white;
        border: none;
        border-radius: 50%;
        width: 25px;
        height: 25px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        opacity: 0;
        transition: opacity 0.2s;
    }

    .image-preview:hover .remove-image {
        opacity: 1;
    }

    .upload-area {
        border: 2px dashed var(--border-color);
        border-radius: 8px;
        background: white;
        min-height: 150px;
        padding: 20px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: border-color 0.3s, background-color 0.3s;
    }

    .upload-area:hover {
        border-color: var(--primary-color);
        background-color: rgba(63, 81, 181, 0.05);
    }

    .upload-area i {
        font-size: 2rem;
        color: #757575;
        margin-bottom: 10px;
    }

    .upload-area p {
        margin: 0;
        color: #757575;
    }

    .variant-card {
        border: 1px solid var(--border-color);
        border-radius: 8px;
        margin-bottom: 20px;
        transition: box-shadow 0.3s;
    }

    .variant-card:hover {
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .variant-card .card-header {
        background-color: #f8f9fa;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .variant-attributes {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 15px;
    }

    .variant-attribute {
        background-color: #e3f2fd;
        color: #1976d2;
        padding: 5px 10px;
        border-radius: 4px;
        font-size: 0.9rem;
        font-weight: 500;
    }

    .variant-images-container {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 15px;
    }

    .variant-image {
        position: relative;
        width: 100px;
        height: 100px;
        border-radius: 4px;
        overflow: hidden;
    }

    .variant-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .variant-image .remove-image {
        position: absolute;
        top: 3px;
        right: 3px;
        background-color: rgba(244, 67, 54, 0.8);
        color: white;
        border: none;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        font-size: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        opacity: 0;
        transition: opacity 0.2s;
    }

    .variant-image:hover .remove-image {
        opacity: 1;
    }

    .variant-card .card-header .btn-danger {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
        border-radius: 4px;
        transition: all 0.2s;
    }

    .variant-card .card-header .btn-danger:hover {
        background-color: #dc3545;
        transform: scale(1.05);
    }

    .variant-card.removing {
        opacity: 0.5;
        transform: scale(0.95);
        transition: all 0.3s ease;
    }

    .form-switch .form-check-input {
        width: 3em;
        height: 1.5em;
    }

    .form-switch .form-check-input:checked {
        background-color: var(--success-color);
        border-color: var(--success-color);
    }

    .select2-container {
        width: 100% !important;
    }

    .select2-container--default .select2-selection--multiple {
        border: 1px solid #ced4da;
        border-radius: 0.25rem;
        padding: 0.375rem 0.75rem;
        min-height: 38px;
    }

    .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: var(--primary-color);
        color: white;
        border: none;
        border-radius: 4px;
        padding: 2px 8px;
        margin-right: 5px;
        margin-top: 3px;
    }

    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: white;
        margin-right: 5px;
    }

    .badge-container {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }

    .badge-item {
        background-color: #f1f1f1;
        border-radius: 4px;
        padding: 5px 10px;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .badge-item i {
        color: var(--primary-color);
    }

    .stock-indicator {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        display: inline-block;
        margin-right: 5px;
    }

    .stock-high {
        background-color: var(--success-color);
    }

    .stock-medium {
        background-color: var(--warning-color);
    }

    .stock-low {
        background-color: var(--danger-color);
    }

    .sku-input-group {
        position: relative;
    }

    .sku-input-group .input-group-append {
        display: flex;
    }

    .sku-input-group .btn-outline-secondary {
        border-left: none;
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
    }

    .sku-input-group .form-control:focus + .input-group-append .btn {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.25rem rgba(63, 81, 181, 0.25);
    }

    .sku-missing-warning {
        color: #856404;
        background-color: #fff3cd;
        border: 1px solid #ffeaa7;
        border-radius: 4px;
        padding: 2px 6px;
        font-size: 0.75rem;
        display: inline-block;
        margin-top: 2px;
    }

    .sku-field-container {
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
        background-color: #f8f9fa;
    }

    .sku-field-container .form-label {
        color: var(--primary-color);
        font-weight: 600;
        margin-bottom: 8px;
    }

    .variant-card:hover .sku-field-container {
        background-color: #ffffff;
        border-color: var(--primary-color);
        transition: all 0.3s ease;
    }

    .nav-tabs .nav-link {
        color: #495057;
        border: none;
        border-bottom: 2px solid transparent;
        padding: 0.75rem 1rem;
    }

    .nav-tabs .nav-link.active {
        color: var(--primary-color);
        background-color: transparent;
        border-bottom: 2px solid var(--primary-color);
    }

    .nav-tabs .nav-link:hover:not(.active) {
        border-bottom: 2px solid #dee2e6;
    }

    .tab-content {
        padding: 1.5rem 0;
    }

    .sticky-actions {
        position: sticky;
        bottom: 0;
        background-color: white;
        padding: 1rem;
        box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
        z-index: 100;
        border-top: 1px solid var(--border-color);
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    @media (max-width: 768px) {
        .profile-cover {
            height: 150px;
        }

        .card-header {
            padding: 0.75rem 1rem;
        }

        .image-preview {
            width: 120px;
            height: 120px;
        }

        .variant-card .card-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }

        .sticky-actions {
            flex-direction: column;
        }

        .sticky-actions .btn {
            width: 100%;
        }
    }
</style>