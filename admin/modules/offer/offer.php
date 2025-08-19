<?php
require_once realpath(__DIR__ . '/../../../models/Offer.php');
require_once realpath(__DIR__ . '/../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../models/AttributeClass.php');
require_once realpath(__DIR__ . '/../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../models/Localization.php');
require_once realpath(__DIR__ . '/../../../models/Country.php');

$id = $_GET['id'] ?? null;
$categories = Category::getCategoryByCondition($mongoDBConnection, ['parent' => null]);

if ($id) {
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $offer = Offer::getOfferArrayByCondition($mongoDBConnection, $condition)[0];
    $offerCountry = (string) $offer['country_sale_id'];
    $offerProducts = $offer['products'];
}
$country = Country::getCountryByCondition($mongoDBConnection, ['_id' => $offer['country_sale_id']]);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $selectedOption = $_POST['selected_option'];
    list($productId, $variantId) = strpos($selectedOption, ':') !== false ? explode(':', $selectedOption) : [$selectedOption, null];

    $productObject = ['product' => new MongoDB\BSON\ObjectId($productId)];
    if ($variantId) {
        $productObject['variant'] = new MongoDB\BSON\ObjectId($variantId);
    }

    Offer::updateData(
        $mongoDBConnection,
        ['_id' => new MongoDB\BSON\ObjectId($offer['_id'])],
        ['products' => $productObject],
        '$push'
    );

    if ($variantId) {
        Product::updateData(
            $mongoDBConnection,
            [
                '_id' => new MongoDB\BSON\ObjectId($productId),
                'variants._id' => new MongoDB\BSON\ObjectId($variantId)
            ],
            ['variants.$.offerPrice' => (float) $_POST['price']],
            '$set'
        );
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
            'updated_at' => $currentDateTime
        ];
        $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
        Offer::updateData($mongoDBConnection, $condition, $update_arr, '$set');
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
        ['_id' => new MongoDB\BSON\ObjectId($offer['_id'])],
        ['products' => $pullCondition],
        '$pull'
    );

    if ($variantId) {
        Product::updateData(
            $mongoDBConnection,
            [
                '_id' => new MongoDB\BSON\ObjectId($productId),
                'variants._id' => new MongoDB\BSON\ObjectId($variantId)
            ],
            ['variants.$.offerPrice' => null],
            '$set'
        );
    }

    header('Location: index.php?cmd=' . $_GET["cmd"] . '&id=' . $_GET['id'] . '&success=1');
    exit;
}
?>

<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-stack-text mr-2"></i> <span class="font-weight-semibold">العرض</span></h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-stack-text"></i></a>
        </div>
        <div class="d-flex justify-content-center">
            <a href="#" data-toggle="modal" data-target="#add_product_popup" class="btn btn-link btn-float text-body">
                <i class="icon-add"></i> <span>إضافة منتج</span>
            </a>
        </div>
    </div>
</div>

