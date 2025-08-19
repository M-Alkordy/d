<?php
require_once realpath(__DIR__ . '/../../../models/Package.php');
require_once realpath(__DIR__ . '/../../../models/Country.php');
require_once realpath(__DIR__ . '/../../../models/Guarantee.php');
require_once realpath(__DIR__ . '/../../../models/BadgeUp.php');
require_once realpath(__DIR__ . '/../../../models/BadgeDown.php');
require_once realpath(__DIR__ . '/../../../models/Icon.php');
require_once realpath(__DIR__ . '/../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../models/Brand.php');
require_once realpath(__DIR__ . '/../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../models/Localization.php');
require_once realpath(__DIR__ . '/../../../models/Notification.php');
require_once realpath(__DIR__ . '/../../../models/CountryOrigin.php');
require_once realpath(__DIR__ . '/../../enum/ProductStatusEnum.php');
require_once realpath(__DIR__ . '/../../enum/ProductRequestEnum.php');


$time = time();
$currentDateTime = date('Y-m-d H:i:s');
$token = $_SESSION['token'];
$adminData = $mongoDBConnection->getAdminDataFromToken($token);

try {
    $nextProductNumber = Product::generateUniqueProductNumber($mongoDBConnection);
} catch (Exception $e) {
    $lastProduct = Product::getProductByCondition(
        $mongoDBConnection,
        [],
        0,
        1,
        'product_number',
        'desc'
    );

    $nextProductNumber = 1;
    if (!empty($lastProduct)) {
        $nextProductNumber = (int) ($lastProduct[0]['product_number'] ?? 0) + 1;
    }
}

if (isset($_POST['add'])) {

    $localization = new Localization($_POST['nameAr'], $_POST['nameEn']);
    $localizationDescription = new Localization($_POST['descriptionAr'], $_POST['descriptionEn']);
    $category_ids = $_POST['category_id'];
    $filtered_category_ids = array_filter($category_ids);
    $last_category_id = end($filtered_category_ids);

    $insert_arr = array(
        'product_number' => $nextProductNumber,
        'name' => $localization->toArray(),
        'description' => $localizationDescription->toArray(),
        'brand' => new MongoDB\BSON\ObjectID($_POST['brand_id']),
        'is_warehouse' => (int) $_POST['is_warehouse'],
        'Country_sale_id' => new MongoDB\BSON\ObjectId($_POST['Country_sale_id']),
        'countryOrigin' => $_POST['country_origin'],
        'main_image' => null,
        'images' => array(),
        'category' => new MongoDB\BSON\ObjectId($last_category_id),
        'status' => ProductStatusEnum::PENDING->value,
        'for_me' => (int) $_POST['for_me'],
        'parentsCategory' => Category::getParentIds($mongoDBConnection, $last_category_id),
        'points' => 1,
        'variants' => [],
        'detailProduct' => [],
        'rate' => 0,
        'numberOfRates' => 0,
        'badge_up' => null,
        'badges_down' => [],
        'icons' => [],
        'guarantee' => null,
        'model_number' => null,
        'discount' => null,
        'seo' => [
            'title' => isset($_POST['seo_title']) ? trim($_POST['seo_title']) : '',
            'description' => isset($_POST['seo_description']) ? trim($_POST['seo_description']) : '',
            'keywords' => isset($_POST['seo_keywords']) ? trim($_POST['seo_keywords']) : '',
            'seo_img' => ''
        ],
        'createdAt' => $currentDateTime,
        'updatedAt' => $currentDateTime,
    );

    if (isset($_POST['variants'])) {
        $variants = [];
        foreach ($_POST['variants'] as $variantId => $variantData) {
            // Generate variant SKU if not provided
            $variant_sku = !empty($variantData['sku']) ? trim($variantData['sku']) : null;
            if (empty($variant_sku)) {
                // Generate variant SKU based on product info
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
                $base_sku = $brand_name . $product_name . '-' . $nextProductNumber;
                $variant_sku = $base_sku . '-V' . $variantId;
            }

            $variant = [
                '_id' => new MongoDB\BSON\ObjectId(),
                'sku' => $variant_sku,
                'price' => (float) $variantData['price'],
                'stock' => (int) $variantData['stock'],
                'cost_price' => (float) $variantData['cost_price'],
                'weight' => (float) $variantData['weight'],
                'images' => []
            ];

            if (isset($_FILES['variants']['name'][$variantId]['images'])) {
                for ($i = 0; $i < count($_FILES['variants']['name'][$variantId]['images']); $i++) {
                    $imageName = $_FILES['variants']['name'][$variantId]['images'][$i];
                    $tmpName = $_FILES['variants']['tmp_name'][$variantId]['images'][$i];
                    if (!empty($imageName)) {
                        $imgs = upload_multi_images(
                            $imageName,
                            $tmpName,
                            '../images/products/variants/',
                            $time . '_variant_' . $variantId,
                            $i
                        );
                        $variant['images'][] = 'products/variants/' . $imgs;
                    }
                }
            }

            if (isset($variantData['attributes']) && !empty($variantData['attributes'])) {
                $attributePairs = [];
                $attributes = $variantData['attributes'];
                for ($i = 0; $i < count($attributes); $i += 2) {
                    if (isset($attributes[$i]['attribute']) && isset($attributes[$i + 1]['value'])) {
                        $attributePairs[] = [
                            'attribute' => new MongoDB\BSON\ObjectId($attributes[$i]['attribute']),
                            'value' => new MongoDB\BSON\ObjectId($attributes[$i + 1]['value'])
                        ];
                    }
                }
                $variant['attributes'] = $attributePairs;
            } else {
                $variant['attributes'] = [];
            }

            $variants[] = $variant;
        }
        $insert_arr['variants'] = $variants;
    }
    if (isset($_POST['model_number'])) {
        $insert_arr['model_number'] = $_POST['model_number'];
    }

    //seo
    if (!empty($_FILES['seo_img']['name'])) {
        $img = upload_images('seo_img', '../images/products/', $time . rand(0, 9) . '_main');
        $insert_arr['seo']['seo_img'] = 'products/' . $img;
    }


    if ($admin->is_basic == 0) {
        $insert_arr['for_me'] = 0;
        $insert_arr['owner'] = new MongoDB\BSON\ObjectId($adminData->id);
        $insert_arr['status'] = ProductStatusEnum::PENDING->value;
        $insert_arr['type_request'] = ProductRequestEnum::ADDREQUEST->value;
    } else if ($admin->is_basic == 1) {
        if (isset($_POST['seller_id'])) {
            $seller_id = new MongoDB\BSON\ObjectId($_POST['seller_id']);
            $seller = Admin::getAdminByCondition($mongoDBConnection, ['_id' => $seller_id]);
            $insert_arr['owner'] = [
                '_id' => $seller->_id,
            ];
        } else {
            $insert_arr['owner'] = new MongoDB\BSON\ObjectId($adminData->id);
        }
        $insert_arr['status'] = ProductStatusEnum::ACTIVE->value;
        $insert_arr['type_request'] = ProductRequestEnum::ACCEPTREQUEST->value;
        $insert_arr['for_me'] = (int) $_POST['for_me'];
    }

    if (!empty($_POST['offer_type'])) {
        $offer = array('type' => $_POST['offer_type']);
        if ($_POST['offer_type'] === 'value' && !empty($_POST['offer_value'])) {
            $offer['value'] = (float) $_POST['offer_value'];
        } elseif ($_POST['offer_type'] === 'percent' && !empty($_POST['offer_percentage'])) {
            $offer['value'] = (float) $_POST['offer_percentage'];
        }
        $insert_arr['discount'] = $offer;
    }

    if (!empty($_POST['guarantee'])) {
        $insert_arr['guarantee'] = new MongoDB\BSON\ObjectId($_POST['guarantee']);
    }

    if (!empty($_POST['badge_up'])) {
        $insert_arr['badge_up'] = new MongoDB\BSON\ObjectId($_POST['badge_up']);
    }
    if (!empty($_FILES['img']['name'])) {
        $img = upload_images('img', '../images/products/', $time . rand(0, 9) . '_main');
        $insert_arr['main_image'] = 'products/' . $img;
    }

    if (count($_FILES['imgs']['name']) > 0 && !empty($_FILES['imgs']['name'][0])) {
        for ($i = 0; $i < count($_FILES['imgs']['name']); $i++) {
            $imgs = upload_multi_images($_FILES['imgs']['name'][$i], $_FILES['imgs']['tmp_name'][$i], '../images/products/', $time, $i);
            $insert_arr['images'][] = 'products/' . $imgs;
        }
    }

    if (isset($_POST['icons']) && !empty($_POST['icons'])) {
        $icons = [];
        foreach ($_POST['icons'] as $iconId) {
            $icons[] = new MongoDB\BSON\ObjectId($iconId);
        }
        $insert_arr['icons'] = $icons;
    } else {
        $insert_arr['icons'] = [];
    }


    if (isset($_POST['badge_downs']) && !empty($_POST['badge_downs'])) {
        $badge_downs = [];
        foreach ($_POST['badge_downs'] as $badge_down) {
            $badge_downs[] = new MongoDB\BSON\ObjectId($badge_down);
        }
        $insert_arr['badges_down'] = $badge_downs;
    }

    $detailProduct = [];
    if (isset($_POST['details'])) {
        foreach ($_POST['details'] as $detail) {
            if (!empty($detail['key']) && !empty($detail['value'])) {
                $detailProduct[] = [
                    'key' => new MongoDB\BSON\ObjectId($detail['key']),
                    'value' => new MongoDB\BSON\ObjectId($detail['value'])
                ];
            }
        }
    }
    $insert_arr['detailProduct'] = $detailProduct;

    $inserted_id = Product::insertProduct($mongoDBConnection, $insert_arr);
    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=products&id=' . $inserted_id . '&success=1" />';
    die;


}

