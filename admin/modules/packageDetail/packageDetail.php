<?php
require_once realpath(__DIR__ . '/../../../models/Package.php');
require_once realpath(__DIR__ . '/../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../models/AttributeClass.php');
require_once realpath(__DIR__ . '/../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../models/Localization.php');
require_once realpath(__DIR__ . '/../../../models/Country.php');
require_once realpath(__DIR__ . '/../../../models/AttributeValue.php');

$id = $_GET['id'] ?? null;
$categories = Category::getCategoryByCondition($mongoDBConnection, ['parent' => null]);

if ($id) {
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $package = Package::getPackageByCondition($mongoDBConnection, $condition)[0];
    $packageCountry = (string) $package['country_sale_id'];
    $packageProducts = $package['products'];
}
$country = Country::getCountryByCondition($mongoDBConnection, ['_id' => $package['country_sale_id']]);
$countries = Country::getCountryArrayByCondition($mongoDBConnection, []);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $selectedOption = $_POST['selected_option'];
    list($productId, $variantId) = strpos($selectedOption, ':') !== false ? explode(':', $selectedOption) : [$selectedOption, null];

    $productObject = ['product' => new MongoDB\BSON\ObjectId($productId)];
    if ($variantId) {
        $productObject['variant'] = new MongoDB\BSON\ObjectId($variantId);
    }

    Package::updateData(
        $mongoDBConnection,
        ['_id' => new MongoDB\BSON\ObjectId($package['_id'])],
        ['products' => $productObject],
        '$push'
    );

    if ($variantId) {
        // Product::updateData(
        //     $mongoDBConnection,
        //     [
        //         '_id' => new MongoDB\BSON\ObjectId($productId),
        //         'variants._id' => new MongoDB\BSON\ObjectId($variantId)
        //     ],
        //     ['variants.$.packagePrice' => (float) $_POST['price']],
        //     '$set'
        // );
    }

    header('Location: index.php?cmd=' . $_GET["cmd"] . '&id=' . $_GET['id'] . '&success=1');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {
    $localization = new Localization($_POST['nameAr'], $_POST['nameEn']);
    $currentDateTime = date('Y-m-d H:i:s');
    try {
        $id = $_POST['edit'];
        $update_arr = [
            'name' => $localization->toArray(),
            'price' => (float) $_POST['price'],
            'start_date' => $_POST['start_date'],
            'end_date' => $_POST['end_date'],
            'country_sale_id' => new MongoDB\BSON\ObjectId($_POST['country_sale_id']),
            'status' => (int) $_POST['status'],
            'updated_at' => $currentDateTime
        ];
        
        $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
        Package::updateData($mongoDBConnection, $condition, $update_arr, '$set');
        
        header('Location: index.php?cmd=' . $_GET["cmd"] . '&id=' . $_GET["id"] . '&success=1');
        exit;
    } catch (Exception $e) {
        error_log($e->getMessage());
        header('Location: index.php?cmd=' . $_GET["cmd"] . '&error=1');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    $productId = $_POST['product_id'];
    $variantId = $_POST['variant_id'];

    $pullCondition = ['product' => new MongoDB\BSON\ObjectId($productId)];
    if ($variantId) {
        $pullCondition['variant'] = new MongoDB\BSON\ObjectId($variantId);
    }

    Offer::updateData(
        $mongoDBConnection,
        ['_id' => new MongoDB\BSON\ObjectId($package['_id'])],
        ['products' => $pullCondition],
        '$pull'
    );

    if ($variantId) {
        // Product::updateData(
        //     $mongoDBConnection,
        //     [
        //         '_id' => new MongoDB\BSON\ObjectId($productId),
        //         'variants._id' => new MongoDB\BSON\ObjectId($variantId)
        //     ],
        //     ['variants.$.packagePrice' => null],
        //     '$set'
        // );
    }

    header('Location: index.php?cmd=' . $_GET["cmd"] . '&id=' . $_GET['id'] . '&success=1');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_price'])) {
    $productId = $_POST['edit_price_product_id'];
    $variantId = $_POST['edit_price_variant_id'];
    $newPrice = (float) $_POST['new_price'];

    try {
        Product::updateData(
            $mongoDBConnection,
            [
                '_id' => new MongoDB\BSON\ObjectId($productId),
                'variants._id' => new MongoDB\BSON\ObjectId($variantId)
            ],
            ['variants.$.packagePrice' => $newPrice],
            '$set'
        );

        header('Location: index.php?cmd=' . $_GET["cmd"] . '&id=' . $_GET['id'] . '&success=1');
        exit;
    } catch (Exception $e) {
        error_log($e->getMessage());
        header('Location: index.php?cmd=' . $_GET["cmd"] . '&id=' . $_GET['id'] . '&error=1');
        exit;
    }
}
?>

<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-stack-text mr-2"></i> <span class="font-weight-semibold">الباكج</span></h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-stack-text"></i></a>
        </div>
        <div class="d-flex justify-content-center">
            <a href="index.php?cmd=packges" class="btn btn-link btn-float text-body mr-2">
                <i class="icon-arrow-right8"></i> <span>العودة للباكجات</span>
            </a>
            <a href="#" data-toggle="modal" data-target="#add_product_popup" class="btn btn-link btn-float text-body">
                <i class="icon-add"></i> <span>إضافة منتج</span>
            </a>
        </div>
    </div>
</div>

<div class="page-content">
    <div class="content-wrapper">
        <div class="content-inner">
            <div class="content pt-0">
                <div class="card-header"></div>
                <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal"
                    runat="server">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <fieldset class="mb-3">
                                <legend class="text-uppercase font-size-sm font-weight-bold border-bottom pb-2">
                                    معلومات الباكج
                                </legend>

                                <div class="form-group row mb-3">
                                    <label class="col-form-label col-lg-2">الاسم بالعربي</label>
                                    <div class="col-sm-10">
                                        <div class="input-group">
                                            <span class="input-group-prepend">
                                                <span class="input-group-text"><i class="icon-bookmark"></i></span>
                                            </span>
                                            <input type="text" name="nameAr"
                                                value="<?php echo htmlspecialchars($package['name']['AR'], ENT_QUOTES, 'UTF-8'); ?>"
                                                required class="form-control" placeholder="الاسم بالعربي">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label class="col-form-label col-lg-2">الاسم بالانجليزي</label>
                                    <div class="col-sm-10">
                                        <div class="input-group">
                                            <span class="input-group-prepend">
                                                <span class="input-group-text"><i class="icon-bookmark"></i></span>
                                            </span>
                                            <input type="text" name="nameEn"
                                                value="<?php echo htmlspecialchars($package['name']['EN'], ENT_QUOTES, 'UTF-8'); ?>"
                                                required class="form-control" placeholder="الاسم بالانجليزي">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label class="col-form-label col-lg-2">بداية الباكج</label>
                                    <div class="col-sm-10">
                                        <div class="input-group">
                                            <span class="input-group-prepend">
                                                <span class="input-group-text"><i class="icon-calendar"></i></span>
                                            </span>
                                            <input type="datetime-local" name="start_date"
                                                value="<?php echo date('Y-m-d\TH:i', strtotime($package['start_date'])); ?>"
                                                required class="form-control">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label class="col-form-label col-lg-2">نهاية الباكج</label>
                                    <div class="col-sm-10">
                                        <div class="input-group">
                                            <span class="input-group-prepend">
                                                <span class="input-group-text"><i class="icon-calendar"></i></span>
                                            </span>
                                            <input type="datetime-local" name="end_date"
                                                value="<?php echo date('Y-m-d\TH:i', strtotime($package['end_date'])); ?>"
                                                required class="form-control">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label class="col-form-label col-lg-2">سعر الباكج</label>
                                    <div class="col-sm-10">
                                        <div class="input-group">
                                            <span class="input-group-prepend">
                                                <span class="input-group-text"><i class="icon-coin-dollar"></i></span>
                                            </span>
                                            <input type="number" name="price" step="0.01" min="0"
                                                value="<?php echo htmlspecialchars($package['price'], ENT_QUOTES, 'UTF-8'); ?>"
                                                required class="form-control" placeholder="سعر الباكج">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label class="col-form-label col-lg-2">بلد المبيع</label>
                                    <div class="col-sm-10">
                                        <input type="hidden" name="country_sale_id" value="<?php echo $package['country_sale_id']; ?>">
                                        <input type="text" 
                                               class="form-control" 
                                               value="<?php echo $country[0]['name']['AR']; ?>" 
                                               readonly>
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label class="col-form-label col-lg-2">الحالة</label>
                                    <div class="col-sm-10">
                                        <select name="status" class="form-control" required>
                                            <option value="1" <?php echo $package['status'] == 1 ? 'selected' : ''; ?>>نشط</option>
                                            <option value="0" <?php echo $package['status'] == 0 ? 'selected' : ''; ?>>غير نشط</option>
                                        </select>
                                    </div>
                                </div>
                            </fieldset>
                        </div>
                    </div>
                    <div class="text-right mt-4">
                        <button type="submit" name="edit"
                            value="<?php echo htmlspecialchars($package['_id']->__toString(), ENT_QUOTES, 'UTF-8'); ?>"
                            class="btn btn-primary btn-lg">حفظ التعديلات</button>
                    </div>
                </form>
            </div>

            <?php if (count($packageProducts) > 0): ?>
                <div class="content-wrapper">
                    <div class="content-inner">
                        <div class="content pt-0">
                            <div class="card">
                                <div class="card-header bg header-elements-inline">
                                    <h5 class="card-title font-weight-semibold">منتجات الباكج</h5>
                                    <div class="header-elements">
                                        <div class="list-icons">
                                            <a class="list-icons-item" data-action="collapse"></a>
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive collapse show">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr class="bg-light">
                                                <th width="80" class="text-center">المنتج</th>
                                                <th style="min-width: 200px;">التفاصيل</th>
                                                <th style="min-width: 150px;">الخصائص</th>
                                                <th width="100" class="text-center">الإجراءات</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($packageProducts as $packageProduct): ?>
                                                <?php
                                                $productId = (string) $packageProduct['product'];
                                                $variantId = isset($packageProduct['variant']) ? (string) $packageProduct['variant'] : null;
                                                $conditionProduct = ['_id' => new MongoDB\BSON\ObjectId($productId)];
                                                $product = Product::getProductByCondition($mongoDBConnection, $conditionProduct);

                                                if (!empty($product)) {
                                                    $product = $product[0];
                                                    $variant = null;

                                                    if ($variantId && isset($product['variants'])) {
                                                        foreach ($product['variants'] as $v) {
                                                            if ((string) $v['_id'] == $variantId) {
                                                                $variant = $v;
                                                                break;
                                                            }
                                                        }
                                                    }
                                                ?>
                                                    <tr>
                                                        <td class="text-center">
                                                            <div class="position-relative">
                                                                <img src="../images/<?php echo htmlspecialchars($product['main_image'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                    class="rounded-circle shadow-sm" width="60" height="60" 
                                                                    style="object-fit: cover;" alt="">
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <h6 class="mb-1 font-weight-semibold">
                                                                <a href="index.php?cmd=product&id=<?php echo htmlspecialchars($product['_id'], ENT_QUOTES, 'UTF-8'); ?>" class="text-primary">
                                                                    <?php echo htmlspecialchars($product['name']['AR'], ENT_QUOTES, 'UTF-8'); ?>
                                                                </a>
                                                            </h6>
                                                            <div class="text-muted font-size-sm">
                                                                 رقم المنتج: <?php echo htmlspecialchars($product['product_number'], ENT_QUOTES, 'UTF-8'); ?>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <?php
                                                            if ($variant && isset($variant['attributes']) && !empty($variant['attributes'])) {
                                                                $attributeTexts = [];
                                                                foreach ($variant['attributes'] as $attr) {
                                                                    $attributeId = (string) $attr['attribute'];
                                                                    $valueId = (string) $attr['value'];
                                                                    
                                                                    $attributeCondition = ['_id' => new MongoDB\BSON\ObjectId($attributeId)];
                                                                    $valueCondition = ['_id' => new MongoDB\BSON\ObjectId($valueId)];
                                                                    
                                                                    $attribute = AttributeClass::getAttributeArrayByCondition($mongoDBConnection, $attributeCondition);
                                                                    $attributeValue = AttributeValue::getAttributeValuesArrayByCondition($mongoDBConnection, $valueCondition);
                                                                    
                                                                    if (!empty($attribute) && !empty($attributeValue)) {
                                                                        $attributeTexts[] = '<span class="badge badge-light">' . 
                                                                            $attribute[0]['name']['AR'] . ': ' . 
                                                                            $attributeValue[0]['name']['AR'] . '</span>';
                                                                    }
                                                                }
                                                                echo implode(' ', $attributeTexts);
                                                            } else {
                                                                echo '<span class="badge badge-light">بدون خصائص</span>';
                                                            }
                                                            ?>
                                                        </td>
                                                        <td class="text-center">
                                                            <button type="button" 
                                                                class="btn btn-outline-danger btn-sm"
                                                                data-toggle="modal"
                                                                data-target="#deleteConfirmationModal"
                                                                data-product-id="<?php echo htmlspecialchars($productId, ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-variant-id="<?php echo htmlspecialchars($variantId, ENT_QUOTES, 'UTF-8'); ?>">
                                                                <i class="icon-trash"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                <?php
                                                }
                                                ?>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Popup Confirmation Modal -->
                <div id="deleteConfirmationModal" class="modal fade" tabindex="-1" role="dialog"
                    aria-labelledby="deleteConfirmationLabel" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="deleteConfirmationLabel">تأكيد الحذف</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <p>هل أنت متأكد أنك تريد حذف هذا المنتج من الباكج؟</p>
                            </div>
                            <div class="modal-footer">
                                <form method="POST" action="">
                                    <input type="hidden" name="product_id" id="product_id_to_delete" value="">
                                    <input type="hidden" name="variant_id" id="variant_id_to_delete" value="">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                                    <button type="submit" name="delete_product" class="btn btn-danger">تأكيد الحذف</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="add_product_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إضافة منتج للعرض</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="add_product_form" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <input type="hidden" name="add_product" value="1">
                <input type="hidden" name="selected_option" id="selected_option">
                <div class="modal-body">
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">صنف</label>
                        <select class="custom-select col-sm-9 form-control-select2" name="category_id[]"
                            onchange="AppendCategory(this.value, 1);" required>
                            <option value="" selected>اختر صنف</option>
                            <?php
                            foreach ($categories as $category) {
                                $categoryId = $category['_id']->__toString();
                                echo '<option value="' . $categoryId . '">' . $category['name']['AR'] . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div id="categories_1"></div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">المنتجات</label>
                        <div class="col-sm-9">
                            <select id="products_dropdown_add_product_modal" class="form-control form-control-select2"
                                required>
                                <option value="" selected>اختر منتج</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">المتغيرات</label>
                        <div class="col-sm-9">
                            <select id="variants_dropdown_add_product_modal" class="form-control form-control-select2">
                                <option value="" selected>اختر متغير</option>
                            </select>
                        </div>
                    </div>

                  
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">اغلاق</button>
                    <button type="submit" class="btn btn-primary">اضافة</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script type="text/javascript">
    var packageCountry = <?php echo json_encode($packageCountry); ?>;

    $(document).ready(function () {
        $('#products_dropdown_add_product_modal').on('change', function () {
            var selectedOption = $(this).find('option:selected');
            var selectedValue = selectedOption.val();
            var selectedPrice = selectedOption.data('price');
            var selectedOfferPrice = selectedOption.data('package-price');
            $('#product_price').val(selectedOfferPrice || selectedPrice);

            $('#selected_option').val(selectedValue);

            loadVariants(selectedValue);
        });

        $('#variants_dropdown_add_product_modal').on('change', function () {
            var selectedProductId = $('#products_dropdown_add_product_modal').val();
            var selectedVariantId = $(this).val();

            if (selectedVariantId) {
                $('#selected_option').val(selectedProductId + ':' + selectedVariantId);
            } else {
                $('#selected_option').val(selectedProductId);
            }
        });

        if ($.fn.select2) {
            $('.form-control-select2').select2({
                dropdownParent: $('#add_product_popup')
            });
        }
    });

    function AppendCategory(x, y) {
        if (!x) return;

        let category_depth = y + 1;
        while ($("#categories_" + category_depth).length > 0) {
            $("#categories_" + category_depth).remove();
            category_depth++;
        }

        $.ajax({
            type: 'POST',
            dataType: "json",
            data: { 'id': x },
            url: "modules/ajax/categories/ajax_categories.php",
            success: function (response) {
                if (response.length === 0) {
                    loadProducts(x);
                    return;
                }

                let options = '<option value="">اختر</option>';
                for (let i = 0; i < response.data.length; i++) {
                    const id = response.data[i].id;
                    const name = response.data[i].name.AR;
                    options += `<option value="${id}">${name}</option>`;
                }

                $("#categories_" + y).append(`
                    <div id="categories_${category_depth}">
                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">صنف</label>
                            <select class="form-control-select2 custom-select col-sm-9" name="category_id[]" onchange="AppendCategory(this.value, ${category_depth})">
                                ${options}
                            </select>
                        </div>
                    </div>
                `);

                var newSelectElement = $('#categories_' + (y + 1)).find('.form-control-select2');
                if ($.fn.select2) {
                    newSelectElement.select2({
                        dropdownParent: $('#add_product_popup'),
                        width: '100%'
                    });
                }
                loadProducts(x);
            }
        });
    }

    function loadProducts(categoryId) {
        $.ajax({
            type: 'POST',
            dataType: "json",
            data: {
                'category_id': categoryId,
                'country_sale_id': packageCountry
            },
            url: "modules/ajax/products/ajax_products.php",
            success: function (response) {
                var productOptions = '<option value="" selected>اختر منتج</option>';

                if (response.products && response.products.length > 0) {
                    response.products.forEach(function (product) {
                        productOptions += `<option value="${product._id.oid}">${product.name.AR}</option>`;
                    });
                } else {
                    productOptions += '<option value="" disabled>لا يوجد منتجات لهذا الصنف</option>';
                }

                $('#products_dropdown_add_product_modal').html(productOptions).trigger('change');
            },
            error: function (xhr, status, error) {
                console.error("Error loading products:", error);
            }
        });
    }

    function loadVariants(productId) {
        $.ajax({
            type: 'POST',
            dataType: "json",
            data: {
                'product_id': productId
            },
            url: "modules/ajax/products/ajax_variants.php",
            success: function (response) {
                if (response.variants && response.variants.length > 0) {
                    var variantOptions = '<option value="" selected>اختر متغير</option>';
                    response.variants.forEach(function (variant) {
                        variantOptions += `<option value="${variant._id.$oid}">${variant.display_text}</option>`;
                    });
                    $('#variants_dropdown_add_product_modal').attr('required', true);
                } else {
                    variantOptions = '<option value="" selected>اختر متغير</option>';
                    variantOptions += '<option value="" disabled>بدون خصائص</option>';
                    $('#variants_dropdown_add_product_modal').removeAttr('required');
                }

                $('#variants_dropdown_add_product_modal').html(variantOptions).trigger('change');

                var selectedVariantId = $('#variants_dropdown_add_product_modal').val();
                if (selectedVariantId) {
                    $('#selected_option').val(productId + ':' + selectedVariantId);
                } else {
                    $('#selected_option').val(productId);
                }
            },
            error: function (xhr, status, error) {
                console.error("Error loading variants:", error);
            }
        });
    }

    $('#add_product_form').on('submit', function (e) {
        e.preventDefault();
        console.log($('#selected_option').val());
        this.submit();
    });
</script>

<script>
    $('#deleteConfirmationModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var productId = button.data('product-id');
        var variantId = button.data('variant-id');
        var modal = $(this);
        modal.find('#product_id_to_delete').val(productId);
        modal.find('#variant_id_to_delete').val(variantId);
    });

    $(document).ready(function () {
        $('#add_product_popup').on('shown.bs.modal', function () {
            setTimeout(function () {
                if ($.fn.select2) {
                    $('#add_product_popup').find('.form-control-select2').select2({
                        dropdownParent: $('#add_product_popup'),
                        width: '100%'
                    });
                } else {
                    console.log('Select2 غير متاح.');
                }
            }, 300);
        });
    });
</script>
