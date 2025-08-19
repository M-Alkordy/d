<?php
require_once realpath(__DIR__ . '/../../../models/Page.php');
require_once realpath(__DIR__ . '/../../../models/Localization.php');
require_once realpath(__DIR__ . '/../../../models/Brand.php');

$time = time();
$currentDateTime = date('Y-m-d H:i:s');
$rowId = $_GET['rowId'] ?? null;
$pageId = $_GET['pageId'] ?? null;

$page = Page::getPageArrayByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($pageId)])[0];
$brands = Brand::getBrandByCondition($mongoDBConnection, []);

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
                    if (!isset($row['brandSlider'])) {
                        $row['brandSlider'] = [];
                    }
                    foreach ($_POST['brand_id'] as $brandId) {
                        if (!in_array($brandId, iterator_to_array($row['brandSlider']))) {
                            $row['brandSlider'][] = $brandId;
                        }
                    }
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


if (isset($_GET['deleteBrand'])) {
    try {
        if (!empty($page)) {
            $brandIdToDelete = $_GET['deleteBrand'];
            foreach ($page['rows'] as &$row) {
                if ((string) $row['_id'] === (string) $rowId) {
                    if (isset($row['brandSlider'])) {
                        $brandSliderArray = iterator_to_array($row['brandSlider']);
                        
                        $brandSliderArray = array_map(function ($item) {
                            if (is_object($item) && method_exists($item, '__toString')) {
                                return (string) $item;
                            }
                            return $item; 
                        }, $brandSliderArray);
                        
                        $row['brandSlider'] = array_filter($brandSliderArray, function ($brandId) use ($brandIdToDelete) {
                            return (string) $brandId !== (string) $brandIdToDelete;
                        });
                    }
                    Page::updateData($mongoDBConnection, ['_id' => $page['_id']], $row);
                    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&pageId=' . $_GET['pageId'] . '&rowId=' . $rowId . '&success=1" />';
                    break;
                }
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
            $rowbrand = $row ?? [];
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
                <span class="font-weight-semibold">العلامة التجارية</span>
            </h4>
        </div>
        <?php if (!isset($rowbrand['product_slider'])): ?>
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
                    <th>الاسم بالعربي</th>
                    <th>الاسم بالانجليزي</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (!empty($rowbrand) && isset($rowbrand['brandSlider'])) {
                    $brandSliderArray = iterator_to_array($rowbrand['brandSlider']);
                    foreach ($brands as $brand) {
                        if (in_array((string) $brand['_id'], $brandSliderArray)) {
                            echo '<tr>';
                            echo '<td>' . $brand['name']['AR'] . '</td>';
                            echo '<td>' . $brand['name']['EN'] . '</td>';
                            echo '<td>
                        <a href="index.php?cmd=' . $_GET["cmd"] . '&pageId=' . $_GET['pageId'] . '&rowId=' . $rowId . '&deleteBrand=' . $brand['_id'] . '" class="btn btn-danger btn-sm">حذف</a>
                      </td>';
                            echo '</tr>';
                        }
                    }
                } else {
                    echo '<tr><td colspan="4" class="text-center">لا يوجد علامة تجارية محددة</td></tr>';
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
                        <label class="col-form-label col-sm-3">علامة تجارية</label>
                        <div class="col-sm-9">
                            <select class="form-control select2" name="brand_id[]" multiple="multiple" required>
                                <?php foreach ($brands as $brand): ?>
                                    <option value="<?php echo $brand['_id']; ?>">
                                        <?php echo $brand['name']['AR']; ?>
                                    </option>
                                <?php endforeach; ?>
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

<script>
    $(document).ready(function() {
        $('.select2').select2({
            placeholder: "اختر العلامات التجارية",
            allowClear: true,
            dir: "rtl",
            language: "ar",
            width: '100%'
        });
    });
</script>