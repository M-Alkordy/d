<?php

require_once realpath(__DIR__ . '/../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../models/Category.php');
require_once realpath(__DIR__ . '/../../enum/ProductRequestEnum.php');
require_once realpath(__DIR__ . '/../../enum/ProductStatusEnum.php');

$categoryName = isset($_GET['categoryName']) ? $_GET['categoryName'] : '';
$sellerName = isset($_GET['sellerName']) ? $_GET['sellerName'] : '';
$token = $_SESSION['token'];
$adminData = $mongoDBConnection->getAdminDataFromToken($token);
$is_basic = $adminData->is_basic;
$admin_id = $adminData->id;
$sellers = Admin::getAdminArrayByCondition($mongoDBConnection, ['is_basic' => 0]);

?>

<script>
    $(document).ready(function () {
        var isBasic = <?php echo $is_basic; ?>;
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
                'url': 'modules/ajax/products/manage_products.php',
                'data': function (d) {
                    // Append additional filters to the data being sent to the server
                    d.status = '<?php echo isset($_GET["status"]) ? $_GET["status"] : ''; ?>';
                    d.category = '<?php echo isset($_GET["category"]) && $_GET["category"] ? $_GET["category"] : 0; ?>';
                    <?php if ($is_basic != 0): ?>
                    d.seller = '<?php echo isset($_GET["seller"]) ? $_GET["seller"] : ''; ?>';
                    <?php endif; ?>
                    d.cmd = '<?php echo $_GET["cmd"]; ?>';
                    d.is_basic = <?php echo $is_basic; ?>;
                    d.admin_id = '<?php echo $admin_id; ?>';
                }
            },
            'columns': [
                { data: 'main_image' },
                { data: 'nameAr' },
                { data: 'nameEn' },
                { data: 'price' },
                { data: 'product_number' },
                { data: 'owner_name' },
                { data: 'status' },
                { data: 'actions' }
            ],
            'columnDefs': [
                {
                    'targets': [7], // index of the actions column
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                },
                {
                    'targets': [0], // index of the image column
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                },
                {
                    'targets': [6], // index of the status column
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                }
            ]
        });

        // Store table reference globally for use in approve/reject functions
        window.productTable = table;

        // Example of reloading DataTable for category changes
        $(document).on('change', '.category-select', function () {
            table.ajax.reload(); // Reload DataTable with new category filter
        });

        // Initialize Select2 for seller filter
        $('#sellerFilter').select2({
            theme: 'bootstrap-5',
            placeholder: 'اختر البائع...',
            allowClear: true,
            dir: 'rtl',
            language: {
                noResults: function() {
                    return "لا توجد نتائج";
                },
                searching: function() {
                    return "جاري البحث...";
                },
                removeAllItems: function() {
                    return "إزالة جميع العناصر";
                }
            },
            templateResult: function(option) {
                if (!option.id) {
                    return option.text;
                }
                return $('<span><i class="icon-user mr-2"></i>' + option.text + '</span>');
            },
            templateSelection: function(option) {
                if (!option.id) {
                    return option.text;
                }
                return $('<span><i class="icon-user mr-2"></i>' + option.text + '</span>');
            }
        });

        // Initialize Select2 for status quick filter
        $('#statusQuickFilter').select2({
            theme: 'bootstrap-5',
            placeholder: 'اختر الحالة...',
            allowClear: true,
            dir: 'rtl',
            minimumResultsForSearch: Infinity, // Disable search for this dropdown
            language: {
                removeAllItems: function() {
                    return "إزالة جميع العناصر";
                }
            },
            templateResult: function(option) {
                if (!option.id) {
                    return option.text;
                }
                var icons = {
                    '1': 'icon-check text-success',
                    '2': 'icon-clock text-warning', 
                    '3': 'icon-cross text-danger'
                };
                var icon = icons[option.id] || 'icon-list2';
                return $('<span><i class="' + icon + ' mr-2"></i>' + option.text + '</span>');
            },
            templateSelection: function(option) {
                if (!option.id) {
                    return option.text;
                }
                var icons = {
                    '1': 'icon-check text-success',
                    '2': 'icon-clock text-warning',
                    '3': 'icon-cross text-danger'
                };
                var icon = icons[option.id] || 'icon-list2';
                return $('<span><i class="' + icon + ' mr-2"></i>' + option.text + '</span>');
            }
        });

        // Handle seller filter change (only for non-basic admins)
        <?php if ($is_basic != 0): ?>
        $('#sellerFilter').on('change', function() {
            var selectedSeller = $(this).val();
            var currentUrl = new URL(window.location.href);
            
            if (selectedSeller) {
                currentUrl.searchParams.set('seller', selectedSeller);
            } else {
                currentUrl.searchParams.delete('seller');
            }
            
            // Keep other parameters
            var status = '<?php echo isset($_GET["status"]) ? $_GET["status"] : ''; ?>';
            if (status) {
                currentUrl.searchParams.set('status', status);
            }
            
            // Redirect to new URL
            window.location.href = currentUrl.toString();
        });
        <?php endif; ?>

        // Handle status quick filter change
        $('#statusQuickFilter').on('change', function() {
            var selectedStatus = $(this).val();
            var currentUrl = new URL(window.location.href);
            
            if (selectedStatus) {
                currentUrl.searchParams.set('status', selectedStatus);
            } else {
                currentUrl.searchParams.delete('status');
            }
            
            // Keep other parameters
            var seller = '<?php echo isset($_GET["seller"]) ? $_GET["seller"] : ''; ?>';
            if (seller) {
                currentUrl.searchParams.set('seller', seller);
            }
            
            // Redirect to new URL
            window.location.href = currentUrl.toString();
        });

        // Initialize status counts
        updateStatusCounts();
    });

    function confirmApprove(productId) {
        Swal.fire({
            title: 'هل أنت متأكد؟',
            text: "هل تريد قبول هذا المنتج؟",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="icon-check2"></i> نعم، قبول!',
            cancelButtonText: '<i class="icon-cross2"></i> إلغاء',
            showLoaderOnConfirm: true,
            preConfirm: () => {
                return approveProduct(productId);
            },
            allowOutsideClick: () => !Swal.isLoading()
        });
    }

    function confirmReject(productId) {
        Swal.fire({
            title: 'هل أنت متأكد؟',
            text: "هل تريد رفض هذا المنتج؟",
            icon: 'warning',
            input: 'textarea',
            inputPlaceholder: 'أدخل سبب الرفض هنا...',
            inputAttributes: {
                'maxlength': 500,
                'rows': 4,
                'style': 'font-family: Arial, sans-serif; direction: rtl;'
            },
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="icon-cross2"></i> نعم، رفض!',
            cancelButtonText: '<i class="icon-arrow-left8"></i> إلغاء',
            showLoaderOnConfirm: true,
            inputValidator: (value) => {
                if (!value || value.trim() === '') {
                    return 'يجب عليك كتابة سبب الرفض!'
                }
                if (value.length < 5) {
                    return 'سبب الرفض يجب أن يكون أكثر من 5 أحرف'
                }
                if (value.length > 500) {
                    return 'سبب الرفض يجب أن يكون أقل من 500 حرف'
                }
            },
            preConfirm: (reason) => {
                return rejectProduct(productId, reason);
            },
            allowOutsideClick: () => !Swal.isLoading()
        });
    }

    function approveProduct(productId) {
        return $.ajax({
            url: 'modules/ajax/products/approve_reject_product.php',
            type: 'POST',
            data: {
                action: 'approve',
                product_id: productId
            },
            dataType: 'json',
            timeout: 10000 // 10 seconds timeout
        }).done(function(response) {
            if (response.success) {
                Swal.fire({
                    title: 'تم بنجاح!',
                    text: response.message,
                    icon: 'success',
                    timer: 3000,
                    showConfirmButton: false,
                    timerProgressBar: true
                });
                // Reload the DataTable to reflect changes
                if (window.productTable) {
                    window.productTable.ajax.reload(null, false);
                }
            } else {
                Swal.fire({
                    title: 'خطأ!',
                    text: response.message || 'حدث خطأ أثناء قبول المنتج',
                    icon: 'error',
                    confirmButtonText: 'حسناً'
                });
            }
        }).fail(function(xhr, status, error) {
            let errorMessage = 'تعذر الاتصال بالخادم. يرجى المحاولة مرة أخرى.';
            
            if (status === 'timeout') {
                errorMessage = 'انتهت مهلة الاتصال. يرجى التحقق من اتصال الإنترنت والمحاولة مرة أخرى.';
            } else if (xhr.status === 404) {
                errorMessage = 'الصفحة المطلوبة غير موجودة.';
            } else if (xhr.status === 500) {
                errorMessage = 'خطأ داخلي في الخادم.';
            }
            
            Swal.fire({
                title: 'خطأ في الاتصال!',
                text: errorMessage,
                icon: 'error',
                confirmButtonText: 'حسناً'
            });
        });
    }

    function rejectProduct(productId, reason) {
        return $.ajax({
            url: 'modules/ajax/products/approve_reject_product.php',
            type: 'POST',
            data: {
                action: 'reject',
                product_id: productId,
                reason: reason.trim()
            },
            dataType: 'json',
            timeout: 10000 // 10 seconds timeout
        }).done(function(response) {
            if (response.success) {
                Swal.fire({
                    title: 'تم بنجاح!',
                    text: response.message,
                    icon: 'success',
                    timer: 3000,
                    showConfirmButton: false,
                    timerProgressBar: true
                });
                // Reload the DataTable to reflect changes
                if (window.productTable) {
                    window.productTable.ajax.reload(null, false);
                }
            } else {
                Swal.fire({
                    title: 'خطأ!',
                    text: response.message || 'حدث خطأ أثناء رفض المنتج',
                    icon: 'error',
                    confirmButtonText: 'حسناً'
                });
            }
        }).fail(function(xhr, status, error) {
            let errorMessage = 'تعذر الاتصال بالخادم. يرجى المحاولة مرة أخرى.';
            
            if (status === 'timeout') {
                errorMessage = 'انتهت مهلة الاتصال. يرجى التحقق من اتصال الإنترنت والمحاولة مرة أخرى.';
            } else if (xhr.status === 404) {
                errorMessage = 'الصفحة المطلوبة غير موجودة.';
            } else if (xhr.status === 500) {
                errorMessage = 'خطأ داخلي في الخادم.';
            }
            
            Swal.fire({
                title: 'خطأ في الاتصال!',
                text: errorMessage,
                icon: 'error',
                confirmButtonText: 'حسناً'
            });
        });
    }

    function AppendCategoryFilter(x, y) {
        lastSelectedCategoryId = x; // Update the last selected category ID
        var lastSelectedCategoryName = ''; // Variable to store the last selected category name
        var category_depth = y + 1;

        // Remove all categories dropdowns below the current level
        while ($("#categoriesFilter_" + category_depth).length > 0) {
            $("#categoriesFilter_" + category_depth).remove();
            category_depth++;
        }

        $.ajax({
            type: 'POST',
            dataType: "json",
            data: {
                'id': x
            },
            url: "modules/ajax/categories/ajax_categories.php",
            success: function (response) {
                if (response.length === 0) {
                    return; // Do not append anything if response is empty
                }
                var options = '';
                for (var i = 0; i < response.length; i++) {
                    var id = response[i]._id.$oid;
                    var name = response[i].name.AR;
                    options += '<option value="' + id + '">' + name + '</option>';
                    if (id === x) { // Save the name of the selected category
                        lastSelectedCategoryName = name;
                    }
                }
                // Create a new dropdown for the next category depth
                $("#categoriesFilter_" + y).append('<div id="categoriesFilter_' + (y + 1) + '">\
            <div class="form-group row">\
                <label class="d-block col-sm-3">صنف</label>\
                <select class="custom-select col-sm-9 category-select" id="category_select_' + (y + 1) + '" name="category_id[]" onchange="AppendCategoryFilter(this.value,' + (y + 1) + ')">\
                    <option value="">اختر صنف</option>' + options + '\
                </select>\
            </div>\
        </div>');
            }
        });
    }

    // Function to refresh the table
    function refreshTable() {
        if (window.productTable) {
            window.productTable.ajax.reload(null, false);
            
            // Show loading toast
            Swal.fire({
                title: 'جاري التحديث...',
                text: 'يتم تحديث البيانات',
                icon: 'info',
                timer: 1500,
                showConfirmButton: false,
                timerProgressBar: true
            });
        }
    }

    // Function to clear all filters
    function clearAllFilters() {
        window.location.href = 'index.php?cmd=productSellerManage';
    }

    // Function to update status counts
    function updateStatusCounts() {
        // Get counts via AJAX
        var requestData = {
            is_basic: <?php echo $is_basic; ?>,
            admin_id: '<?php echo $admin_id; ?>'
        };
        
        <?php if ($is_basic != 0): ?>
        requestData.seller = '<?php echo isset($_GET["seller"]) ? $_GET["seller"] : ''; ?>';
        <?php endif; ?>
        
        $.ajax({
            url: 'modules/ajax/products/get_status_counts.php',
            type: 'POST',
            data: requestData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#all-count').text(response.counts.all || 0);
                    $('#pending-count').text(response.counts.pending || 0);
                    $('#approved-count').text(response.counts.approved || 0);
                    $('#rejected-count').text(response.counts.rejected || 0);
                }
            },
            error: function() {
                // If AJAX fails, just show 0s
                $('#all-count').text('0');
                $('#pending-count').text('0');
                $('#approved-count').text('0');
                $('#rejected-count').text('0');
            }
        });
    }
