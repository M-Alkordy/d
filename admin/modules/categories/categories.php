<?php
require realpath(__DIR__ . '/../../../models/Category.php');
require realpath(__DIR__ . '/../../../models/Localization.php');


if (isset($_POST['add'])) {
    try {
        $currentDateTime = date('Y-m-d H:i:s');
        $localization = new Localization($_POST['nameAr'], $_POST['nameEn']);
        $insert_arr = [
            'name' => $localization->toArray(),
            'status' => 1,
            'parent' => null,
            'sort_order' => Category::getNextSortOrder($mongoDBConnection),
            'children' => [],
            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime,
            'image' => null,
        ];

        if (!empty($_FILES['image']['name'])) {
            $img = upload_images('image', '../images/categories/', time() . rand(0, 9) . '_main');
            if ($img) {
                $insert_arr['image'] = 'categories/' . $img;
            }
        }

        if (!empty($_POST['current_parent_id'])) {
            $insert_arr['parent'] = new MongoDB\BSON\ObjectId($_POST['current_parent_id']);
        }

        $insertResult = Category::insertCategory($mongoDBConnection, $insert_arr);
        $insertedId = $insertResult->getInsertedId();
        
        if (!empty($insert_arr['parent'])) {
            $parentCategory = Category::getCategoryByCondition($mongoDBConnection, ['_id' => $insert_arr['parent']]);
            if (!empty($parentCategory)) {
                $children = $parentCategory[0]['children'];
                $children[] = new MongoDB\BSON\ObjectId($insertedId);
                Category::updateData($mongoDBConnection, ['_id' => $insert_arr['parent']], ['children' => $children]);
            }
        }
        
        if ($insertResult) {
            $redirectUrl = 'index.php?cmd=' . $_GET["cmd"] . '&success=1';
            if (!empty($_POST['current_parent_id'])) {
                $redirectUrl .= '&parent_id=' . $_POST['current_parent_id'];
            }
            print '<meta http-equiv="refresh" content="0;URL=' . $redirectUrl . '" />';
            die;
        } else {
            throw new Exception("Failed to insert category.");
        }
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage();
    }
}

if (isset($_GET['del'])) {
    try {
        $id = $_GET['del'];
        $result = Category::deleteCategory($mongoDBConnection, $id);
        print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=' . ($result ? '1' : '0') . '" />';
        die;
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage();
    }
}

$categories = Category::getCategoryByCondition($mongoDBConnection, ['parent' => null]);
?>