<div class="page-content">
    <div class="content-wrapper">
        <div class="content-inner">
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
                                            معلومات العرض
                                        </legend>

                                        <div class="form-group row mb-3">
                                            <label class="col-form-label col-lg-2">الاسم بالعربي</label>
                                            <div class="col-sm-10">
                                                <input type="text" name="nameAr"
                                                    value="<?php echo htmlspecialchars($offer['name']['AR'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    required class="form-control" placeholder="الاسم بالعربي">
                                            </div>
                                        </div>

                                        <div class="form-group row mb-3">
                                            <label class="col-form-label col-lg-2">الاسم بالانجليزي</label>
                                            <div class="col-sm-10">
                                                <input type="text" name="nameEn"
                                                    value="<?php echo htmlspecialchars($offer['name']['EN'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    required class="form-control" placeholder="الاسم بالانجليزي">
                                            </div>
                                        </div>

                                        <div class="form-group row mb-3">
                                            <label class="col-form-label col-lg-2">بلد المبيع</label>
                                            <div class="col-sm-10">
                                                <input type="text" readonly
                                                    value="<?php echo htmlspecialchars($country[0]['name']['AR'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    required class="form-control">
                                            </div>
                                        </div>
                                    </fieldset>
                                </div>
                            </div>
                            <div class="text-right mt-4">
                                <button type="submit" name="edit"
                                    value="<?php echo htmlspecialchars($offer['_id']->__toString(), ENT_QUOTES, 'UTF-8'); ?>"
                                    class="btn btn-primary btn-lg">حفظ التعديلات</button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if (count($offerProducts) > 0): ?>
                    <div class="content-wrapper">
                        <div class="content-inner">
                            <div class="page-header">
                                <div class="page-header-content header-elements-lg-inline">
                                    <div class="page-title d-flex">
                                        <h4><span class="font-weight-semibold">المنتجات</span></h4>
                                    </div>
                                </div>
                            </div>
                            <div class="content pt-0">
                                <div class="row">
                                    <?php foreach ($offerProducts as $offerProduct): ?>
                                        <?php
                                        $productId = (string) $offerProduct['product'];
                                        $variantId = isset($offerProduct['variant']) ? (string) $offerProduct['variant'] : null;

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
                                            <div class="col-xl-3 col-sm-6 mb-4">
                                                <div class="card shadow-sm">
                                                    <div class="card-body">
                                                        <div class="card-img-actions">
                                                            <img src="../images/<?php echo htmlspecialchars($product['main_image'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                class="card-img img-fluid" alt="">
                                                        </div>
                                                    </div>
                                                    <div class="card-body text-center pt-2">
                                                        <div class="mb-2">
                                                            <h6 class="font-weight-semibold mb-0">
                                                                <?php echo htmlspecialchars($product['name']['AR'], ENT_QUOTES, 'UTF-8'); ?>
                                                            </h6>
                                                            <?php if ($variant): ?>
    <p class="text-muted mb-2">
        السعر: 
        <span style="text-decoration: line-through;"><?php echo htmlspecialchars($variant['price'], ENT_QUOTES, 'UTF-8'); ?></span> <!-- السعر الأصلي -->
        <span style="color: green;"><?php echo htmlspecialchars($variant['offerPrice'], ENT_QUOTES, 'UTF-8'); ?></span> <!-- السعر المخفض -->
    </p>
<?php endif; ?>
                                                        </div>
                                                        <button type="button" class="btn btn-danger btn-sm" data-toggle="modal"
                                                            data-target="#deleteConfirmationModal"
                                                            data-product-id="<?php echo htmlspecialchars($productId, ENT_QUOTES, 'UTF-8'); ?>"
                                                            data-variant-id="<?php echo htmlspecialchars($variantId, ENT_QUOTES, 'UTF-8'); ?>">
                                                            <i class="icon-trash"></i> حذف
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php
                                        }
                                        ?>
                                    <?php endforeach; ?>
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
                                    <p>هل أنت متأكد أنك تريد حذف هذا المنتج من العرض؟</p>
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

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">السعر الجديد</label>
                        <div class="col-sm-9">
                            <input type="number" name="price" id="product_price" class="form-control" required>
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
    var offerCountry = <?php echo json_encode($offerCountry); ?>;

    $(document).ready(function () {
        $('#products_dropdown_add_product_modal').on('change', function () {
            var selectedOption = $(this).find('option:selected');
            var selectedValue = selectedOption.val();
            var selectedPrice = selectedOption.data('price');
            var selectedOfferPrice = selectedOption.data('offer-price');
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
                'country_sale_id': offerCountry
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
                var variantOptions = '<option value="" selected>اختر متغير</option>';
                var hasValidVariants = false;
                if (response.variants && response.variants.length > 0) {
                    response.variants.forEach(function (variant) {
                        if (variant.attributes && variant.attributes.length > 0) {
                            variantOptions += `<option value="${variant._id.$oid}">${variant.display_text}</option>`;
                            hasValidVariants = true;
                        }
                    });
                }

                if (hasValidVariants) {
                    $('#variants_dropdown_add_product_modal').attr('required', true);
                } else {
                    variantOptions += '<option value="" disabled>لا يوجد متغيرات لهذا المنتج</option>';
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