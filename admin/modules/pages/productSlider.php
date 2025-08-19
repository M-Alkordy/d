<?php
require_once realpath(__DIR__ . '/../../../models/Page.php');
require_once realpath(__DIR__ . '/../../../models/Localization.php');
require_once realpath(__DIR__ . '/../../../models/SliderProduct.php');

$time = time();
$currentDateTime = date('Y-m-d H:i:s');
$rowId = $_GET['rowId'] ?? null;
$pageId = $_GET['pageId'] ?? null;

$page = Page::getPageArrayByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($pageId)])[0];
$productSliders = SliderProduct::getSliderProductArrayByCondition($mongoDBConnection, []);

if (isset($_POST['add'])) {
    try {
        if (!empty($page)) {
            $imagePath = null;
            if (!empty($_FILES['image']['name'])) {
                $time = time();
                $img = upload_images('image', '../images/pages/', $time . rand(0, 9) . '_main');
                $imagePath = 'pages/' . $img;
            }

            $rowFound = false;
            foreach ($page['rows'] as &$row) {
                if ((string) $row['_id'] === (string) $rowId) {
                    $row['productSlider'] = $_POST['slider_product_id'];
                    if (isset($imagePath)) {
                        $row['image'] = $imagePath;
                    }
                    $rowFound = true;
                    break;
                }
            }

            if ($rowFound) {
                Page::updateData($mongoDBConnection, ['_id' => $page['_id']], $page);
                echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&pageId=' . $_GET['pageId'] . '&rowId=' . $rowId . '&success=1" />';
            }
        }
        die;
    } catch (Exception $e) {
        generateAlert($e->getMessage());
        die;
    }
}

if (isset($_POST['edit'])) {
    try {
        if (!empty($page)) {
            $imagePath = null;
            if (!empty($_FILES['image']['name'])) {
                $time = time();
                $img = upload_images('image', '../images/pages/', $time . rand(0, 9) . '_main');
                $imagePath = 'pages/' . $img;
            }

            $rowFound = false;
            foreach ($page['rows'] as &$row) {
                if ((string) $row['_id'] === (string) $rowId) {
                    $row['product_slider'] = $_POST['slider_product_id'];
                    if (isset($imagePath)) {
                        $row['image'] = $imagePath;
                    }
                    $rowFound = true;
                    break;
                }
            }

            if ($rowFound) {
                Page::updateData($mongoDBConnection, ['_id' => $page['_id']], $page);
                echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&pageId=' . $_GET['pageId'] . '&rowId=' . $rowId . '&success=1" />';
            }
        }
        die;
    } catch (Exception $e) {
        generateAlert($e->getMessage());
        die;
    }
}

if (!empty($page)) {
    foreach ($page['rows'] as $row) {
        if ((string) $row['_id'] === (string) $rowId) {
            $rowproductSlider = $row ?? [];
            break;
        }
    }
}
?>

<script>
    var DatatableBasic = function () {
        var _componentDatatableBasic = function () {
            if (!$().DataTable) {
                console.warn('Warning - datatables.min.js is not loaded.');
                return;
            }
            $.extend($.fn.dataTable.defaults, {
                autoWidth: false,
                ordering: false,
                dom: '<"datatable-header"fl><"datatable-scroll"t><"datatable-footer"ip>',
                language: {
                    search: '<span>Filter:</span> _INPUT_',
                    searchPlaceholder: 'Type to filter...',
                    lengthMenu: '<span>Show:</span> _MENU_',
                    paginate: { 'first': 'First', 'last': 'Last', 'next': $('html').attr('dir') == 'rtl' ? '&larr;' : '&rarr;', 'previous': $('html').attr('dir') == 'rtl' ? '&rarr;' : '&larr;' }
                }
            });
            $.extend($.fn.dataTableExt.oStdClasses, {
                "sLengthSelect": "custom-select"
            });
            var table = $('.datatable-basic').DataTable({
                language: {
                    url: 'assets/js/main/ar.json'
                },
                searching: false // إيقاف البحث
            });

            $('.datatable-pagination').DataTable({
                pagingType: "simple",
                language: {
                    paginate: { 'next': $('html').attr('dir') == 'rtl' ? 'Next &larr;' : 'Next &rarr;', 'previous': $('html').attr('dir') == 'rtl' ? '&rarr; Prev' : '&larr; Prev' }
                }
            });
            $('.datatable-save-state').DataTable({
                stateSave: true
            });
            var table = $('.datatable-scroll-y').DataTable({
                autoWidth: true,
                scrollY: 300
            });
            $('.sidebar-control').on('click', function () {
                table.columns.adjust().draw();
            });
        };
        return {
            init: function () {
                _componentDatatableBasic();
            }
        }
    }();
    document.addEventListener('DOMContentLoaded', function () {
        DatatableBasic.init();
    });
