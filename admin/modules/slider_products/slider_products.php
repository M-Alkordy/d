<?php

require_once realpath(__DIR__ . '/../../../models/SliderProduct.php');
require_once realpath(__DIR__ . '/../../../models/Localization.php');
require_once realpath(__DIR__ . '/../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../models/Country.php');

$currentDateTime = date('Y-m-d H:i:s');

if (isset($_POST['add'])) {
    try {
        $localization = new Localization($_POST['nameAr'], $_POST['nameEn']);
        $insert_arr = array(
            'name' => $localization->toArray(),
            'country_sale_id' => new MongoDB\BSON\ObjectId($_POST['country_sale_id']),
            'products' => [],
            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime,
        );

        $SliderProductId = SliderProduct::insertSliderProduct($mongoDBConnection, $insert_arr);
        print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=SliderProduct&id=' . $SliderProductId . '&success=2" />';
        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}

if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $SliderProduct = SliderProduct::getSliderProductArrayByCondition($mongoDBConnection, $condition);
    SliderProduct::deleteSliderProduct($mongoDBConnection, $condition, $id);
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
                'url': 'modules/ajax/SliderProducts/SliderProducts.php',
                'data': {
                    'cmd': '<?php echo $_GET['cmd']; ?>',
                    'country_sale': '<?php echo isset($_GET["country_sale"]) ? $_GET["country_sale"] : ''; ?>',

                }
            },
            'columns': [
                { data: 'country_sale_image' },
                { data: 'nameAr' },
                { data: 'nameEn' },
                { data: 'actions' }
            ],
            'columnDefs': [
                {
                    'targets': [3], // index of the actions column
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                },
                {
                    'targets': [0], // index of the actions column
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                }
            ]
        });

    });
</script>


<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex align-items-center">
            <h4 class="mr-2"><i class="icon-images2 mr-2"></i> <span class="font-weight-semibold">سلايدر المنتجات</span></h4>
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
                    <th>Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<div id="add_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إضافة سلايدر</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal ">
                <div class="modal-body">
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">اسم السلايدر</label>
                        <div class="col-sm-9">
                            <input type="text" name="nameAr" required class="form-control" placeholder="اسم السلايدر">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">Slider Product name</label>
                        <div class="col-sm-9">
                            <input type="text" name="nameEn" required class="form-control" placeholder="SliderProduct name">
                        </div>
                    </div>
                    
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">بلد المبيع</label>
                        <div class="col-sm-9">
                            <select name="country_sale_id" class="form-control form-control-select2" required>
                                <option value="">اختر بلد المبيع</option>
                                <?php
                                // Check if the admin has a specific Country_sale_id
                                if (isset($admin->Country_sale_id)) {
                                    // Display only the country that matches admin's Country_sale_id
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
                                    // If admin has no specific Country_sale_id, show all options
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
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                    <button type="submit" name="add" value="1" class="btn btn-primary">إضافة سلايدر</button>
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