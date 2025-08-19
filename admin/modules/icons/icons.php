<?php

require_once realpath(__DIR__ . '/../../../models/Icon.php');
require_once realpath(__DIR__ . '/../../../models/Localization.php');
$time = time();
$currentDateTime = date('Y-m-d H:i:s');

if (isset($_POST['add'])) {
    $localization = new Localization($_POST['nameAr'], $_POST['nameEn']);
    $localizationDescription = new Localization($_POST['description_ar'], $_POST['description_en']);

    try {
        $insert_arr = array(
            'title' => $localization->toArray(),
            'description' => $localizationDescription->toArray(),
            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime
        );

        if (!empty($_FILES['image']['name'])) {
            $img = upload_images('image', '../images/icons/', $time . rand(0, 9) . '_main');
            $insert_arr['image'] = 'icons/' . $img;
        } else {
            $insert_arr['image'] = null;
        }
        $inserted_id = Icon::insertIcon($mongoDBConnection, $insert_arr);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}

if (isset($_POST['edit'])) {
    $localization = new Localization($_POST['nameAr'], $_POST['nameEn']);
    $localizationDescription = new Localization($_POST['description_ar'], $_POST['description_en']);
    $id = $_POST['edit'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $existingIcon = Icon::getIconByCondition($mongoDBConnection, $condition);

    $update_arr = array(
        'title' => $localization->toArray(),
        'description' => $localizationDescription->toArray()
    );

    if (!empty($_FILES['image']['name'])) {
        $img = upload_images('image', '../images/icons/', $time . rand(0, 9) . '_main');
        $update_arr['image'] = 'icons/' . $img;
    } else {
        if (!empty($existingIcon) && isset($existingIcon[0]['image'])) {
            $update_arr['image'] = $existingIcon[0]['image'];
        } else {
            $update_arr['image'] = null;
        }
    }

    $update = Icon::updateData($mongoDBConnection, $condition, $update_arr, $id);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
    die;
}

if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    Icon::deleteIcon($mongoDBConnection, $condition, $id);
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
                'url': 'modules/ajax/products/icons.php',
                'data': {
                    'cmd': '<?php echo $_GET['cmd']; ?>'
                }
            },
            'columns': [
                { data: 'image' },
                { data: 'title.AR' },
                { data: 'title.EN' },
                { data: 'description.AR' },
                { data: 'description.EN' },
                { data: 'actions' }
            ],
            'columnDefs': [
                {
                    'targets': [5], // index of the actions column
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
            <h4><i class="icon-images3 mr-2"></i> <span class="font-weight-semibold">الايقونات</span></h4>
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
                    <th>الصورة</th>
                    <th>الاسم (ar)</th>
                    <th>الاسم (en)</th>
                    <th>الوصف بالعربي</th>
                    <th>الوصف بالانجليزي</th>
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
                <h5 class="modal-title">إضافة ايقونة</h5>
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

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الوصف بالعربي</label>
                        <div class="col-sm-9">
                            <textarea class="form-control custom-textarea summernote" name="description_ar" required
                                placeholder="الوصف"></textarea>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الوصف بالانجليزي</label>
                        <div class="col-sm-9">
                            <textarea class="form-control custom-textarea summernote" name="description_en" required
                                placeholder="الوصف"></textarea>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3 font-weight-bold">الصورة</label>
                        <div class="col-sm-9">
                            <label class="custom-file">
                                <input type="file" name="image" class="custom-file-input" required
                                    onchange="handleFileChange(this)">
                                <span class="custom-file-label">اختر صورة</span>
                            </label>
                            <img id="previewImage" src="#" alt="Preview Image"
                                style="display: none; max-width: 100%; height: auto; margin-top: 10px;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-link" data-dismiss="modal">
                        <i class="icon-cross2 mr-1"></i> إغلاق
                    </button>
                    <button type="submit" name="add" id="addIconBtn" class="btn btn-primary">
                        <i class="icon-checkmark3 mr-1"></i> إضافة ايقونة
                    </button>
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
                <h5 class="modal-title">تعديل ايقونة</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="edit_form" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <input type="hidden" name="edit" id="edit_id">
                <div class="modal-body">
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الاسم بالعربي</label>
                        <div class="col-sm-9">
                            <input type="text" name="nameAr" id="edit_nameAr" required class="form-control"
                                placeholder="الاسم بالعربي">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الاسم بالانجليزي</label>
                        <div class="col-sm-9">
                            <input type="text" name="nameEn" id="edit_nameEn" required class="form-control"
                                placeholder="الاسم بالانجليزي">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الوصف بالعربي</label>
                        <div class="col-sm-9">
                            <textarea class="summernote" id="edit_description_ar" name="description_ar" required
                                class="form-control custom-textarea" placeholder="الوصف"></textarea>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الوصف بالانجليزي</label>
                        <div class="col-sm-9">
                            <textarea class="summernote" name="description_en" id="edit_description_en" required
                                class="form-control custom-textarea" placeholder="الوصف"></textarea>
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
            url: 'modules/ajax/get_icon_data.php',
            method: 'GET',
            data: { id: id },
            success: function (response) {
                var data = JSON.parse(response);
                modal.find('#edit_nameAr').val(data.title.AR);
                modal.find('#edit_nameEn').val(data.title.EN);
                modal.find('#edit_description_ar').summernote('code', data.description.AR);
                modal.find('#edit_description_en').summernote('code', data.description.EN);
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