</script>

<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4>
                <a href="index.php?cmd=homePage&pageId=<?php echo urlencode($_GET['pageId']); ?>">
                    <i class="icon-arrow-right6 mr-2"></i>
                </a>
                <span class="font-weight-semibold">سلايدر المنتجات</span>
            </h4>
        </div>
      
    </div>
</div>

<div class="content pt-0">
    <div class="card">
        <?php if (!empty($rowproductSlider) && isset($rowproductSlider['productSlider'])): ?>
            <?php
            $selectedSliderId = (string) $rowproductSlider['productSlider'];
            foreach ($productSliders as $productSlider) {
                if ((string) $productSlider['_id'] === $selectedSliderId):
            ?>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 text-center">
                            <?php if (isset($rowproductSlider['image']) && !empty($rowproductSlider['image'])): ?>
                                <img src="../images/<?php echo $rowproductSlider['image']; ?>" 
                                     alt="Product Image" 
                                     class="img-fluid rounded shadow-sm" 
                                     style="max-height: 200px; object-fit: cover;">
                            <?php else: ?>
                                <div class="alert alert-info">لا توجد صورة</div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title mb-3">تفاصيل السلايدر</h5>
                                    <div class="row mb-2">
                                        <div class="col-sm-4 font-weight-semibold">الاسم بالعربي:</div>
                                        <div class="col-sm-8"><?php echo $productSlider['name']['AR']; ?></div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-sm-4 font-weight-semibold">الاسم بالانجليزي:</div>
                                        <div class="col-sm-8"><?php echo $productSlider['name']['EN']; ?></div>
                                    </div>
                                    <div class="mt-3">
                                        <a href="index.php?cmd=SliderProduct&action=edit&id=<?php echo $productSlider['_id']; ?>" 
                                           class="btn btn-primary">
                                            <i class="icon-eye mr-1"></i>
                                            عرض تفاصيل السلايدر
                                        </a>
                                        <a href="#" data-toggle="modal" data-target="#edit_popup" 
                                           class="btn btn-warning ml-2">
                                            <i class="icon-pencil7 mr-1"></i>
                                            تعديل
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
                break;
                endif;
            }
            ?>
        <?php else: ?>
            <div class="card-body text-center">
                <div class="alert alert-info">
                    لا يوجد سلايدر محدد
                    <?php if (!isset($rowproductSlider['productSlider'])): ?>
                        <br>
                        <a href="#" data-toggle="modal" data-target="#add_popup" class="btn btn-link mt-2">
                            <i class="icon-add"></i> إضافة سلايدر
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="add_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إضافة</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="add_form" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <input type="hidden" name="add">
                <div class="modal-body">
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">سلايدر</label>
                        <div class="col-sm-9">
                            <select class="custom-select" name="slider_product_id" required>
                                <option value="" selected>اختر سلايدر</option>
                                <?php foreach ($productSliders as $productSlider): ?>
                                    <option value="<?php echo $productSlider['_id']; ?>">
                                        <?php echo $productSlider['name']['AR']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الصورة</label>
                        <div class="col-sm-9">
                            <label class="custom-file">
                                <input type="file" name="image" class="custom-file-input">
                                <span class="custom-file-label">اختر صورة</span>
                            </label>
                            <img id="edit_previewImage" src="#" alt="Preview Image" style="display: none; max-width: 100%; height: auto;">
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

<div id="edit_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">تعديل</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="edit_form" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <input type="hidden" name="edit">
                <div class="modal-body">
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">سلايدر</label>
                        <div class="col-sm-9">
                            <select class="custom-select" name="slider_product_id" required>
                                <option value="" selected>اختر سلايدر</option>
                                <?php foreach ($productSliders as $productSlider): ?>
                                    <option value="<?php echo $productSlider['_id']; ?>" <?php echo ((string) $productSlider['_id'] === $selectedSliderId) ? 'selected' : ''; ?>>
                                        <?php echo $productSlider['name']['AR']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الصورة</label>
                        <div class="col-sm-9">
                            <label class="custom-file">
                                <input type="file" name="image" class="custom-file-input">
                                <span class="custom-file-label">اختر صورة</span>
                            </label>
                            <img id="edit_previewImage" src="../images/<?php echo $rowproductSlider['image']; ?>" alt="Preview Image" style="max-width: 100%; height: auto;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">اغلاق</button>
                    <button type="submit" class="btn btn-primary">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>
</div>