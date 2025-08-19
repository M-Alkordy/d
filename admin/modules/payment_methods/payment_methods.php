<?php

require_once realpath(__DIR__ . '/../../../models/PaymentMethod.php');
require_once realpath(__DIR__ . '/../../../models/Localization.php');
$time = time();
$currentDateTime = date('Y-m-d H:i:s');

if (isset($_POST['add'])) {
    $localization = new Localization($_POST['nameAr'], $_POST['nameEn']);

    try { 
        $insert_arr = array(
            'name' => $localization->toArray(),
            'status' => 1,
            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime
        );
        $inserted_id = PaymentMethod::insertPaymentMethod($mongoDBConnection, $insert_arr);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}


if (isset($_POST['edit'])) {
    $id = $_POST['edit'];
    $update_arr = array(
        'name.AR' => $_POST['nameAR'],
        'name.EN' => $_POST['nameEN'],
    );
  
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];

    $update = PaymentMethod::updateData($mongoDBConnection, $condition, $update_arr, $id);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
    die;
}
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
                'url': 'modules/ajax/payment_methods/payment_methods.php',
                'data': {
                    'cmd': '<?php echo $_GET['cmd']; ?>'
                }
            },
            'columns': [
                { data: 'name.AR' },
                { data: 'name.EN' },
                { data: 'actions' }

            ],
            'columnDefs': [
                {
                    'targets': [2],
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
    });
</script>


<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-credit-card mr-2"></i> <span class="font-weight-semibold">وسائل الدفع</h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
        </div>

        <!-- <div class="header-elements d-none mb-3 mb-lg-0">
            <div class="d-flex justify-content-center">
                <a href="#" data-toggle="modal" data-target="#add_popup" class="btn btn-link btn-float text-body"><i
                        class="icon-add"></i> <span>إضافة</span></a>
            </div>
        </div> -->
    </div>
</div>

<div class="content pt-0">
    <div class="card" style="padding: 10px;">

        <table id='empTable' class='display dataTable table datatable-basic table-bordered table-striped table-hover '
            style="width: 100%;">
            <thead>
                <tr>
                    <th>الاسم (ar)</th>
                    <th>الاسم (en)</th>
                    <th>#</th>

                </tr>
            </thead>
        </table>
    </div>
</div>

<div id="add_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إضافة علامة تجارية</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal ">
                <div class="modal-body">

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الاسم بالعربي</label>
                        <div class="col-sm-9">
                            <input type="text" name="nameAr" value="" required="" class="form-control"
                                placeholder="الاسم بالعربي">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الاسم بالانجليزي</label>
                        <div class="col-sm-9">
                            <input type="text" name="nameEn" value="" required="" class="form-control"
                                placeholder="الاسم بالانجليزي">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                    <button type="submit" name="add" value="1" class="btn btn-primary">إضافة علامة تجارية</button>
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
                <input type="hidden" name="edit" id="edit_id">
                <div class="modal-body">

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الاسم</label>
                        <div class="col-sm-9">
                            <input type="text" name="nameAR" id="edit_name_ar" required class="form-control"
                                placeholder="الاسم بالعربي">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الاسم بالانجليزي</label>
                        <div class="col-sm-9">
                            <input type="text" name="nameEN" id="edit_name_en" required class="form-control"
                                placeholder="الاسم بالانجليزي">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                        <button type="submit" class="btn btn-primary">تعديل</button>
                    </div>
            </form>
        </div>
    </div>
</div>

<script>
    $('#edit_popup').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var id = button.data('id');
        var modal = $(this);
        modal.find('#edit_id').val(id);
        $.ajax({
            url: 'modules/ajax/payment_methods/get_data_payment_methods.php',
            method: 'GET',
            data: { id: id },
            success: function (response) {
                var data = JSON.parse(response);
                modal.find('#edit_name_ar').val(data.name.AR);
                modal.find('#edit_name_en').val(data.name.EN);
                modal.find('#edit_type').val(data.type);
            },
            error: function (xhr, status, error) {
                console.error("Error: " + error);
            }
        });
    });

</script>