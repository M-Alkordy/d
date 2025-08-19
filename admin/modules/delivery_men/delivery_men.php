<?php

require_once realpath(__DIR__ . '/../../../models/DeliveryMan.php');
require_once realpath(__DIR__ . '/../../../models/Localization.php');
$time = time();
$currentDateTime = date('Y-m-d H:i:s');

if (isset($_POST['add'])) {
    try {
        $insert_arr = array(
            'name' => $_POST['name'],
            'address' => $_POST['address'],
            'phone' => $_POST['phone'],
            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime
        );

        if (!empty($_FILES['image']['name'])) {
            $img = upload_images('image', '../images/delivery_men/', $time . rand(0, 9) . '_main');
            $insert_arr['image'] = 'delivery_men/' . $img;
        } else {
            $insert_arr['image'] = null;
        }
        $inserted_id = DeliveryMan::insertDeliveryMan($mongoDBConnection, $insert_arr);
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
        'name' => $_POST['name'],
        'address' => $_POST['address'],
        'phone' => $_POST['phone'],
    );
    if (!empty($_FILES['image']['name'])) {
        $img = upload_images('image', '../images/delivery_men/', $time . rand(0, 9) . '_main');
        $update_arr['image'] = 'delivery_men/' . $img;
    }
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];

    $update = DeliveryMan::updateData($mongoDBConnection, $condition, $update_arr, $id);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
    die;
}

if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    DeliveryMan::deleteDeliveryMan($mongoDBConnection, $condition, $id);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=2" />';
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
                'url': 'modules/ajax/delivery_men/delivery_men.php',
                'data': {
                    'cmd': '<?php echo $_GET['cmd']; ?>'
                }
            },
            'columns': [
                { data: 'image' },
                { data: 'name' },
                { data: 'address' },
                {
                    data: 'phone',
                    render: function (data, type, row) {
                        return '<span style="direction: ltr; display: inline-block;">' + data + '</span>';
                    }
                },
                { data: 'actions' }
            ],
            'columnDefs': [
                {
                    'targets': [4], // index of the actions column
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
        <div class="page-title d-flex">
            <h4><i class="icon-car"></i> <span class="font-weight-semibold">عامل التوصيل</h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
        </div>

        <div class="header-elements d-none mb-3 mb-lg-0">
            <div class="d-flex justify-content-center">
                <a href="#" data-toggle="modal" data-target="#add_popup" class="btn btn-link btn-float text-body"><i
                        class="icon-add"></i> <span>إضافة</span></a>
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
                    <th>صورة</th>
                    <th>الاسم</th>
                    <th>العنوان</th>
                    <th>الرقم</th>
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
                <h5 class="modal-title">إضافة عامل توصيل</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal ">
                <div class="modal-body">

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الاسم</label>
                        <div class="col-sm-9">
                            <input type="text" name="name" value="" required="" class="form-control"
                                placeholder="الاسم">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">العنوان</label>
                        <div class="col-sm-9">
                            <input type="text" name="address" value="" required="" class="form-control"
                                placeholder="العنوان">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الرقم</label>
                        <div class="col-sm-9">
                            <input type="text" name="phone" value="" required="" class="form-control"
                                placeholder="الرقم">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الصورة</label>
                        <div class="col-sm-9">
                            <label class="custom-file">
                                <input type="file" name="image" class="custom-file-input" required
                                    onchange="handleFileChange(this)">
                                <span class="custom-file-label">اختر صورة</span>
                            </label>
                            <img id="previewImage" src="#" alt="Preview Image"
                                style="display: none; max-width: 100%; height: auto;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                    <button type="submit" name="add" value="1" class="btn btn-primary">إضافة</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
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
                            <input type="text" name="name" id="edit_name" required class="form-control"
                                placeholder="الاسم">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">العنوان</label>
                        <div class="col-sm-9">
                            <input type="text" name="address" id="edit_addrees" required class="form-control"
                                placeholder="العنوان">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الرقم</label>
                        <div class="col-sm-9">
                            <input type="text" name="phone" id="edit_phone" required class="form-control"
                                placeholder="الرقم">
                        </div>
                    </div>


                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الصورة</label>
                        <div class="col-sm-9">
                            <label class="custom-file">
                                <input type="file" name="image" id="edit_image" class="custom-file-input"
                                    onchange="handleFileChange(this)">
                                <span class="custom-file-label">اختر صورة</span>
                            </label>
                            <img id="edit_previewImage" src="#" alt="Preview Image"
                                style="display: none; max-width: 100%; height: auto;">
                        </div>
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
            url: 'modules/ajax/delivery_men/get_delivery_man_data.php',
            method: 'GET',
            data: { id: id },
            success: function (response) {
                var data = JSON.parse(response);
                modal.find('#edit_name').val(data.name);
                modal.find('#edit_addrees').val(data.name);
                modal.find('#edit_phone').val(data.phone);
                if (data.image) {
                    var imagePath = '../images/' + data.image;
                    modal.find('#edit_previewImage').attr('src', imagePath).show();
                } else {
                    modal.find('#edit_previewImage').hide();
                }
            },
            error: function (xhr, status, error) {
                console.error("Error: " + error);
            }
        });
    });

</script>