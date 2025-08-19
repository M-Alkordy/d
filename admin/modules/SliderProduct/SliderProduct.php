<?php
require_once realpath(__DIR__ . '/../../../models/SliderProduct.php');
require_once realpath(__DIR__ . '/../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../models/AttributeClass.php');
require_once realpath(__DIR__ . '/../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../models/Localization.php');
require_once realpath(__DIR__ . '/../../../models/Country.php');

$id = $_GET['id'];
$categories = Category::getCategoryByCondition($mongoDBConnection, ['parent' => null]);

if ($id) {
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $sliderProduct = SliderProduct::getSliderProductArrayByCondition($mongoDBConnection, $condition)[0];
    $sliderProductCountry = (string) $sliderProduct['country_sale_id'];
    $sliderProducts = isset($sliderProduct['products']) ? (array)$sliderProduct['products'] : [];
}

$country = Country::getCountryByCondition($mongoDBConnection, ['_id' => $sliderProduct['country_sale_id']]);

// add product
if (isset($_POST['add_product'])) {
    $productId = $_POST['product_id'];
    // تحقق أن الحقل غير فارغ
    if (empty($productId)) {
        echo '<div class="alert alert-danger m-3">يرجى اختيار أو إدخال منتج صحيح</div>';
        echo '<meta http-equiv="refresh" content="2;URL=index.php?cmd=' . $_GET["cmd"] . '&id=' . $_GET['id'] . '" />';
        die;
    }
    // تحقق أن المنتج غير مكرر
    if (in_array($productId, $sliderProducts)) {
        echo '<div class="alert alert-warning m-3">المنتج مضاف مسبقًا للسلايدر</div>';
        echo '<meta http-equiv="refresh" content="2;URL=index.php?cmd=' . $_GET["cmd"] . '&id=' . $_GET['id'] . '" />';
        die;
    }
    // إضافة المنتج
    SliderProduct::updateData(
        $mongoDBConnection,
        ['_id' => $sliderProduct['_id']],
        ['products' => $productId],
        '$push'
    );
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&id=' . $_GET['id'] . '&success=1" />';
    die;
}

