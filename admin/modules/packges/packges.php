<?php

require_once realpath(__DIR__ . '/../../../models/Package.php');
require_once realpath(__DIR__ . '/../../../models/Localization.php');
require_once realpath(__DIR__ . '/../../enum/ProductStatusEnum.php');
require_once realpath(__DIR__ . '/../../../models/Country.php');

$currentDateTime = date('Y-m-d H:i:s');

if (isset($_POST['add'])) {
    try {
        $localization = new Localization($_POST['nameAr'], $_POST['nameEn']);
        $insert_arr = array(
            'name' => $localization->toArray(),
            'start_date' => $_POST['start_date'],
            'end_date' => $_POST['end_date'],
            'price' => (float) $_POST['price'],
            'status' => (int) ProductStatusEnum::ACTIVE->value,
            'country_sale_id' => new MongoDB\BSON\ObjectId($_POST['country_sale_id']),
            'products' => [],
            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime,
        );

        $packageId = Package::insertPackage($mongoDBConnection, $insert_arr);
        print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=packageDetail&id=' . $packageId . '&success=2" />';
        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}
if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    Package::deletePackage($mongoDBConnection, $condition, $id);
    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=2" />';
    die;
}
$countries = Country::getCountryArrayByCondition($mongoDBConnection, []);

?>
<script>
    $(document).ready(function () {
        $('#empTable').DataTable({
            autoWidth: false,
            dom: '<"datatable-header"fl><"datatable-scroll"t><"datatable-footer"ip>',
            language: {
                url: 'assets/js/main/ar.json'
            },
            'processing': true,
            'serverSide': true,
            'serverMethod': 'post',
            'ajax': {
                'url': 'modules/ajax/packages/packages.php',
                'data': {
                    'cmd': '<?php echo $_GET['cmd']; ?>',
                }
            },
            'columns': [
                { data: 'country_sale_image' },
                { data: 'name.AR' },
                { data: 'name.EN' },
                { data: 'price' },
                { data: 'start_date' },
                { data: 'end_date' },
                { data: 'status' },
                { data: 'actions' },
                { data: 'created_at', visible: false }
            ],
            'columnDefs': [
                {
                    'targets': [7],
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
            ],
            order: [[8, 'desc']]
        });

    });
    $(document).on('change', '.employee-status', function () {
        var id = $(this).data('id');
        var status = $(this).is(':checked') ? 1 : 0;
        $.ajax({
            url: 'modules/packges/update_status.php',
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

<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex align-items-center">
            <h4 class="mr-2"><i class="icon-package mr-2"></i> <span class="font-weight-semibold">الباكج</span></h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
        </div>

        <div class="header-elements d-none mb-3 mb-lg-0 ml-auto">
            <div class="d-flex">
                <a href="#" data-toggle="modal" data-target="#add_popup" class="btn btn-link btn-float text-body">
                    <i class="icon-add"></i> <span>إضافة</span>
                </a>
            </div>
        </div>
    </div>
</div>


<div class="content pt-0">
    <div class="card" style="padding: 10px;">

        <table id='empTable' class='display dataTable table datatable-basic table-bordered table-striped table-hover '
            style="width: 100%;">
            <thead>
                <tr>
                    <th>البلد</th>
                    <th>الاسم</th>
                    <th>name</th>
                    <th>السعر</th>
                    <th>بداية الباكج</th>
                    <th>نهايةالباكج</th>
                    <th>الحالة</th>
                    <th>Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<div id="add_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h5 class="modal-title text-white"><i class="icon-package mr-2"></i>إضافة باكج</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <div class="modal-body">
                    <div class="mb-3">
                        <h6 class="font-weight-semibold mb-3"><i class="icon-file-text2 mr-2"></i>معلومات الباكج الأساسية</h6>
                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">اسم الباكج</label>
                            <div class="col-sm-9">
                                <div class="input-group">
                                    <span class="input-group-prepend">
                                        <span class="input-group-text"><i class="icon-bookmark"></i></span>
                                    </span>
                                    <input type="text" name="nameAr" required class="form-control" placeholder="اسم الباكج">
                                </div>
                            </div>
                        </div>
                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">Package Name</label>
                            <div class="col-sm-9">
                                <div class="input-group">
                                    <span class="input-group-prepend">
                                        <span class="input-group-text"><i class="icon-bookmark"></i></span>
                                    </span>
                                    <input type="text" name="nameEn" required class="form-control" placeholder="Package name">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <h6 class="font-weight-semibold mb-3"><i class="icon-calendar mr-2"></i>تواريخ الباكج</h6>
                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">بداية الباكج</label>
                            <div class="col-sm-9">
                                <div class="input-group">
                                    <span class="input-group-prepend">
                                        <span class="input-group-text"><i class="icon-calendar"></i></span>
                                    </span>
                                    <input type="datetime-local" id="start_date" name="start_date" required class="form-control">
                                </div>
                            </div>
                        </div>
                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">نهاية الباكج</label>
                            <div class="col-sm-9">
                                <div class="input-group">
                                    <span class="input-group-prepend">
                                        <span class="input-group-text"><i class="icon-calendar"></i></span>
                                    </span>
                                    <input type="datetime-local" id="end_date" name="end_date" required class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <h6 class="font-weight-semibold mb-3"><i class="icon-coin-dollar mr-2"></i>السعر والبلد</h6>
                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">سعر الباكج</label>
                            <div class="col-sm-9">
                                <div class="input-group">
                                    <span class="input-group-prepend">
                                        <span class="input-group-text"><i class="icon-coin-dollar"></i></span>
                                    </span>
                                    <input type="number" 
                                           id="price" 
                                           name="price" 
                                           step="0.01" 
                                           min="0" 
                                           required 
                                           class="form-control"
                                           placeholder="أدخل السعر">
                                </div>
                            </div>
                        </div>
                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">بلد المبيع</label>
                            <div class="col-sm-9">
                                <select name="country_sale_id" class="form-control form-control-select2" required>
                                    <option value="">اختر بلد المبيع</option>
                                    <?php
                                    if (isset($admin->Country_sale_id)) {
                                        foreach ($countries as $country) {
                                            if ((string) $country['_id'] === (string) $admin->Country_sale_id) { ?>
                                                <option value="<?php echo $country['_id']; ?>"
                                                    data-currency-ar="<?php echo $country['currency']['AR']; ?>"
                                                    data-currency-en="<?php echo $country['currency']['EN']; ?>" selected>
                                                    <?php echo $country['name']['AR']; ?>
                                                </option>
                                            <?php }
                                        }
                                    } else {
                                        foreach ($countries as $country) { ?>
                                            <option value="<?php echo $country['_id']; ?>"
                                                data-currency-ar="<?php echo $country['currency']['AR']; ?>"
                                                data-currency-en="<?php echo $country['currency']['EN']; ?>">
                                                <?php echo $country['name']['AR']; ?>
                                            </option>
                                        <?php }
                                    } ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-link" data-dismiss="modal"><i class="icon-cross2 mr-2"></i>إغلاق</button>
                    <button type="submit" name="add" value="1" class="btn btn-primary"><i class="icon-checkmark3 mr-2"></i>إضافة</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $('#add_popup').on('shown.bs.modal', function () {
        setTimeout(function () {
            if ($.fn.select2) {
                $('#add_popup').find('.form-control-select2').select2('destroy').select2({
                    dropdownParent: $('#add_popup'),
                    width: '100%'
                });
            }
        }, 300);
    });

</script>