<script>
    $(document).ready(function () {
        var ajaxParams = {};
        var breadcrumbStack = [];

        function loadCategoryPath(categoryId) {
            if (!categoryId) return;
            
            $.ajax({
                url: 'modules/ajax/categories/get_category_path.php',
                type: 'POST',
                data: { category_id: categoryId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        breadcrumbStack = response.path.map(category => ({
                            id: category._id.$oid,
                            name: category.name.AR
                        }));
                        updateBreadcrumbs();
                    } else {
                        console.error('Failed to load category path:', response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Ajax error:', error);
                    console.log('Response text:', xhr.responseText);
                }
            });
        }

        var table = $('#empTable').DataTable({
            language: {
                url: 'assets/js/main/ar.json'
            },
            autoWidth: false,
            dom: '<"datatable-header"fl><"datatable-scroll"t><"datatable-footer"ip>',
            processing: true,
            serverSide: true,
            ordering: true,
            searching: false,
            ajax: {
                url: 'modules/ajax/categories/categories.php',
                type: 'POST',
                data: function (d) {
                    return $.extend({}, d, ajaxParams);
                }
            },
            columns: [
                { data: 'image' },
                {
                    data: 'name.AR', render: function (data, type, row) {
                        if (row.hasChildren) {
                            return '<a href="#" style="color: hsl(9, 100%, 60%);">' + data + '</a>';
                        }
                        return data;
                    }
                },
                {
                    data: 'name.EN', render: function (data, type, row) {
                        if (row.hasChildren) {
                            return '<a href="#" style="color: hsl(9, 100%, 60%);">' + data + '</a>';
                        }
                        return data;
                    }
                },
                { data: 'sort_order' },
                { data: 'status' },
                { data: 'actions' }
            ],
            columnDefs: [
                {
                    targets: [5],
                    searchable: false,
                    orderable: false,
                    className: 'dt-body-center'
                },
                {
                    targets: [0],
                    searchable: false,
                    orderable: false,
                    className: 'dt-body-center'
                }
            ],
            order: [[3, 'asc']]
        });

        function updateBreadcrumbs() {
            var breadcrumbsContainer = $('#breadcrumbsContainer');
            breadcrumbsContainer.empty();
            
            var allCategoriesItem = $('<a>')
                .addClass('breadcrumb-item')
                .attr('href', '#')
                .data('index', -1)
                .text('الفئات');
            breadcrumbsContainer.append(allCategoriesItem);

            breadcrumbStack.forEach((breadcrumb, index) => {
                var breadcrumbItem = $('<a>')
                    .addClass('breadcrumb-item')
                    .attr('href', '#')
                    .data('index', index)
                    .text(breadcrumb.name);
                breadcrumbsContainer.append(breadcrumbItem);
            });
        }
        $('#searchInput').on('input', function () {
            var searchValue = $(this).val();
            ajaxParams.searchValue = searchValue;
            table.ajax.reload();
        });
        $('#empTable tbody').on('click', 'td', function () {
            var rowData = table.row($(this).closest('tr')).data();
            var cellIndex = $(this).index();

            if (rowData.hasChildren) {
                if (cellIndex === 1 || cellIndex === 2) {
                    var categoryId = rowData._id;
                    if (typeof categoryId === 'object' && categoryId !== null && categoryId.$oid) {
                        categoryId = categoryId.$oid;
                    }
                    ajaxParams = { parent_id: categoryId };
                    breadcrumbStack.push({ id: categoryId, name: rowData.name.AR });
                    updateBreadcrumbs();
                    table.ajax.reload();
                }
            }
        });
        $(document).on('click', '#breadcrumbsContainer .breadcrumb-item', function (e) {
            e.preventDefault();
            var index = $(this).data('index');

            breadcrumbStack = breadcrumbStack.slice(0, index + 1);
            var parentId = breadcrumbStack.length ? breadcrumbStack[breadcrumbStack.length - 1].id : null;

            ajaxParams = parentId ? { parent_id: parentId } : {};
            updateBreadcrumbs();
            table.ajax.reload();
        });

        $(document).on('change', '.category-status', function() {
            var $switch = $(this);
            var id = $switch.data('id');
            var status = $switch.is(':checked') ? 1 : 0;

            // Show loading state
            $switch.prop('disabled', true);

            $.ajax({
                url: 'modules/ajax/categories/update_status.php',
                type: 'POST',
                data: { id: id, status: status },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Show success notification
                        new Noty({
                            text: 'تم تحديث الحالة بنجاح',
                            type: 'success',
                            timeout: 3000
                        }).show();
                    } else {
                        // Revert the switch if update failed
                        $switch.prop('checked', !status);
                        new Noty({
                            text: 'فشل تحديث الحالة',
                            type: 'error',
                            timeout: 3000
                        }).show();
                    }
                },
                error: function(xhr, status, error) {
                    // Revert the switch on error
                    $switch.prop('checked', !status);
                    new Noty({
                        text: 'حدث خطأ أثناء تحديث الحالة',
                        type: 'error',
                        timeout: 3000
                    }).show();
                    console.error('Error updating status:', error);
                },
                complete: function() {
                    // Re-enable the switch
                    $switch.prop('disabled', false);
                }
            });
        });

        // Handle category dropdown change
        $('#categoryDropdown').on('change', function () {
            var selectedCategory = $(this).val();
            AppendCategory(selectedCategory, 1, null);
        });

        // إضافة كود لتحديث قيمة parent_id عند فتح النموذج
        $('#add_popup').on('show.bs.modal', function () {
            var currentParentId = ajaxParams.parent_id || '';
            $('#current_parent_id').val(currentParentId);
            
            // تحديث عرض اسم الفئة الأب
            if (currentParentId) {
                var currentCategory = breadcrumbStack[breadcrumbStack.length - 1];
                $('#parentCategoryDisplay').val(currentCategory.name);
            } else {
                $('#parentCategoryDisplay').val('الفئة الرئيسية');
            }
        });

        // تحديث تحميل الجدول عند تحميل الصفحة
        var urlParams = new URLSearchParams(window.location.search);
        var parentIdFromUrl = urlParams.get('parent_id');
        if (parentIdFromUrl) {
            console.log('Loading category path for:', parentIdFromUrl); // للتصحيح
            ajaxParams.parent_id = parentIdFromUrl;
            loadCategoryPath(parentIdFromUrl);
        }
    });
</script>

<div class="page-header">
    <div class="page-header-content header-elements-md-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-folder-open3 mr-2"></i> <span class="font-weight-semibold">الفئات</span></h4>
        </div>
    </div>
</div>

<div class="content">
    <div class="card" id="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 col-sm-12 mb-2">
                    <button type="button" class="btn btn-success btn-lg btn-block" data-toggle="modal" data-target="#add_popup">
                        <i class="icon-plus3"></i> إضافة فئة جديدة
                    </button>
                </div>
                <div class="col-md-6 col-sm-12 text-right">
                    <input type="text" id="searchInput" class="form-control" placeholder="ابحث عن الفئات...">
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-md-12">
                    <div id="breadcrumbsContainer"></div>
                </div>
            </div>
        </div>
        <table id="empTable" class="table table-striped table-bordered table-hover">
            <thead>
                <tr>
                    <th>صورة</th>
                    <th>اسم الفئة(عربي)</th>
                    <th>اسم الفئة(إنجليزي)</th>
                    <th>رقم الترتيب</th>
                    <th>الحالة</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<div id="add_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إضافة فئة جديدة</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <input type="hidden" name="current_parent_id" id="current_parent_id" value="">
                <div class="modal-body">
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الفئة الأب</label>
                        <div class="col-sm-9">
                            <input type="text" id="parentCategoryDisplay" class="form-control" readonly disabled>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الاسم بالعربي</label>
                        <div class="col-sm-9">
                            <input type="text" name="nameAr" required class="form-control" placeholder="الاسم بالعربي">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الاسم بالانجليزي</label>
                        <div class="col-sm-9">
                            <input type="text" name="nameEn" required class="form-control" placeholder="الاسم بالانجليزي">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الصورة</label>
                        <div class="col-sm-9">
                            <label class="custom-file">
                                <input type="file" name="image" class="custom-file-input" onchange="handleFileChange(this)" required>
                                <span class="custom-file-label">اختر صورة</span>
                            </label>
                            <img id="previewImage" src="#" alt="Preview Image" style="display: none; max-width: 100%; height: auto;">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-link" data-dismiss="modal">اغلاق</button>
                        <button type="submit" name="add" value="1" class="btn btn-primary">إضافة فئة</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>