if (isset($_POST['edit'])) {
    $localization = new Localization($_POST['nameAr'], $_POST['nameEn']);
    $currentDateTime = date('Y-m-d H:i:s');
    try {
        $id = $_POST['edit'];
        $update_arr = array(
            'name' => $localization->toArray(),
            'updated_at' => $currentDateTime
        );
        $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
        SliderProduct::updateData($mongoDBConnection, $condition, $update_arr, '$set');
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&id=' . $_GET["id"] . '&success=1" />';
        die;
    } catch (Exception $e) {
        error_log($e->getMessage()); // Log exception message
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}

// delete product
if (isset($_POST['delete_product'])) {
    $productId = $_POST['product_id'];
    SliderProduct::updateData(
        $mongoDBConnection,
        ['_id' => $sliderProduct['_id']],
        ['products' => $productId],
        '$pull'
    );

    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&id=' . $_GET["id"] . '&success=1" />';
    die;

}

?>
<div class="page-header page-header-light">
    <div class="breadcrumb-line breadcrumb-line-light header-elements-lg-inline">
        <div class="d-flex">
            <div class="breadcrumb">
                <a href="index.php?cmd=slider_products" class="breadcrumb-item">
                    <i class="icon-home2 mr-2"></i> السلايدرات
                </a>
                <span class="breadcrumb-item active">تفاصيل السلايدر</span>
            </div>
        </div>
    </div>

    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4>
                <i class="icon-images2 mr-2"></i>
                <span class="font-weight-semibold">السلايدر - <?php echo htmlspecialchars($sliderProduct['name']['AR'], ENT_QUOTES, 'UTF-8'); ?></span>
            </h4>
        </div>

        <div class="header-elements d-none d-lg-flex">
            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#add_product_popup">
                <i class="icon-plus2 mr-2"></i>
                إضافة منتج
            </button>
        </div>
    </div>
</div>

<div class="content">
    <!-- Basic card -->
    <div class="card">
        <div class="card-header bg-transparent header-elements-inline">
            <h6 class="card-title">معلومات السلايدر</h6>
            <div class="header-elements">
                <div class="list-icons">
                    <a class="list-icons-item" data-action="collapse"></a>
                </div>
            </div>
        </div>

        <div class="card-body">
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-semibold">الاسم بالعربي</label>
                            <input type="text" name="nameAr"
                                value="<?php echo htmlspecialchars($sliderProduct['name']['AR'], ENT_QUOTES, 'UTF-8'); ?>"
                                class="form-control" placeholder="الاسم بالعربي" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-semibold">الاسم بالانجليزي</label>
                            <input type="text" name="nameEn"
                                value="<?php echo htmlspecialchars($sliderProduct['name']['EN'], ENT_QUOTES, 'UTF-8'); ?>"
                                class="form-control" placeholder="الاسم بالانجليزي" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="font-weight-semibold">بلد المبيع</label>
                            <input type="text" readonly
                                value="<?php echo htmlspecialchars($country[0]['name']['AR'], ENT_QUOTES, 'UTF-8'); ?>"
                                class="form-control">
                        </div>
                    </div>
                </div>

                <div class="text-right">
                    <button type="submit" name="edit" value="<?php echo htmlspecialchars($sliderProduct['_id']->__toString(), ENT_QUOTES, 'UTF-8'); ?>"
                        class="btn btn-primary">
                        <i class="icon-checkmark3 mr-2"></i>
                        حفظ التعديلات
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- /basic card -->

    <?php if (!empty($sliderProducts)): ?>
    <!-- Products table -->
    <div class="card">
        <div class="card-header bg-transparent header-elements-inline">
            <h6 class="card-title">المنتجات</h6>
            <div class="header-elements">
                <span class="text-muted">يمكنك سحب المنتجات لإعادة ترتيبها</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped table-products">
                <thead>
                    <tr>
                        <th style="width: 60px" class="text-center">الترتيب</th>
                        <th style="width: 150px">الصورة</th>
                        <th>اسم المنتج</th>
                        <th style="width: 100px" class="text-center">الحالة</th>
                        <th style="width: 100px" class="text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody id="sortable-products">
                    <?php foreach ($sliderProducts as $index => $productId): 
                        $conditionProduct = ['_id' => new MongoDB\BSON\ObjectId($productId)];
                        $product = Product::getProductByCondition($mongoDBConnection, $conditionProduct);
                        if (!empty($product)):
                    ?>
                        <tr data-product-id="<?php echo $productId; ?>">
                            <td class="text-center">
                                <div class="handle" style="cursor: move">
                                    <i class="icon-move mr-2"></i>
                                    <span class="sort-order badge badge-info"><?php echo $index + 1; ?></span>
                                </div>
                            </td>
                            <td>
                                <img src="../images/<?php echo htmlspecialchars($product[0]['main_image'], ENT_QUOTES, 'UTF-8'); ?>"
                                    class="img-preview rounded"
                                    style="max-width: 100px; max-height: 100px; object-fit: contain;"
                                    alt="<?php echo htmlspecialchars($product[0]['name']['AR'], ENT_QUOTES, 'UTF-8'); ?>">
                            </td>
                            <td>
                                <div class="d-flex flex-column">
                                    <a href="index.php?cmd=product&id=<?php echo htmlspecialchars($product[0]['_id']->__toString(), ENT_QUOTES, 'UTF-8'); ?>" 
                                       class="text-body font-weight-semibold">
                                        <?php
                                        $productName = htmlspecialchars($product[0]['name']['AR'], ENT_QUOTES, 'UTF-8');
                                        echo (mb_strlen($productName, 'UTF-8') > 80) ? mb_substr($productName, 0, 80, 'UTF-8') . '...' : $productName;
                                        ?>
                                    </a>
                                    <div class="text-muted font-size-sm">
                                        <?php echo htmlspecialchars($product[0]['product_number'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <?php if ($product[0]['status'] == 1): ?>
                                    <span class="badge badge-success">نشط</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">غير نشط</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-outline-danger btn-icon" 
                                    data-toggle="modal"
                                    data-target="#deleteConfirmationModal"
                                    data-product-id="<?php echo $productId; ?>"
                                    data-popup="tooltip"
                                    title="حذف المنتج">
                                    <i class="icon-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    <!-- /products table -->
    <?php endif; ?>
</div>

<!-- Add Product Modal -->
<div id="add_product_popup" class="modal fade" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h5 class="modal-title">
                    <i class="icon-plus2 mr-2"></i>
                    إضافة منتج للسلايدر
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>

            <form id="add_product_form" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <input type="hidden" name="add_product" id="add_product_id">
                <input type="hidden" name="product_id" id="selected_product_id">
                
                <div class="modal-body">
                    <!-- الطريقة الجديدة: إضافة عبر رقم المنتج -->
                    <div class="form-group row border rounded p-2 mb-3" style="background:#f9f9f9;">
                        <label class="col-form-label col-lg-3">إضافة برقم المنتج</label>
                        <div class="col-lg-6">
                            <input type="text" id="product_number_input" class="form-control" placeholder="أدخل رقم المنتج">
                        </div>
                        <div class="col-lg-3">
                            <button type="button" id="find_by_number_btn" class="btn btn-info w-100">تحقق وأضف</button>
                        </div>
                    </div>
                    <div id="product_number_result" class="mb-2" style="display:none;"></div>
                    <hr>
                    <!-- الطريقة القديمة: اختيار من القائمة -->
                    <div class="form-group row">
                        <label class="col-form-label col-lg-3">الصنف</label>
                        <div class="col-lg-9">
                            <select class="form-control select2" name="category_id[]" 
                                onchange="AppendCategory(this.value, 1);" required>
                                <option value="">اختر صنف</option>
                                <?php
                                foreach (
                                    $categories as $category) {
                                    echo '<option value="' . $category['_id']->__toString() . '">' 
                                        . htmlspecialchars($category['name']['AR'], ENT_QUOTES, 'UTF-8') . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    <div id="categories_1"></div>
                    <div class="form-group row">
                        <label class="col-form-label col-lg-3">المنتج</label>
                        <div class="col-lg-9">
                            <select id="products_dropdown_add_product_modal" class="form-control select2">
                                <option value="">اختر منتج</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="icon-plus2 mr-1"></i>
                        إضافة
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteConfirmationModal" class="modal fade" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <h5 class="modal-title">
                    <i class="icon-warning22 mr-2"></i>
                    تأكيد الحذف
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>

            <div class="modal-body">
                <p class="mb-0">هل أنت متأكد أنك تريد حذف هذا المنتج من السلايدر؟</p>
            </div>

            <div class="modal-footer">
                <form method="POST">
                    <input type="hidden" name="product_id" id="product_id_to_delete" value="">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إلغاء</button>
                    <button type="submit" name="delete_product" class="btn btn-danger">
                        <i class="icon-trash mr-1"></i>
                        تأكيد الحذف
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize Select2
    $('.select2').select2({
        dropdownParent: $('#add_product_popup'),
        width: '100%'
    });

    // Initialize tooltips
    $('[data-popup="tooltip"]').tooltip();

    // Initialize sortable
    $("#sortable-products").sortable({
        handle: '.handle',
        axis: 'y',
        helper: function(e, tr) {
            var $originals = tr.children();
            var $helper = tr.clone();
            $helper.children().each(function(index) {
                $(this).width($originals.eq(index).width());
            });
            return $helper;
        },
        update: function(event, ui) {
            // Update visual order numbers
            $('#sortable-products tr').each(function(index) {
                $(this).find('.sort-order').text(index + 1);
            });
            
            // Prepare data for server update
            var products = [];
            $("#sortable-products tr").each(function(index) {
                products.push({
                    product_id: $(this).data('product-id'),
                    sort_order: index
                });
            });
            
            // Send update to server
            $.ajax({
                url: 'modules/ajax/slider_products/update_order.php',
                method: 'POST',
                data: {
                    slider_id: '<?php echo $sliderProduct['_id']; ?>',
                    products: JSON.stringify(products)
                },
                success: function(response) {
                    if (response.success) {
                        new Noty({
                            text: response.message,
                            type: 'success',
                            theme: 'limitless',
                            layout: 'topRight',
                            timeout: 2500,
                            progressBar: true
                        }).show();
                    } else {
                        new Noty({
                            text: response.message,
                            type: 'error',
                            theme: 'limitless',
                            layout: 'topRight',
                            timeout: 2500,
                            progressBar: true
                        }).show();
                    }
                },
                error: function() {
                    new Noty({
                        text: 'حدث خطأ أثناء تحديث الترتيب',
                        type: 'error',
                        theme: 'limitless',
                        layout: 'topRight',
                        timeout: 2500,
                        progressBar: true
                    }).show();
                }
            });
        }
    });

    // Product selection handler
    $('#products_dropdown_add_product_modal').on('change', function() {
        var selectedProductId = $(this).val();
        $('#selected_product_id').val(selectedProductId);
    });

    // Delete confirmation modal handler
    $('#deleteConfirmationModal').on('show.bs.modal', function(event) {
        var button = $(event.relatedTarget);
        var productId = button.data('product-id');
        var modal = $(this);
        modal.find('#product_id_to_delete').val(productId);
    });

    // إضافة منطق البحث برقم المنتج
    $('#find_by_number_btn').on('click', function() {
        var productNumber = $('#product_number_input').val().trim();
        var $result = $('#product_number_result');
        $result.hide().removeClass('alert-success alert-danger').html('');
        if (!productNumber) {
            $result.addClass('alert alert-danger').html('يرجى إدخال رقم المنتج').show();
            return;
        }
        $(this).prop('disabled', true).text('جاري التحقق...');
        $.ajax({
            url: 'modules/ajax/products/find_by_number.php',
            method: 'POST',
            data: { product_number: productNumber },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $result.removeClass('alert-danger').addClass('alert alert-success')
                        .html('✅ تم العثور على المنتج: ' + response.name + '<br>سيتم إضافته للسلايدر عند الضغط على إضافة').show();
                    // تعبئة الحقل المخفي product_id
                    $('#selected_product_id').val(response._id);
                    // إزالة required من حقل الصنف
                    $('select[name="category_id[]"]').removeAttr('required');
                } else {
                    $result.removeClass('alert-success').addClass('alert alert-danger')
                        .html('❌ المنتج غير موجود بهذا الرقم').show();
                    $('#selected_product_id').val('');
                    // إعادة required لحقل الصنف
                    $('select[name="category_id[]"]').attr('required', 'required');
                }
            },
            error: function() {
                $result.removeClass('alert-success').addClass('alert alert-danger')
                    .html('حدث خطأ أثناء البحث. حاول مجددًا.').show();
                $('#selected_product_id').val('');
                // إعادة required لحقل الصنف
                $('select[name="category_id[]"]').attr('required', 'required');
            },
            complete: function() {
                $('#find_by_number_btn').prop('disabled', false).text('تحقق وأضف');
            }
        });
    });
    // إذا تم تغيير رقم المنتج يدويًا، أعد required للصنف
    $('#product_number_input').on('input', function() {
        if (!$(this).val().trim()) {
            $('#selected_product_id').val('');
            $('select[name="category_id[]"]').attr('required', 'required');
            $('#product_number_result').hide();
        }
    });
});
</script>

