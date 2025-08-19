<?php

require_once realpath(__DIR__ . '/../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../models/Country.php');
require_once realpath(__DIR__ . '/../../../models/Admin.php');
require_once realpath(__DIR__ . '/../../enum/ProductStatusEnum.php');
require_once realpath(__DIR__ . '/../../enum/ProductRequestEnum.php');

$token = $_SESSION['token'];
$adminData = $mongoDBConnection->getAdminDataFromToken($token);
$is_basic = $adminData->is_basic;
$admin_id = $adminData->id;

// Check admin type for permissions
// is_basic = 0: Limited admin (can only view and edit products, no export/seller filter)
// is_basic = 1: Full admin (has all permissions including export and seller filtering)

if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    Product::deleteProduct($mongoDBConnection, $condition);
    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=2" />';
    die;
}
?>
<script>
    $(document).ready(function () {
        $('#categoryFilter, #brandFilter, #sellerFilter').select2({
            width: '100%',
            allowClear: true
        });

        var table = $('#empTable').DataTable({
            autoWidth: false,
            dom: '<"datatable-header"fl><"datatable-scroll"t><"datatable-footer"ip>',
            language: {
                url: 'assets/js/main/ar.json'
            },
            'processing': true,
            'serverSide': true,
            'serverMethod': 'post',
            'ajax': {
                'url': 'modules/ajax/products/products.php',
                'data': function(d) {
                    d.cmd = '<?php echo $_GET['cmd']; ?>';
                    d.category = $('#categoryFilter').val();
                    d.brand = $('#brandFilter').val();
                    <?php if ($is_basic != 0): ?>
                    d.seller = $('#sellerFilter').val();
                    <?php endif; ?>
                }
            },
            'order': [[7, 'desc']],
            'columns': [
                { data: 'main_image' },
                { data: 'nameAr' },
                { data: 'nameEn' },
                { 
                    data: 'price',
                    render: function(data, type, row) {
                        if (typeof data === 'object') {
                            return 'Original: ' + data.original + '<br>Discounted: ' + data.final;
                        }
                        return data;
                    }
                },
                { data: 'product_number' },
                { data: 'status' },
                { data: 'actions' },
                { 
                    data: 'createdAt',
                    visible: false
                }
            ],
            'columnDefs': [
                {
                    'targets': [6],
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                },
                {
                    'targets': [0],
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                }
            ]
        });

        $('#categoryFilter, #brandFilter').on('change', function() {
            table.ajax.reload();
        });
        <?php if ($is_basic != 0): ?>
        $('#sellerFilter').on('change', function() {
            table.ajax.reload();
        });
        <?php endif; ?>
        $('#clearFilters').on('click', function() {
            $('#categoryFilter, #brandFilter').val(null).trigger('change');
            <?php if ($is_basic != 0): ?>
            $('#sellerFilter').val(null).trigger('change');
            <?php endif; ?>
            table.ajax.reload();
        });

        <?php if ($is_basic != 0): ?>
        $('#exportExcel').on('click', function() {
            var category = $('#categoryFilter').val();
            var brand = $('#brandFilter').val();
            var seller = $('#sellerFilter').val();
            
            if (!seller) {
                alert('يرجى اختيار البائع أولاً لتصدير المنتجات');
                return;
            }
            
            // Ask user if they want to include actual images
            var includeImages = confirm('⚠️ هل تريد تضمين الصور الفعلية في الملف؟\n\n' +
                '✅ نعم: سيتم تحميل الصور وإدراجها كصور فعلية في الخلايا\n' +
                '   (قد يستغرق وقت أطول - حوالي 5-10 دقائق)\n\n' +
                '❌ لا: سيتم عرض روابط الصور كنص فقط (أسرع)\n\n' +
                '💡 تنبيه: إذا كنت تريد رؤية الصور الفعلية، اختر "نعم"'
            );
            
            // Show loading message
            var originalText = $(this).html();
            var loadingText = includeImages ? 
                '<i class="icon-spinner9 spinner mr-1"></i> جاري التصدير مع الصور...' :
                '<i class="icon-spinner9 spinner mr-1"></i> جاري التصدير...';
            $(this).html(loadingText);
            $(this).prop('disabled', true);
            
            var self = this;
            
            // Create form data for export
            var exportData = {
                category: category,
                brand: brand,
                seller: seller,
                include_images: includeImages ? '1' : '0',
                action: 'export'
            };
            
            // Create a temporary form to submit
            var form = $('<form>', {
                'method': 'POST',
                'action': 'modules/ajax/products/export_excel.php',
                'target': '_blank'
            });
            
            $.each(exportData, function(key, value) {
                if (value !== null && value !== undefined) {
                    form.append($('<input>', {
                        'type': 'hidden',
                        'name': key,
                        'value': value
                    }));
                }
            });
            
            $('body').append(form);
            form.submit();
            form.remove();
            
            // Reset button after 3 seconds (longer for images)
            var resetTime = includeImages ? 5000 : 3000;
            setTimeout(function() {
                $(self).html(originalText);
                $(self).prop('disabled', false);
            }, resetTime);
        });
        <?php endif; ?>

        $(document).on('click', '.edit-category-btn', function() {
            var productId = $(this).data('id');
            $('#editCategoryModal').data('product-id', productId).modal('show');
        });
        $('#newCategorySelect').select2({
            dropdownParent: $('#editCategoryModal'),
            width: '100%',
            allowClear: true,
            placeholder: 'اختر الفئة'
        });
        $('#saveCategoryBtn').on('click', function() {
            var productId = $('#editCategoryModal').data('product-id');
            var categoryId = $('#newCategorySelect').val();
            if (!categoryId) {
                alert('يرجى اختيار الفئة الجديدة');
                return;
            }
            $.post('modules/ajax/products/update_category.php', {
                product_id: productId,
                category_id: categoryId
            }, function(response) {
                if (response.success) {
                    alert('تم تحديث الفئة بنجاح');
                    $('#editCategoryModal').modal('hide');
                    $('#empTable').DataTable().ajax.reload();
                } else {
                    alert('حدث خطأ: ' + response.message);
                }
            }, 'json');
        });
    });