$countries = Country::getCountryArrayByCondition($mongoDBConnection, []);
$countriesOrigin = CountryOrigin::getCountryByCondition($mongoDBConnection, []);
usort($countriesOrigin, function ($a, $b) {
    return strcmp($a['name'], $b['name']);
});
$brands = Brand::getBrandByCondition($mongoDBConnection, []);
$categories = Category::getCategoryByCondition($mongoDBConnection, ['parent' => null]);
$sellers = Admin::getAdminArrayByCondition($mongoDBConnection, ['is_basic' => 0]);
$guarantees = Guarantee::getGuaranteeByCondition($mongoDBConnection, []);
$badge_ups = BadgeUp::getBadgeUpByCondition($mongoDBConnection, []);
$badge_downs = BadgeDown::getBadgeUpDownCondition($mongoDBConnection, []);
$icons = Icon::getIconByCondition($mongoDBConnection, []);
?>

<script type="text/javascript">
    var rootCategoryId = null;

    function AppendCategory(categoryId, depth) {
        if (!categoryId) return;
        lastSelectedCategoryId = categoryId;
        var category_depth = depth + 1;
        while ($("#categories_" + category_depth).length > 0) {
            $("#categories_" + category_depth).remove();
            category_depth++;
        }

        $.ajax({
            type: 'POST',
            dataType: "json",
            data: { 'id': categoryId },
            url: "modules/ajax/categories/ajax_categories.php",
            success: function (response) {
                const categories = response.data;
                let options = '<option value="">اختر فئة</option>';
                for (let i = 0; i < categories.length; i++) {
                    const id = categories[i].id;
                    const name = categories[i].name.AR;
                    options += `<option value="${id}">${name}</option>`;
                }
                var newDropdownHtml = `<div id="categories_${category_depth}">
                <div class="form-group row">
                    <label class="d-block col-sm-2">فئة</label>
                    <div class="col-sm-10">
                        <select class="form-control form-control-select2" name="category_id[]" onchange="AppendCategory(this.value, ${category_depth})">
                            ${options}
                        </select>
                    </div>
                </div>
            </div>`;
                $("#categories_" + depth).append(newDropdownHtml);
                $(".form-control-select2").select2();

                // Fetch attributes for the selected category
                fetchAttributes(categoryId);

                // Fetch product details for the selected category
                fetchProductDetails(categoryId);
            },
            complete: function () {
                // Ensure attributes and product details are fetched even if no categories are returned
                fetchAttributes(categoryId);
                fetchProductDetails(categoryId);
            }
        });
    }

    function fetchAttributes(categoryId) {
        if (!categoryId) return;

        fetch(`./modules/ajax/attributes/ajax_attributes.php?categoryId=${categoryId}`)
            .then(response => response.json())
            .then(data => {
                displayAttributes(data);
            })
            .catch(error => console.error('Error fetching attributes:', error));
    }

    function displayAttributes(attributes) {
        const container = $('#attributes_container');
        container.empty();

        if (attributes.length === 0) {
            container.append('<div class="alert alert-info">لا توجد خصائص متاحة لهذا الصنف</div>');
            return;
        }

        attributes.forEach(attribute => {
            const values = Array.isArray(attribute.values) ? attribute.values : [];

            const attributeElement = `
                <div class="form-group row">
                    <label class="col-form-label col-sm-2">${attribute.name.AR}</label>
                    <div class="col-sm-10">
                        <select class="form-control attribute-input" 
                                data-attribute-id="${attribute._id.$oid}" 
                                data-attribute-name="${attribute.name.AR}"
                                data-attribute-name-en="${attribute.name.EN || attribute.name.AR || 'ATTR'}">
                            <option value="">اختر قيمة</option>
                            ${values.map(value => `
                                <option value="${value._id.$oid}" 
                                        data-value-name="${value.name.AR}"
                                        data-value-name-en="${value.name.EN || value.name.AR || 'VAL'}">${value.name.AR}</option>
                            `).join('')}
                        </select>
                    </div>
                </div>
            `;
            container.append(attributeElement);
        });
    }

    // إضافة دالة لعرض الحقول الأساسية عند تحميل الصفحة
    function displayBasicFields() {
        const countryId = $('#Country_sale_id').val();
        const currency = countryCurrencies[countryId] || { AR: '$', EN: '$' };
        const currencySymbol = currency.AR;

        const basicFieldsHtml = `
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">المعلومات الأساسية (إجباري)</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <div class="form-group">
                                <label class="font-weight-semibold">رمز المتغير الأساسي (SKU):</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" name="variants[base][sku]" id="base_variant_sku" placeholder="سيتم توليده تلقائياً">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary" onclick="generateVariantSKU('base')" title="توليد رمز تلقائي">
                                            <i class="icon-refresh2"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-semibold">السعر: <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="variants[base][price]" required step="0.01" min="0.01">
                                    <div class="input-group-append">
                                        <span class="input-group-text currency-symbol">${currencySymbol}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-semibold">سعر التكلفة: <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="variants[base][cost_price]" required step="0.01" min="0.01">
                                    <div class="input-group-append">
                                        <span class="input-group-text currency-symbol">${currencySymbol}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-semibold">الكمية: <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="variants[base][stock]" required min="0">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-semibold">الوزن (kg): <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="variants[base][weight]" required step="0.01" min="0.01">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        $('#variants_container').prepend(basicFieldsHtml);
    }

    $(document).ready(function () {
        // عرض الحقول الأساسية عند تحميل الصفحة
        displayBasicFields();

        $('#add_variant').click(function() {
            const selectedAttributes = [];
            let hasAnyAttribute = false;

            $('.attribute-input').each(function() {
                const select = $(this);
                const selectedOption = select.find('option:selected');

                if (selectedOption.val()) {
                    hasAnyAttribute = true;
                    selectedAttributes.push({
                        attribute: {
                            _id: select.data('attribute-id'),
                            name: select.data('attribute-name'),
                            nameEn: select.data('attribute-name-en') || 'ATTR'
                        },
                        value: {
                            _id: selectedOption.val(),
                            name: selectedOption.data('value-name'),
                            nameEn: selectedOption.data('value-name-en') || 'VAL'
                        }
                    });
                }
            });

            // التحقق من وجود خاصية واحدة على الأقل
            if (!hasAnyAttribute) {
                alert('يجب اختيار خاصية واحدة على الأقل للمتغير');
                return;
            }

            displayVariant({
                attributes: selectedAttributes,
                price: 0,
                cost_price: 0,
                stock: 0,
                weight: 0
            });

            // إعادة تعيين اختيارات الخصائص
            $('.attribute-input').val('').trigger('change');
        });

        // التحقق من صحة النموذج قبل الإرسال
        $('form[name="CMS_FORM"]').submit(function(event) {
            // التحقق من الحقول الأساسية
            const basePrice = $('input[name="variants[base][price]"]').val();
            const baseCostPrice = $('input[name="variants[base][cost_price]"]').val();
            const baseStock = $('input[name="variants[base][stock]"]').val();
            const baseWeight = $('input[name="variants[base][weight]"]').val();

            if (!basePrice || parseFloat(basePrice) <= 0 || 
                !baseCostPrice || parseFloat(baseCostPrice) <= 0 || 
                !baseStock || parseInt(baseStock) < 0 || 
                !baseWeight || parseFloat(baseWeight) <= 0) {
                alert('يجب إدخال جميع القيم الأساسية بشكل صحيح');
                event.preventDefault();
                return false;
            }

            if ($('#base_variant_sku').val() === '') {
                generateVariantSKU('base');
            }

            $('.variant-card').each(function() {
                const variantId = $(this).data('variant-id');
                const skuInput = $(this).find(`input[name="variants[${variantId}][sku]"]`);
                if (skuInput.length > 0 && skuInput.val() === '') {
                    generateVariantSKU(variantId);
                }
            });
        });
    });

    function displayVariant(variant) {
        const variantId = Date.now();
        const countryId = $('#Country_sale_id').val();
        const currency = countryCurrencies[countryId] || { AR: '$', EN: '$' };
        const currencySymbol = currency.AR;

        const variantHtml = `
            <div class="card mb-3 variant-card" data-variant-id="${variantId}">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">متغير جديد</h5>
                    <button type="button" class="btn btn-danger btn-sm remove-variant" onclick="removeVariant(this)">
                        <i class="icon-cross2 mr-1"></i>حذف المتغير
                    </button>
                </div>
                <div class="card-body">
                    ${variant.attributes.length > 0 ? `
                        <div class="selected-attributes mb-3">
                            ${variant.attributes.map(attr => `
                                <div class="badge badge-info mr-2">
                                    ${attr.attribute.name}: ${attr.value.name}
                                    <input type="hidden" name="variants[${variantId}][attributes][][attribute]" value="${attr.attribute._id}">
                                    <input type="hidden" name="variants[${variantId}][attributes][][value]" value="${attr.value._id}">
                                    <input type="hidden" class="attribute-name-en" value="${attr.attribute.nameEn}">
                                    <input type="hidden" class="value-name-en" value="${attr.value.nameEn}">
                                </div>
                            `).join('')}
                        </div>
                    ` : '<div class="alert alert-info mb-3">لا توجد خصائص محددة</div>'}

                    <!-- صور المتغير -->
                    <div class="form-group">
                        <label class="font-weight-semibold">صور المتغير</label>
                        <div class="image-preview-container mb-3">
                            <input type="file" 
                                   class="file-input-ajax variant-images" 
                                   name="variants[${variantId}][images][]" 
                                   multiple="multiple" 
                                   accept="image/*"
                                   data-show-upload="false"
                                   data-show-caption="false" 
                                   data-show-preview="false"
                                   data-fouc
                                   onchange="handleVariantImagesChange(this, ${variantId})">
                            <div class="preview-container" id="preview-${variantId}"></div>
                        </div>
                    </div>

                    <!-- رمز المتغير -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="font-weight-semibold">رمز المتغير (SKU):</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" name="variants[${variantId}][sku]" id="variant_sku_${variantId}" placeholder="سيتم توليده تلقائياً">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary" onclick="generateVariantSKU('${variantId}')" title="توليد رمز تلقائي">
                                            <i class="icon-refresh2"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- السعر والكمية -->
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-semibold">السعر: <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="variants[${variantId}][price]" required step="0.01">
                                    <div class="input-group-append">
                                        <span class="input-group-text currency-symbol">${currencySymbol}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-semibold">سعر التكلفة: <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="variants[${variantId}][cost_price]" required step="0.01">
                                    <div class="input-group-append">
                                        <span class="input-group-text currency-symbol">${currencySymbol}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-semibold">الكمية: <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="variants[${variantId}][stock]" required min="0">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-semibold">الوزن (kg): <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="variants[${variantId}][weight]" required step="0.01" min="0">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        $('#variants_container').append(variantHtml);
        
        setTimeout(() => {
            generateVariantSKU(variantId);
        }, 100);
    }

    function removeVariant(button) {
        $(button).closest('.variant-card').fadeOut(300, function () {
            $(this).remove();
        });
    }

    const variantImages = {};

    async function handleVariantImagesChange(input, variantId) {
        const files = Array.from(input.files);
        
        if (files.length > 0) {
            if (!variantImages[variantId]) {
                variantImages[variantId] = [];
            }

            for (const file of files) {
                if (file.type.startsWith('image/')) {
                    try {
                        const { blob } = await convertToWebP(file);
                        const newFileName = file.name.replace(/\.[^/.]+$/, "") + '_converted.webp';
                        const webpFile = new File([blob], newFileName, { type: 'image/webp' });

                        variantImages[variantId].push(webpFile);
                        displayVariantImagePreview(webpFile, variantId);
                    } catch (error) {
                        console.error('فشل تحويل الصورة إلى WebP:', error);
                    }
                }
            }

            updateVariantFiles(variantId);
        }
    }

    function displayVariantImagePreview(file, variantId) {
        const previewContainer = document.getElementById(`preview-${variantId}`);
        const previewId = 'preview-' + variantId + '-' + Date.now();
        const size = formatFileSize(file.size);

        const div = document.createElement("div");
        div.classList.add("image-preview");
        div.id = previewId;
        div.dataset.fileName = file.name;

        const img = document.createElement("img");
        img.src = URL.createObjectURL(file);
        div.appendChild(img);

        const removeBtn = document.createElement("button");
        removeBtn.innerText = "×";
        removeBtn.classList.add("remove-btn");
        removeBtn.onclick = () => {
            // حذف الصورة من المصفوفة
            const index = variantImages[variantId].findIndex(image => image.name === file.name);
            if (index !== -1) {
                variantImages[variantId].splice(index, 1);
            }
            div.remove();
            updateVariantFiles(variantId);
        };
        div.appendChild(removeBtn);

        const sizeDiv = document.createElement("div");
        sizeDiv.classList.add("image-size");
        sizeDiv.textContent = size;
        div.appendChild(sizeDiv);

        previewContainer.appendChild(div);
    }

    function updateVariantFiles(variantId) {
        const input = document.querySelector(`input[name="variants[${variantId}][images][]"]`);
        const fileList = new DataTransfer();
        
        if (variantImages[variantId]) {
            variantImages[variantId].forEach(file => {
                fileList.items.add(file);
            });
        }
        
        input.files = fileList.files;
    }

    async function convertToWebP(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = function(event) {
                const img = new Image();
                img.onload = function() {
                    const canvas = document.createElement('canvas');
                    canvas.width = img.width;
                    canvas.height = img.height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0);
                    canvas.toBlob(blob => {
                        resolve({ blob, width: img.width, height: img.height });
                    }, 'image/webp', 0.9);
                };
                img.onerror = reject;
                img.src = event.target.result;
            };
            reader.onerror = reject;
            reader.readAsDataURL(file);
        });
    }

    let productDetails = [];

    function fetchProductDetails(categoryId) {
        if (!categoryId) return;

        fetch(`./modules/ajax/products/ajax_product_details.php?categoryId=${categoryId}`)
            .then(response => response.json())
            .then(data => {
                productDetails = data;
                displayProductDetails(data);
            })
            .catch(error => console.error('Error fetching product details:', error));
    }

    function displayProductDetails(details) {
        const container = $('#details_container');
        container.empty();

        if (details.length === 0) {
            container.append('<div class="alert alert-info">لا توجد تفاصيل متاحة لهذا الصنف</div>');
            return;
        }

        addDetailField();
    }

    function addDetailField() {
        const container = $('#details_container');
        const index = container.children('.detail-group').length;

        const detailOptions = productDetails.map(detail => `
            <option value="${detail._id.$oid}" data-values='${JSON.stringify(detail.values)}'>
                ${detail.name.AR}
            </option>
        `).join('');

        const newDetailGroup = `
            <div class="form-group row detail-group" data-detail-index="${index}">
                <label class="col-form-label col-sm-2">تفصيل</label>
                <div class="col-sm-4">
                    <select class="form-control detail-select" 
                            name="details[${index}][key]"
                            onchange="populateValues(this, ${index})">
                        <option value="">اختر تفصيل</option>
                        ${detailOptions}
                    </select>
                </div>
                <div class="col-sm-4">
                    <select class="form-control value-select" 
                            name="details[${index}][value]">
                        <option value="">اختر قيمة</option>
                    </select>
                </div>
                <div class="col-sm-2">
                    <button type="button" class="btn btn-danger btn-sm" onclick="removeDetailField(this)">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>
            </div>
        `;
        container.append(newDetailGroup);

        // Add button to add more details
        if (index === 0) {
            container.append(`
                <button type="button" class="btn btn-primary mt-3" onclick="addDetailField()">
                    <i class="icon-plus3 mr-2"></i> إضافة تفصيل جديد
                </button>
            `);
        }
    }

    function populateValues(selectElement, index) {
        const selectedDetail = selectElement.options[selectElement.selectedIndex];
        const values = JSON.parse(selectedDetail.getAttribute('data-values') || '[]');
        const valueSelect = $(`.detail-group[data-detail-index="${index}"] .value-select`);

        const valueOptions = values.map(value => `
            <option value="${value._id.$oid}">${value.name.AR}</option>
        `).join('');

        valueSelect.html(`<option value="">اختر قيمة</option>${valueOptions}`);
    }

    function removeDetailField(button) {
        $(button).closest('.detail-group').remove();
    }

    const mainProductFiles = new DataTransfer();

    const imageStorages = {
        thumbnail: new DataTransfer(),
        additionalImages: new DataTransfer()
    };

    $(document).ready(function () {
        $("#imagesInput").fileinput({
            uploadUrl: '#',
            uploadAsync: false,
            showUpload: false,
            showRemove: false,
            showCancel: false,
            dropZoneEnabled: false,
            allowedFileExtensions: ['jpg', 'png', 'gif', 'jpeg'],
            maxFileCount: 10,
            msgPlaceholder: "اختر الصور...",
            fileActionSettings: {
                showUpload: false,
                showZoom: false,
                showDrag: false,
                showDownload: false,
                removeIcon: '<i class="icon-bin"></i>',
                removeClass: 'btn btn-link btn-xs btn-icon',
                removeTitle: 'حذف هذه الصورة'
            },
            layoutTemplates: {
                actionDelete: '<button type="button" class="kv-file-remove btn btn-link btn-xs btn-icon" title="حذف هذه الصورة" onclick="removeImage(this)">' +
                    '<i class="icon-bin"></i>' +
                    '</button>'
            }
        });
    });

    let selectedFiles = new DataTransfer();

    function handleMultipleFiles(input) {
        const files = input.files;
        if (files && files.length > 0) {
            // إضافة الملفات الجديدة إلى المجموعة الحالية
            Array.from(files).forEach(file => {
                if (file.type.startsWith('image/')) {
                    selectedFiles.items.add(file);
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        addImagePreview(e.target.result, file);
                    }
                    reader.readAsDataURL(file);
                }
            });

            input.files = selectedFiles.files;
        }
    }

    function addImagePreview(src, file) {
        const previewId = 'preview-' + Date.now();
        const size = formatFileSize(file.size);

        const previewHtml = `
            <div class="image-preview-item" id="${previewId}" data-file-name="${file.name}">
                <img src="${src}" alt="صورة">
                <button type="button" class="remove-button" onclick="removeImagePreview('${previewId}', '${file.name}')">
                    <i class="icon-cross2"></i>
                </button>
                <div class="image-size">${size}</div>
            </div>
        `;

        document.getElementById('imagePreviewGrid').insertAdjacentHTML('beforeend', previewHtml);
    }

    function removeImagePreview(previewId, fileName) {
        const element = document.getElementById(previewId);
        if (element) {
            // إزالة الملف من مجموعة الملفات المحددة
            const newDataTransfer = new DataTransfer();
            Array.from(selectedFiles.files).forEach(file => {
                if (file.name !== fileName) {
                    newDataTransfer.items.add(file);
                }
            });
            selectedFiles = newDataTransfer;

            document.getElementById('imagesInput').files = selectedFiles.files;

            element.style.transform = 'scale(0.8)';
            element.style.opacity = '0';
            setTimeout(() => {
                element.remove();
            }, 200);
        }
    }

    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    // إضافة وظائف السحب والإفلات
    document.addEventListener('DOMContentLoaded', function () {
        const dropzone = document.getElementById('imageDropzone');

        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener('drop', handleDrop, false);
        });

        function highlight(e) {
            dropzone.classList.add('dragover');
        }

        function unhighlight(e) {
            dropzone.classList.remove('dragover');
        }

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            const input = document.getElementById('imagesInput');

            Array.from(files).forEach(file => {
                if (file.type.startsWith('image/')) {
                    selectedFiles.items.add(file);
                }
            });

            input.files = selectedFiles.files;
            handleMultipleFiles(input);
        }
    });