<script type="text/javascript">
    var sliderProductCountry = <?php echo json_encode($sliderProductCountry); ?>;

    $(document).ready(function () {
        $('#products_dropdown_add_product_modal').on('change', function () {
            var selectedProductId = $(this).val();
            $('#selected_product_id').val(selectedProductId);
        });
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
                const categories = response.data;

                let options = '<option value="">اختر فئة</option>';
                for (let i = 0; i < categories.length; i++) {
                    const id = categories[i].id;
                    const name = categories[i].name.AR;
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
                } else {
                    console.log('Select2 is not available.');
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
                'country_sale_id': sliderProductCountry
            },
            url: 'modules/ajax/products/ajax_products.php',
            success: function (response) {
                var productOptions = '<option value="" selected>اختر منتج</option>';
                if (response.products.length === 0) {
                    productOptions += '<option value="" disabled>لا يوجد منتجات لهذا الصنف</option>';
                } else {
                    for (var i = 0; i < response.products.length; i++) {
                        var id = response.products[i]._id.oid;
                        var nameAr = response.products[i].name.AR;
                        productOptions += `<option value="${id}">${nameAr}</option>`;
                    }
                }
                $('#products_dropdown_add_product_modal').html(productOptions);
            },
            error: function (xhr, status, error) {
                console.error("Error loading products:", error);
                alert("Failed to load products. Please try again.");
            }
        });
    }
</script>