</script>
<script src="assets/js/plugins/tables/datatables/datatables.min.js"></script>
<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex align-items-center">
            <h4 class="mr-2"><i class="icon-cart4 mr-2"></i> <span class="font-weight-semibold">منتجات</span></h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
        </div>
        <div class="header-elements d-none mb-3 mb-lg-0">
            <div class="d-flex flex-wrap justify-content-center">
                <a href="index.php?cmd=addProduct" class="btn btn-link btn-float text-body">
                    <i class="icon-add"></i>
                    <span>إضافة</span>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-content">
    <div class="content-wrapper">
        <div class="content-inner">
            <div class="content pt-0">
                <?php if ($is_basic != 0): ?>
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <strong><i class="icon-info22 mr-2"></i>تصدير إلى Excel:</strong> 
                    اختر البائع المطلوب ثم اضغط على زر "تصدير Excel" لتحميل ملف يحتوي على جميع منتجات هذا البائع. 
                    يمكنك أيضاً تصفية النتائج حسب الفئة أو الماركة قبل التصدير.
                    <br><strong>🆕 ميزة جديدة - خيارات الصور:</strong>
                    <br>• <strong>✅ مع الصور الفعلية:</strong> سيتم تحميل وإدراج الصور داخل الخلايا (يستغرق وقت أطول)
                    <br>• <strong>📎 مع روابط الصور:</strong> سيتم عرض روابط الصور كنص فقط (أسرع)
                    <br><small class="text-muted">💡 ستظهر لك رسالة اختيار عند الضغط على زر التصدير</small>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <?php endif; ?>
                <div class="card" style="padding: 10px;">
                    <div class="row mb-3 align-items-end">
                        <div class="col-md-2">
                            <label class="font-weight-semibold">تصفية حسب الفئة:</label>
                            <select id="categoryFilter" class="form-control form-control-select2" data-placeholder="اختر الفئة">
                                <option></option>
                                <?php
                                $categories = Category::getCategoryByCondition($mongoDBConnection, []);
                                foreach ($categories as $category) {
                                    echo '<option value="' . $category['_id']->__toString() . '">' . $category['name']['AR'] . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="font-weight-semibold">تصفية حسب الماركة:</label>
                            <select id="brandFilter" class="form-control form-control-select2" data-placeholder="اختر الماركة">
                                <option></option>
                                <?php
                                try {
                                    require_once realpath(__DIR__ . '/../../../models/Brand.php');
                                    $brands = Brand::getBrandByCondition($mongoDBConnection, []);
                                    if (empty($brands)) {
                                        echo '<option disabled>لا توجد ماركات متاحة</option>';
                                    } else {
                                        foreach ($brands as $brand) {
                                            $brandName = '';
                                            if (isset($brand['name'])) {
                                                if (is_array($brand['name']) && isset($brand['name']['AR'])) {
                                                    $brandName = $brand['name']['AR'];
                                                } elseif (is_array($brand['name']) && isset($brand['name']['ar'])) {
                                                    $brandName = $brand['name']['ar'];
                                                } elseif (is_string($brand['name'])) {
                                                    $brandName = $brand['name'];
                                                }
                                            } elseif (isset($brand['nameAr'])) {
                                                $brandName = $brand['nameAr'];
                                            } elseif (isset($brand['title'])) {
                                                $brandName = $brand['title'];
                                            }
                                            
                                            if (!empty($brandName)) {
                                                echo '<option value="' . $brand['_id']->__toString() . '">' . htmlspecialchars($brandName) . '</option>';
                                            }
                                        }
                                    }
                                } catch (Exception $e) {
                                    echo '<option disabled>خطأ في تحميل الماركات: ' . htmlspecialchars($e->getMessage()) . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                        <?php if ($is_basic != 0): ?>
                        <div class="col-md-3">
                            <label class="font-weight-semibold">تصفية حسب البائع:</label>
                            <select id="sellerFilter" class="form-control form-control-select2" data-placeholder="اختر البائع">
                                <option></option>
                                <?php
                                $sellers = Admin::getAdminArrayByCondition($mongoDBConnection, ['is_basic' => 0]);
                                foreach ($sellers as $seller) {
                                    echo '<option value="' . $seller['_id']->__toString() . '">' . (isset($seller['name']) ? $seller['name'] : $seller['email']) . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <div class="col-md-2">
                            <button id="clearFilters" class="btn btn-secondary w-100">عرض الكل</button>
                        </div>
                        <?php if ($is_basic != 0): ?>
                        <div class="col-md-3">
                            <button id="exportExcel" class="btn btn-success w-100" title="تصدير منتجات البائع إلى Excel مع خيار الصور">
                                <i class="icon-file-excel mr-1"></i> تصدير Excel مع الصور
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                    <table id='empTable'
                        class='display dataTable table datatable-basic table-bordered table-striped table-hover '
                        style="width: 100%;">
                         <thead>
                            <tr>
                                <th>Image</th>
                                <th>الاسم (ar)</th>
                                <th>الاسم (en)</th>
                                <th>السعر</th>
                                <th>رقم المنتج</th>
                                <th>الحالة</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    $(document).on('change', '.status', function () {
        var id = $(this).data('id');
        var status = $(this).is(':checked') ? 1 : 0;
        $.ajax({
            url: 'modules/ajax/products/update_status.php',
            type: 'POST',
            data: {
                id: id,
                status: status
            },
            success: function (response) {
                console.log(response);
            },
            error: function (xhr, status, error) {
                console.error(error);
            }
        });
    });
    </script>

<div class="modal fade" id="editCategoryModal" tabindex="-1" role="dialog" aria-labelledby="editCategoryModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editCategoryModalLabel">تعديل الفئة</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <label>اختر الفئة الجديدة:</label>
        <select id="newCategorySelect" class="form-control form-control-select2" style="width:100%">
          <option></option>
          <?php
          $categories = Category::getCategoryByCondition($mongoDBConnection, []);
          foreach ($categories as $category) {
            echo '<option value="' . $category['_id']->__toString() . '">' . $category['name']['AR'] . '</option>';
          }
          ?>
        </select>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">إغلاق</button>
        <button type="button" class="btn btn-primary" id="saveCategoryBtn">حفظ</button>
      </div>
    </div>
  </div>
</div>