</script>
<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex align-items-center">
            <h4 class="mr-2"><i class="icon-copy"></i> <span class="font-weight-semibold">إدارة المنتجات</span></h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
        </div>

        <?php if ($categoryName): ?>
            <div class="category-name">
                <h5>الصنف: <?php echo htmlspecialchars($categoryName); ?></h5>
            </div>
        <?php endif; ?>

        <?php if ($sellerName): ?>
            <div class="category-name">
                <h5>اسم البائع: <?php echo htmlspecialchars($sellerName); ?></h5>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="content-wrapper">
    <div class="content">
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm filter-card">
                    <div class="card-header bg-light border-0 py-3">
                        <h6 class="card-title mb-0">
                            <i class="icon-filter4 mr-2"></i>
                            تصفية المنتجات
                        </h6>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3 mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-medium mb-2">
                                    <i class="icon-list2 mr-1"></i>
                                    تصفية حسب الحالة
                                </label>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="index.php?cmd=productSellerManage" 
                                       class="btn <?php echo (!isset($_GET['status']) || $_GET['status'] === '') ? 'btn-primary' : 'btn-outline-primary'; ?> btn-sm position-relative status-btn">
                                        <i class="icon-folder-open mr-1"></i>
                                        عرض الكل
                                        <span class="badge badge-light ml-1" id="all-count">0</span>
                                    </a>
                                    
                                    <a href="index.php?cmd=productSellerManage&status=2" 
                                       class="btn <?php echo (isset($_GET['status']) && $_GET['status'] == 2) ? 'btn-warning' : 'btn-outline-warning'; ?> btn-sm position-relative status-btn">
                                        <i class="icon-clock mr-1"></i>
                                        قيد الانتظار
                                        <span class="badge badge-light ml-1" id="pending-count">0</span>
                                    </a>

                                    <a href="index.php?cmd=productSellerManage&status=3" 
                                       class="btn <?php echo (isset($_GET['status']) && $_GET['status'] == 3) ? 'btn-danger' : 'btn-outline-danger'; ?> btn-sm position-relative status-btn">
                                        <i class="icon-cross mr-1"></i>
                                        مرفوض
                                        <span class="badge badge-light ml-1" id="rejected-count">0</span>
                                    </a>
                                </div>
                            </div>
                           
                        </div>

                        <div class="row g-3">
                            <?php if ($is_basic != 0): ?>
                            <div class="col-md-6">
                                <label class="form-label fw-medium mb-2">
                                    <i class="icon-user mr-1"></i>
                                    تصفية حسب البائع
                                </label>
                                <select id="sellerFilter" class="form-select" style="width: 100%;">
                                    <option value="">جميع البائعين</option>
                                    <?php foreach ($sellers as $seller): ?>
                                        <option value="<?php echo htmlspecialchars($seller['_id']); ?>" 
                                                <?php echo (isset($_GET['seller']) && $_GET['seller'] == $seller['_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($seller['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="action-buttons">
                                    <button type="button" class="btn btn-outline-info btn-sm" onclick="refreshTable()">
                                        <i class="icon-reset mr-1"></i>
                                        تحديث البيانات
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm ml-2" onclick="clearAllFilters()">
                                        <i class="icon-cross2 mr-1"></i>
                                        مسح الفلاتر
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
                                        
<div class="page-content">
    <div class="content-wrapper">
        <div class="content-inner">
            <div class="content pt-0">
                <div class="card" style="padding: 10px;">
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
                                <th>اسم البائع</th>
                                <th>الحالة</th>
                                <th>#</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>