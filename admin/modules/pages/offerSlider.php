<?php
require_once realpath(__DIR__ . '/../../../models/Page.php');
require_once realpath(__DIR__ . '/../../../models/Localization.php');
require_once realpath(__DIR__ . '/../../../models/Offer.php');

$time = time();
$currentDateTime = date('Y-m-d H:i:s');
$rowId = $_GET['rowId'] ?? null;
$pageId = $_GET['pageId'] ?? null;

$page = Page::getPageArrayByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($pageId)])[0];
$offers = Offer::getOfferArrayByCondition($mongoDBConnection, []);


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
                    $row['offerSlider'] = $_POST['offer_id'];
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
                    $row['offerSlider'] = $_POST['offer_id'];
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
            $rowofferSlider = $row ?? [];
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
                searching: false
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
                <span class="font-weight-semibold">سلايدر العرض</span>
            </h4>
        </div>
        <?php if (!isset($rowofferSlider['offerSlider'])): ?>
            <div class="header-elements d-none mb-3 mb-lg-0">
                <div class="d-flex justify-content-center">
                    <a href="#" data-toggle="modal" data-target="#add_popup" class="btn btn-link btn-float text-body">
                        <i class="icon-add"></i> <span>إضافة</span>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="content pt-0">
    <div class="card">
        <table class="table datatable-basic table-bordered table-striped table-hover">
            <thead>
                <tr>
                    <th>الصورة</th>
                    <th>الاسم بالعربي</th>
                    <th>الاسم بالانجليزي</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>

            <tbody>
                <?php
                if (!empty($rowofferSlider) && isset($rowofferSlider['offerSlider'])) {
                    $offerSliderId = (string) $rowofferSlider['offerSlider'];
                    foreach ($offers as $offer) {
                        if ((string) $offer['_id'] === $offerSliderId) {
                            echo '<tr>';
                            // عرض الصورة إذا كانت موجودة
                            if (!empty($rowofferSlider['image'])) {
                                echo '<td><img src="../images/' . $rowofferSlider['image'] . '" alt="Product Image" style="max-width: 100px;"></td>';
                            } else {
                                echo '<td>لا توجد صورة</td>';
                            }
                            echo '<td>' . $offer['name']['AR'] . '</td>';
                            echo '<td>' . $offer['name']['EN'] . '</td>';
                            echo '<td>
                        <a href="#" data-toggle="modal" data-target="#edit_popup" class="btn btn-primary btn-sm">تعديل</a>
                      </td>';
                            echo '</tr>';
                            break;
                        }
                    }
                } else {
                    echo '<tr><td colspan="4" class="text-center">لا يوجد عرض محدد</td></tr>';
                }
                ?>
            </tbody>
        </table>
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
                        <label class="col-form-label col-sm-3">عروض</label>
                        <div class="col-sm-9">
                            <select class="custom-select" name="offer_id" required>
                                <option value="" selected>اختر عرض</option>
                                <?php foreach ($offers as $offer): ?>
                                    <option value="<?php echo $offer['_id']; ?>">
                                        <?php echo $offer['name']['AR']; ?>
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
                            <img id="add_previewImage" src="#" alt="Preview Image"
                                style="display: none; max-width: 100%; height: auto;">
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
                        <label class="col-form-label col-sm-3">عرض</label>
                        <div class="col-sm-9">
                            <select class="custom-select" name="offer_id" required>
                                <option value="" selected>اختر عرض</option>
                                <?php foreach ($offers as $offer): ?>
                                    <option value="<?php echo $offer['_id']; ?>" <?php echo ((string) $offer['_id'] === $offerSliderId) ? 'selected' : ''; ?>>
                                        <?php echo $offer['name']['AR']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الصورة</label>
                        <div class="col-sm-9">
                            <label class="custom-file">
                                <input type="file" name="image" class="custom-file-input" id="imageInput">
                                <span class="custom-file-label">اختر صورة</span>
                            </label>
                            <?php if (!empty($rowofferSlider['image'])): ?>
                                <img id="edit_previewImage" src="../images/<?php echo $rowofferSlider['image']; ?>"
                                    alt="Preview Image" style="max-width: 100%; height: auto; margin-top: 10px;">
                            <?php else: ?>
                                <img id="edit_previewImage" src="#" alt="Preview Image"
                                    style="display: none; max-width: 100%; height: auto; margin-top: 10px;">
                            <?php endif; ?>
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