</script>


<div class="content pt-0">
    <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal ">
        <div style="display:none;" id="inner_attributes"></div>
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">إضافة منتج</h5>
            </div>
            <div class="card-body">
                <fieldset class="mb-3">
                    <legend class="text-uppercase font-size-sm font-weight-bold border-bottom">الفئات</legend>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-2">فئة</label>
                        <div class="col-sm-10">
                            <select class="form-control form-control-select2" name="category_id[]"
                                onchange="AppendCategory(this.value, 1)" required>
                                <option value="" selected>اختر فئة</option>
                                <?php
                                for ($i = 0; $i < count($categories); $i++) {
                                    $categoryId = $categories[$i]['_id']->__toString();
                                    ?>
                                    <option value="<?php echo $categoryId; ?>">
                                        <?php echo $categories[$i]['name']['AR']; ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                    <div id="categories_1"></div>
                </fieldset>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <fieldset class="mb-3">
                    <legend class="text-uppercase font-size-sm font-weight-bold border-bottom">المعلومات العامة</legend>
                    <div class="form-group row">
                        <label class="col-form-label col-lg-2">رقم المنتج</label>
                        <div class="col-sm-10">
                            <input type="text" value="<?php echo $nextProductNumber; ?>" class="form-control" readonly>
                            <input type="hidden" name="product_number" value="<?php echo $nextProductNumber; ?>">
                        </div>
                    </div>



                    <div class="form-group row">
                        <label class="col-form-label col-lg-2">الاسم بالعربي</label>
                        <div class="col-sm-10">
                            <input type="text" name="nameAr" required class="form-control" placeholder="الاسم بالعربي">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-lg-2">الاسم بالانجليزي</label>
                        <div class="col-sm-10">
                            <input type="text" name="nameEn" required class="form-control"
                                placeholder="الاسم بالانجليزي">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-lg-2">رقم الموديل</label>
                        <div class="col-sm-10">
                            <input type="text" name="model_number" class="form-control" placeholder="رقم الموديل">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-lg-2">العلامة التجارية</label>
                        <div class="col-sm-10">

                            <select name="brand_id" class="form-control form-control-select2" data-fouc required>
                                <option value="">اختر العلامة التجارية</option>
                                <?php
                                foreach ($brands as $brand) { ?>
                                    <option value="<?php echo $brand['_id']; ?>"><?php echo $brand['name']['AR']; ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-lg-2">مكان التواجد</label>
                        <div class="col-sm-10">
                            <div class="border p-3 rounded">
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" class="custom-control-input" name="is_warehouse" id="cr_l_i_s1"
                                        value="1" checked>
                                    <label class="custom-control-label" for="cr_l_i_s1">ضمن مستوعاتي</label>
                                </div>

                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" class="custom-control-input" name="is_warehouse" id="cr_l_i_u1"
                                        value="0">
                                    <label class="custom-control-label" for="cr_l_i_u1">خارجي</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group row" <?php if ($admin->is_basic == 0)
                        echo 'style="display:none;"'; ?>>
                        <label class="col-form-label col-lg-2">لمن</label>
                        <div class="col-sm-10">
                            <div class="border p-3 rounded">
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" class="custom-control-input" name="for_me" id="cr_l_i_s2"
                                        value="1" <?php if ($admin->is_basic != 0)
                                            echo 'checked'; ?>>
                                    <label class="custom-control-label" for="cr_l_i_s2">لي</label>
                                </div>

                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" class="custom-control-input" name="for_me" id="for_seller"
                                        value="0" <?php if ($admin->is_basic == 0)
                                            echo 'checked'; ?>>
                                    <label class="custom-control-label" for="for_seller">لبائع</label>
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="form-group row" id="vendorDropdown" <?php if ($admin->is_basic == 0)
                        echo 'style="display:none;"'; ?>>
                        <label class="col-form-label col-lg-2">البائعون</label>
                        <div class="col-sm-10">

                            <select name="seller_id" class="form-control form-control-select2" data-fouc <?php if ($admin->is_basic == 0)
                                echo 'disabled'; ?>>

                                <option value="">اختر البائع</option>
                                <?php foreach ($sellers as $seller) { ?>
                                    <option value="<?php echo $seller['_id']; ?>"><?php echo $seller['name']; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="mb-3">
                    <legend class="text-uppercase font-size-sm font-weight-bold border-bottom">الوصف</legend>
                    <div class="form-group row">
                        <label class="col-form-label col-lg-2">الوصف</label>
                        <div class="col-sm-10">
                            <textarea class="tinymce" id="descriptionAr" name="descriptionAr" placeholder="الوصف"></textarea>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-lg-2">Description</label>
                        <div class="col-lg-10">
                            <textarea class="tinymce" id="descriptionEn" name="descriptionEn" placeholder="Description"></textarea>
                        </div>
                    </div>

                    <div class="form-group row">
                        <div class="col-lg-10" id="product_details">
                        </div>
                    </div>
                </fieldset>

                <div class="card">
                    <div class="card-body">
                        <fieldset class="mb-3">
                            <legend class="text-uppercase font-size-sm font-weight-bold border-bottom">البلاد</legend>
                            <div class="form-group row">
                                <label class="col-form-label col-lg-2">بلد المنشأ</label>
                                <div class="col-sm-10">
                                    <select name="country_origin" class="form-control form-control-select2" data-fouc>
                                        <option value="">اختر بلد المنشأ</option>
                                        <?php
                                        foreach ($countriesOrigin as $country) { ?>
                                            <option value="<?php print $country['name']; ?>">
                                                <?php print $country['name']; ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-form-label col-lg-2">بلد المبيع</label>
                                <div class="col-sm-10">
                                    <select id="Country_sale_id" name="Country_sale_id"
                                        class="form-control form-control-select2" required>
                                        <option value="">اختر بلد المبيع</option>
                                        <?php
                                        if (isset($admin->Country_sale_id)) {
                                            foreach ($countries as $country) {
                                                if ((string) $country['_id'] === (string) $admin->Country_sale_id) { ?>
                                                    <option value="<?php echo $country['_id']; ?>" selected>
                                                        <?php echo $country['name']['AR']; ?>
                                                    </option>
                                                <?php }
                                            }
                                        } else {
                                            foreach ($countries as $country) { ?>
                                                <option value="<?php echo $country['_id']; ?>">
                                                    <?php echo $country['name']['AR']; ?>
                                                </option>
                                            <?php }
                                        } ?>
                                    </select>
                                </div>
                            </div>
                        </fieldset>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <fieldset class="mb-3">
                            <legend class="text-uppercase font-size-sm font-weight-bold">المتغيرات والأسعار</legend>

                            <div class="alert alert-info">
                                <i class="icon-info22"></i>
                                <strong>تعليمات:</strong>
                                <ul class="mb-0 mt-2">
                                    <li>قم بإضافة متغيرات المنتج مع تحديد السعر والكمية لكل متغير</li>
                                    <li>سيتم توليد رمز SKU تلقائياً لكل متغير بناءً على بيانات المنتج وخصائصه <strong>بالإنجليزية</strong></li>
                                    <li>مثال: المتغير الأساسي: <code>NIKRUN-123-BASE</code></li>
                                    <li>مثال: متغير أحمر كبير: <code>NIKRUN-123-REDLAR</code></li>
                                    <li>يمكنك تعديل رموز SKU يدوياً إذا لزم الأمر</li>
                                </ul>
                            </div>

                            <div id="attributes_container">
                            </div>

                            <button type="button" id="add_variant" class="btn btn-primary mt-3">
                                <i class="icon-plus3 mr-2"></i>
                                إضافة متغير جديد
                            </button>

                            <div id="variants_container" class="mt-4">
                            </div>
                        </fieldset>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <fieldset class="mb-3">
                            <legend class="text-uppercase font-size-sm font-weight-bold border-bottom">خصم</legend>
                            <div class="form-group row">
                                <label class="col-form-label col-lg-2">نوع الخصم</label>
                                <div class="col-sm-10">
                                    <select id="offerType" name="offer_type" class="custom-select"
                                        onchange="toggleOfferFields()">
                                        <option value="" selected>لا يوجد عرض</option>
                                        <option value="percent">نسبة</option>
                                        <option value="value">قيمة</option>
                                    </select>
                                </div>
                            </div>

                            <div id="offerValueField" class="form-group row" style="display: none;">
                                <label class="col-form-label col-lg-2">قيمة الخصم</label>
                                <div class="col-sm-10">
                                    <input type="number" class="form-control" name="offer_value"
                                        placeholder="قيمة الخصم" min="0" step="0.01">
                                </div>
                            </div>

                            <div id="offerPercentField" class="form-group row" style="display: none;">
                                <label class="col-form-label col-lg-2">نسبة الخصم</label>
                                <div class="col-sm-10 input-group">
                                    <input type="number" class="form-control" name="offer_percentage"
                                        placeholder="نسبة الخصم" min="0" max="100" step="0.01">
                                    <div class="input-group-append">
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                            </div>
                        </fieldset>
                        <fieldset class="mb-3">
                            <legend class="text-uppercase font-size-sm font-weight-bold border-bottom">الضمان</legend>
                            <div class="form-group row">
                                <label for="guarantee" class="col-form-label col-lg-2 text-left">الضمان</label>
                                <div class="col-sm-10">
                                    <select name="guarantee" id="guarantee" class="form-control form-control-select2"
                                        data-fouc>
                                        <option value="" selected>لا يوجد ضمان</option>
                                        <?php foreach ($guarantees as $guarantee) { ?>
                                            <option value="<?php echo $guarantee['_id']; ?>">
                                                <?php echo $guarantee['title']['AR']; ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                        </fieldset>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body">
                        <fieldset class="mb-3">
                            <legend class="text-uppercase font-size-sm font-weight-bold border-bottom">الصور</legend>
                            <div class="form-group row">
                                <label class="col-lg-2 col-form-label font-weight-semibold">الصورة المصغرى</label>
                                <div class="col-sm-10">
                                    <input type="file" class="file-input" required name="img"
                                        onchange="handleThumbnailChange(this)" data-show-caption="false"
                                        data-show-upload="false" data-fouc id="thumbnailInput">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-lg-2 col-form-label font-weight-semibold">الصور</label>
                                <div class="col-lg-10">
                                    <input type="file" class="file-input-ajax" name="imgs[]" multiple="multiple"
                                        id="imagesInput" accept="image/*" data-show-upload="false"
                                        data-show-caption="false" data-show-preview="false"
                                        
                                    data-fouc
                                    onchange="handleMulitFileChange(this)">

                                    <div class="preview-container" id="preview"></div>
                                </div>
                            </div>
                        </fieldset>
                    </div>
                </div>



                <div class="card">
                    <div class="card-body">
                        <fieldset class="mb-3">
                            <legend class="text-uppercase font-size-sm font-weight-bold border-bottom">الايقونات
                            </legend>
                            <div class="form-group row">
                                <label for="icons-select" class="col-form-label col-lg-2 text-left">الايقونات</label>
                                <div class="col-sm-10">
                                    <select name="icons[]" class="form-control form-control-select2" multiple="multiple"
                                        id="icons-select">
                                        <?php foreach ($icons as $icon) { ?>
                                            <option value="<?php echo $icon['_id']; ?>"
                                                data-id="<?php echo $icon['_id']; ?>">
                                                <?php echo htmlspecialchars($icon['title']['AR']); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                        </fieldset>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <fieldset class="mb-3">
                            <legend class="text-uppercase font-size-sm font-weight-bold border-bottom">البادج في الاعلى
                            </legend>
                            <div class="form-group row">
                                <label for="badge_up" class="col-form-label col-lg-2 text-left">البادج في الأعلى</label>
                                <div class="col-sm-10">
                                    <select name="badge_up" id="badge_up" class="form-control form-control-select2"
                                        data-fouc>
                                        <option value="" selected>اختر بادج</option>
                                        <?php foreach ($badge_ups as $badge_up) { ?>
                                            <option value="<?php echo $badge_up['_id']; ?>">
                                                <?php echo htmlspecialchars($badge_up['title']['AR'], ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>

                        </fieldset>

                        <fieldset class="mb-3">
                            <legend class="text-uppercase font-size-sm font-weight-bold border-bottom">البادج في الأسفل
                            </legend>
                            <div class="card">
                                <div class="card-body">

                                    <fieldset class="mb-3">
                                        <div class="form-group row">
                                            <label for="badge-downs-select"
                                                class="col-form-label col-lg-2 text-left">البادج في
                                                الأسفل</label>
                                            <div class="col-sm-10">
                                                <select name="badge_downs[]" class="form-control" multiple="multiple"
                                                    id="badge-downs-select">
                                                    <?php foreach ($badge_downs as $badge_down) {
                                                        $imagePath = '../images/' . htmlspecialchars($badge_down['image'], ENT_QUOTES, 'UTF-8'); ?>
                                                        <option value="<?php echo $badge_down['_id']; ?>">
                                                            <?php echo htmlspecialchars($badge_down['title']['AR']); ?>
                                                        </option>
                                                    <?php } ?>
                                                </select>
                                            </div>
                                        </div>
                                    </fieldset>
                                </div>
                            </div>
                        </fieldset>
                    </div>
                </div>


                <div class="card">
                    <div class="card-body">
                        <fieldset class="mb-3">
                            <legend class="text-uppercase font-size-sm font-weight-bold border-bottom">السيو (SEO)
                            </legend>
                            <div class="form-group row">
                                <label for="seo_title" class="col-form-label col-lg-2 text-left">عنوان السيو</label>
                                <div class="col-sm-10">
                                    <input type="text" name="seo_title" id="seo_title" class="form-control"
                                        placeholder="أدخل عنوان السيو">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="seo_description" class="col-form-label col-lg-2 text-left">وصف السيو</label>
                                <div class="col-sm-10">
                                    <textarea name="seo_description" id="seo_description" class="form-control"
                                        placeholder="أدخل وصف السيو" rows="3"></textarea>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label for="seo_keywords" class="col-form-label col-lg-2 text-left">كلمات
                                    مفتاحية</label>
                                <div class="col-sm-10">
                                    <input type="text" name="seo_keywords" id="seo_keywords" class="form-control"
                                        placeholder="أدخل الكلمات المفتاحية مفصولة بفواصل">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-lg-2 col-form-label font-weight-semibold">الصورة</label>
                                <div class="col-sm-10">
                                    <input type="file" class="file-input" name="seo_img" accept="image/*"
                                        onchange="handleFileChange(this)" data-show-caption="false"
                                        data-show-upload="false" data-fouc>
                                </div>
                            </div>
                        </fieldset>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <fieldset class="mb-3">
                            <legend class="text-uppercase font-size-sm font-weight-bold">تفاصيل المنتج</legend>
                            <div id="details_container">
                            </div>
                        </fieldset>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" name="add" value="1" class="btn btn-primary">إضافة منتج</button>
                </div>
    </form>
</div>

<script>
    $(document).ready(function () {
        $('.tokenfield').tokenfield({
            delimiter: ',',
            beautify: false
        });
    });
</script>

<script>
    function toggleOfferFields() {
        var offerType = document.getElementById('offerType').value;
        var offerValueField = document.getElementById('offerValueField');
        var offerPercentField = document.getElementById('offerPercentField');
        var offerValueInput = document.querySelector('input[name="offer_value"]');
        var offerPercentInput = document.querySelector('input[name="offer_percentage"]');

        offerValueInput.removeAttribute('required');
        offerPercentInput.removeAttribute('required');

        if (offerType === 'value') {
            offerValueField.style.display = 'flex';
            offerPercentField.style.display = 'none';
            offerValueInput.setAttribute('required', 'required');
            offerPercentInput.value = '';
        } else if (offerType === 'percent') {
            offerValueField.style.display = 'none';
            offerPercentField.style.display = 'flex';
            offerPercentInput.setAttribute('required', 'required');
            offerValueInput.value = '';
        } else {
            offerValueField.style.display = 'none';
            offerPercentField.style.display = 'none';
            offerValueInput.value = '';
            offerPercentInput.value = '';
        }
    }

</script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var isBasic = <?php echo $admin->is_basic; ?>;
        function handleRadioChange() {
            var isForMeSelected = document.querySelector('input[name="for_me"]:checked').value;
            var vendorDropdown = document.getElementById('vendorDropdown');
            var sellerSelect = vendorDropdown.querySelector('select');

            if (isForMeSelected === '0') {
                vendorDropdown.style.display = 'block';
                sellerSelect.removeAttribute('disabled');
                sellerSelect.setAttribute('required', 'required');
            } else {
                vendorDropdown.style.display = 'none';
                sellerSelect.setAttribute('disabled', 'disabled');
                sellerSelect.removeAttribute('required');
            }
        }


        if (isBasic === 0) {
            document.getElementById('for_seller').checked = true;
            document.getElementById('vendorDropdown').style.display = 'none';
        } else {
            handleRadioChange();
        }

        var radios = document.querySelectorAll('input[name="for_me"]');
        radios.forEach(function (radio) {
            radio.addEventListener('change', handleRadioChange);
        });
    });

</script>


<script>
    $(document).ready(function () {
        $('#badge-downs-select').select2({
            templateResult: formatOption,
            templateSelection: formatSelection
        });

        function formatOption(option) {
            if (!option.id) return option.text;

            const imageUrl = $(option.element).data('image');
            const type = $(option.element).data('type');

            if (type === 'image') {
                return $(
                    `<span><img src="${imageUrl}" style="width: 30px; height: 30px; margin-right: 10px;"> ${option.text}</span>`
                );
            }

            return option.text;
        }

        function formatSelection(option) {
            const imageUrl = $(option.element).data('image');
            const type = $(option.element).data('type');

            if (type === 'image') {
                return $(
                    `<span><img src="${imageUrl}" style="width: 20px; height: 20px; margin-right: 10px;"> ${option.text}</span>`
                );
            }

            return option.text;
        }
    });
</script>

<script>
    let images = []; 

    async function handleMulitFileChange(input) {
        const files = Array.from(input.files);

        if (files.length > 0) {
            const convertedFiles = [];
            for (const file of files) {
                try {
                    const { blob } = await convertToWebP(file);

                    const newFileName = file.name.replace(/\.[^/.]+$/, "") + '_converted.webp';
                    const webpFile = new File([blob], newFileName, { type: 'image/webp' });

                    convertedFiles.push(webpFile);
                    images.push(webpFile);

                    displayImagePreview(webpFile);
                } catch (error) {
                    console.error('فشل تحويل الصورة إلى WebP:', error);
                }
            }

            updateInputFiles(input);
        } else {
            console.error("لم يتم تحديد أي صورة.");
        }
    }

    function displayImagePreview(file) {
        const previewContainer = document.getElementById("preview");

        const div = document.createElement("div");
        div.classList.add("image-preview");
        div.dataset.fileName = file.name; // حفظ اسم الملف كسمة للعنصر

        const img = document.createElement("img");
        img.src = URL.createObjectURL(file);
        div.appendChild(img);

        const removeBtn = document.createElement("button");
        removeBtn.innerText = "×";
        removeBtn.classList.add("remove-btn");
        removeBtn.onclick = () => {
            // حذف الملف من مصفوفة الصور
            const index = images.findIndex(image => image.name === file.name);
            if (index !== -1) {
                images.splice(index, 1);
            }
            div.remove(); // إزالة العنصر من العرض
        };
        div.appendChild(removeBtn);

        const sizeDiv = document.createElement("div");
        sizeDiv.classList.add("image-size");
        sizeDiv.textContent = formatFileSize(file.size);
        div.appendChild(sizeDiv);

        previewContainer.appendChild(div);
    }

    function updateInputFiles(input) {
        // تحديث ملفات الإدخال باستخدام المصفوفة الحالية للصور
        const fileList = new DataTransfer();
        images.forEach(img => fileList.items.add(img));
        input.files = fileList.files;
    }

    async function handleThumbnailChange(input) {
        const file = input.files[0];

        if (file) {
            try {
                const { blob } = await convertToWebP(file);

                const newFileName = file.name.replace(/\.[^/.]+$/, "") + '_converted.webp';
                const webpFile = new File([blob], newFileName, { type: 'image/webp' });

                displayThumbnailPreview(webpFile);
            } catch (error) {
                console.error('فشل تحويل الصورة إلى WebP:', error);
            }
        } else {
            console.error("لم يتم تحديد أي صورة.");
        }
    }

    function displayThumbnailPreview(file) {
        const previewContainer = document.getElementById("thumbnailPreview");

        const div = document.createElement("div");
        div.classList.add("image-preview");
        div.dataset.fileName = file.name;

        const img = document.createElement("img");
        img.src = URL.createObjectURL(file);
        div.appendChild(img);

        const removeBtn = document.createElement("button");
        removeBtn.innerText = "×";
        removeBtn.classList.add("remove-btn");
        removeBtn.onclick = () => {
            div.remove();
        };
        div.appendChild(removeBtn);

        previewContainer.innerHTML = '';
        previewContainer.appendChild(div);
    }
</script>

<style>
    .preview-container {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 10px;
}

.image-preview {
    position: relative;
    width: 120px; /* ✅ تحديد العرض */
    height: 120px; /* ✅ تحديد الارتفاع */
    overflow: hidden;
    border-radius: 8px;
    border: 1px solid #ccc;
}

.image-preview img {
    width: 100%;  
    height: 100%;
    object-fit: cover;
    border-radius: 8px;
}

.remove-btn {
    position: absolute;
    top: -5px;
    right: -5px;
    background: red;
    color: white;
    border: none;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    font-size: 14px;
    cursor: pointer;
}

</style>

<script>
    const countryCurrencies = {
        <?php
        foreach ($countries as $country) {
            echo "'" . $country['_id'] . "': {" .
                "AR: '" . ($country['currency']['AR'] ?? '$') . "'," .
                "EN: '" . ($country['currency']['EN'] ?? '$') . "'" .
                "},";
        }
        ?>
    };

    function updateCurrencySymbols(countryId) {
        const currency = countryCurrencies[countryId] || { AR: '$', EN: '$' };
        const currencySymbol = currency.AR; // يمكنك استخدام AR أو EN حسب تفضيلات النظام
        
        // تحديث جميع رموز العملة في المتغيرات الموجودة
        $('.currency-symbol').text(currencySymbol);
    }

    // إضافة مستمع حدث لتغيير البلد
    $(document).ready(function() {
        $('#Country_sale_id').on('change', function() {
            const countryId = $(this).val();
            updateCurrencySymbols(countryId);
        });

        // تحديث العملة عند تحميل الصفحة إذا كان هناك بلد محدد مسبقاً
        const initialCountryId = $('#Country_sale_id').val();
        if (initialCountryId) {
            updateCurrencySymbols(initialCountryId);
        }


    });



    // دالة توليد SKU للمتغيرات
    function generateVariantSKU(variantId) {
        // إنشاء SKU أساسي بناءً على بيانات المنتج
        const brandSelect = $('select[name="brand_id"]');
        const nameEn = $('input[name="nameEn"]').val();
        const productNumber = <?php echo $nextProductNumber; ?>;
        
        let brandPrefix = '';
        if (brandSelect.val()) {
            const brandName = brandSelect.find('option:selected').text();
            brandPrefix = brandName.substring(0, 3).toUpperCase().replace(/[^A-Z]/g, '');
        }
        
        let namePrefix = '';
        if (nameEn) {
            namePrefix = nameEn.substring(0, 3).toUpperCase().replace(/[^A-Z]/g, '');
        }
        
        // تجميع البادئات مع التأكد من عدم وجود خطوط زائدة
        let baseParts = [];
        if (brandPrefix) baseParts.push(brandPrefix);
        if (namePrefix) baseParts.push(namePrefix);
        
        const baseSku = baseParts.length > 0 ? baseParts.join('') + '-' + productNumber : 'PRD-' + productNumber;
        
        let variantSku = '';
        if (variantId === 'base') {
            variantSku = baseSku + '-BASE';
            $('#base_variant_sku').val(variantSku);
        } else {
            // للمتغيرات، نحاول استخدام خصائص المتغير لتوليد رمز مميز (بالإنجليزية)
            const variantCard = $(`.variant-card[data-variant-id="${variantId}"]`);
            let variantSuffix = '';
            
            // محاولة استخراج معلومات من الخصائص المحددة (بالإنجليزية)
            const attributeBadges = variantCard.find('.selected-attributes .badge');
            if (attributeBadges.length > 0) {
                let attributesText = '';
                attributeBadges.each(function() {
                    const valueNameEn = $(this).find('.value-name-en').val();
                    if (valueNameEn) {
                        // تنظيف الاسم الإنجليزي وأخذ أول 3 أحرف
                        const cleanName = valueNameEn.replace(/[^A-Za-z0-9]/g, '').substring(0, 3).toUpperCase();
                        attributesText += cleanName;
                        console.log('SKU Generation - Value EN:', valueNameEn, 'Cleaned:', cleanName);
                    }
                });
                if (attributesText) {
                    variantSuffix = attributesText.substring(0, 6); // أقصى 6 أحرف
                }
            }
            
            // إذا لم نحصل على معلومات من الخصائص، نستخدم رقم عشوائي
            if (!variantSuffix) {
                variantSuffix = 'V' + Math.random().toString(36).substr(2, 3).toUpperCase();
            }
            
            variantSku = baseSku + '-' + variantSuffix;
            $('#variant_sku_' + variantId).val(variantSku);
        }
    }
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form[name="CMS_FORM"]');
    
    form.addEventListener('submit', function(e) {
        e.preventDefault(); // منع الإرسال التلقائي للنموذج
        
        // التحقق من محتوى المحررين
        const arContent = tinymce.get('descriptionAr').getContent();
        const enContent = tinymce.get('descriptionEn').getContent();
        
        // التحقق من أن المحتوى غير فارغ
        if (!arContent.trim()) {
            alert('الرجاء إدخال الوصف باللغة العربية');
            tinymce.get('descriptionAr').focus();
            return;
        }
        
        if (!enContent.trim()) {
            alert('Please enter the description in English');
            tinymce.get('descriptionEn').focus();
            return;
        }
        
        // تحديث محتوى textarea
        tinymce.get('descriptionAr').save();
        tinymce.get('descriptionEn').save();
        
        // إضافة حقل add إلى النموذج
        const addInput = document.createElement('input');
        addInput.type = 'hidden';
        addInput.name = 'add';
        addInput.value = '1';
        form.appendChild(addInput);
        
        // إرسال النموذج
        form.submit();
    });
});
</script>
