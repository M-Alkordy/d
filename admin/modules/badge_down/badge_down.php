<?php

require_once realpath(__DIR__ . '/../../../models/BadgeDown.php');
require_once realpath(__DIR__ . '/../../../models/Localization.php');
$time = time();
$currentDateTime = date('Y-m-d H:i:s');

if (isset($_POST['add'])) {
    $localization = new Localization($_POST['titleAr'], $_POST['titleEn']);

    try {
        $insert_arr = array(
            'type' => $_POST['type'],
            'title' => $localization->toArray(),
            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime
        );
        if (!empty($_FILES['image']['name'])) {
            $img = upload_images('image', '../images/badge_downs/', $time . rand(0, 9) . '_main');
            $insert_arr['image'] = 'badge_downs/' . $img;
        } else {
            $insert_arr['image'] = null;
        }
        $inserted_id = BadgeDown::insertBadgeDown($mongoDBConnection, $insert_arr);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}

if (isset($_POST['edit'])) {
    $id = $_POST['edit'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];

    $localization = new Localization($_POST['titleAr'], $_POST['titleEn']);
    $update_arr = array(
        'type' => $_POST['type'],
        'title' => $localization->toArray(),
        'updated_at' => $currentDateTime
    );

    if ($_POST['type'] === 'image' && !empty($_FILES['image']['name'])) {
        $img = upload_images('image', '../images/badge_downs/', $time . rand(0, 9) . '_main');
        $update_arr['image'] = 'badge_downs/' . $img;
    }

    $update_obj = (object) $update_arr;
    BadgeDown::updateData($mongoDBConnection, $condition, $update_obj, $id);

    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
    die;
}


if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    BadgeDown::deleteBadgeDown($mongoDBConnection, $condition, $id);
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
                'url': 'modules/ajax/badge_downs.php',
                'data': {
                    'cmd': '<?php echo $_GET['cmd']; ?>'
                }
            },
            'columns': [
                { data: 'image' },
                { data: 'type' },
                { data: 'title.AR' },
                { data: 'title.EN' },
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
            <h4><i class="icon-shield-notice mr-2"></i> <span class="font-weight-semibold">البادج الأدنى</span></h4>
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
                    <th>النوع</th>
                    <th>الاسم (ar)</th>
                    <th>الاسم (en)</th>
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
                <h5 class="modal-title"><i class="icon-shield-notice mr-2"></i>إضافة البادج الأدنى</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <div class="modal-body">

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">النوع</label>
                        <div class="col-sm-9">
                            <select id="typeSelector" name="type" class="form-control" required
                                onchange="handleTypeChange()">
                                <option value="">اختر النوع</option>
                                <option value="text">نص</option>
                                <option value="image">صورة</option>
                            </select>
                        </div>
                    </div>

                    <div id="commonFields">
                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">الاسم بالعربي</label>
                            <div class="col-sm-9">
                                <input type="text" id="titleAr" name="titleAr" class="form-control"
                                    placeholder="الاسم بالعربي" required>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">الاسم بالانجليزي</label>
                            <div class="col-sm-9">
                                <input type="text" id="titleEn" name="titleEn" class="form-control"
                                    placeholder="الاسم بالانجليزي" required>
                            </div>
                        </div>
                    </div>

                    <div id="imageField" style="display: none;">
                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">الصورة</label>
                            <div class="col-sm-9">
                                <div class="custom-file">
                                    <input type="file" name="image" class="custom-file-input" id="imageInput"
                                        accept="image/*" onchange="handleFileChange(this)">
                                    <label class="custom-file-label" for="imageInput">اختر صورة</label>
                                </div>
                                <img id="previewImage" src="#" alt="Preview Image"
                                    style="display: none; max-width: 100%; height: auto; margin-top: 10px;">
                            </div>
                        </div>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                    <button type="submit" name="add" value="1" class="btn btn-primary">إضافة البادج الأدنى</button>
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
                <h5 class="modal-title">تعديل البادج الأدنى</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="edit_form" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <input type="hidden" name="edit" id="edit_id">

                <div class="modal-body">
                    <!-- نوع البادج -->
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">النوع</label>
                        <div class="col-sm-9">
                            <select id="edit_typeSelector" name="type" class="form-control" required>
                                <option value="text">نص</option>
                                <option value="image">صورة</option>
                            </select>
                        </div>
                    </div>

                    <!-- الاسم بالعربية -->
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الاسم بالعربي</label>
                        <div class="col-sm-9">
                            <input type="text" name="titleAr" id="edit_nameAr" required class="form-control"
                                placeholder="الاسم بالعربي">
                        </div>
                    </div>

                    <!-- الاسم بالإنجليزية -->
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الاسم بالانجليزي</label>
                        <div class="col-sm-9">
                            <input type="text" name="titleEn" id="edit_nameEn" required class="form-control"
                                placeholder="الاسم بالانجليزي">
                        </div>
                    </div>

                    <!-- رفع الصورة -->
                    <div id="edit_imageField" class="form-group row" style="display: none;">
                        <label class="col-form-label col-sm-3">الصورة</label>
                        <div class="col-sm-9">
                            <div class="custom-file">
                                <input type="file" name="image" class="custom-file-input" id="edit_imageInput"
                                    accept="image/*">
                                <label class="custom-file-label" for="edit_imageInput">اختر صورة</label>
                            </div>
                            <img id="edit_previewImage" src="#" alt="Preview Image"
                                style="display: none; max-width: 100%; height: auto; margin-top: 10px;">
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
            url: 'modules/ajax/get_badge_down_data.php',
            method: 'GET',
            data: { id: id },
            success: function (response) {
                var data = JSON.parse(response);

                modal.find('#edit_typeSelector').val(data.type);
                modal.find('#edit_nameAr').val(data.title.AR);
                modal.find('#edit_nameEn').val(data.title.EN);

                if (data.type === 'image') {
                    $('#edit_imageField').show();
                    if (data.image) {
                        modal.find('#edit_previewImage').attr('src', '../' + data.image).show();
                    }
                } else {
                    $('#edit_imageField').hide();
                }
            },
            error: function (xhr, status, error) {
                console.error("Error: " + error);
            }
        });
    });

    $('#edit_typeSelector').on('change', function () {
        if ($(this).val() === 'image') {
            $('#edit_imageField').show();
        } else {
            $('#edit_imageField').hide();
        }
    });



</script>

<script>
    document.getElementById('typeSelector').addEventListener('change', function () {
        const type = this.value;
        const imageField = document.getElementById('imageField');
        const arabicTextField = document.getElementById('arabicTextField');
        const englishTextField = document.getElementById('englishTextField');

        if (type === 'image') {
            imageField.style.display = 'block';
        } else {
            imageField.style.display = 'none';
        }

        arabicTextField.style.display = 'block';
        englishTextField.style.display = 'block';
    });


</script>

<script>
    document.getElementById('typeSelector').addEventListener('change', function () {
        const type = this.value;
        const imageField = document.getElementById('imageField');

        if (type === 'image') {
            imageField.style.display = 'block';
        } else {
            imageField.style.display = 'none';
        }
    });

</script>

<script>
    function handleTypeChange() {
        const typeSelector = document.getElementById('typeSelector');
        const titleAr = document.getElementById('titleAr');
        const titleEn = document.getElementById('titleEn');
        const imageInput = document.getElementById('imageInput');

        titleAr.setAttribute('required', 'required');
        titleEn.setAttribute('required', 'required');

        if (typeSelector.value === 'image') {
            imageInput.setAttribute('required', 'required');
        } else {
            imageInput.removeAttribute('required');
        }
    }

</script>