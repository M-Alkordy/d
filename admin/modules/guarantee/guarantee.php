<?php

require_once realpath(__DIR__ . '/../../../models/Guarantee.php');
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
        $inserted_id = Guarantee::insertGuarantee($mongoDBConnection, $insert_arr);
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
    $update_arr = array(
        'title' => $localization->toArray(),
        'description' => $localizationDescription->toArray(),
        'updated_at' => $currentDateTime
    );
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $update_obj = (object) $update_arr;
    $update = Guarantee::updateData($mongoDBConnection, $condition, $update_obj, $id);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
    die;
}

if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    Guarantee::deleteGuarantee($mongoDBConnection, $condition, $id);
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
                'url': 'modules/ajax/products/guarantees.php',
                'data': {
                    'cmd': '<?php echo $_GET['cmd']; ?>'
                }
            },
            'columns': [
                { data: 'title.AR' },
                { data: 'title.EN' },
                { data: 'description.AR' },
                { data: 'description.EN' },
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
            <h4><i class="icon-shield2 mr-2"></i> <span class="font-weight-semibold">الضمان</span></h4>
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
                <h5 class="modal-title">إضافة ضمان</h5>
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
                            <textarea class="summernote" name="description_ar" required
                                class="form-control custom-textarea" placeholder="الوصف"></textarea>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الوصف بالانجليزي</label>
                        <div class="col-sm-9">
                            <textarea class="summernote" name="description_en" required
                                class="form-control custom-textarea" placeholder="الوصف"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                    <!-- <button type="submit" name="add" value="1" class="btn btn-primary">إضافة ضمان</button> -->
                    <button type="submit" name="add" value="1" onclick="validateSummernoteFields(event)"
                        class="btn btn-primary">إضافة</button>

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
                <h5 class="modal-title">تعديل الضمان</h5>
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
            url: 'modules/ajax/get_guarantee_data.php',
            method: 'GET',
            data: { id: id },
            success: function (response) {
                var data = JSON.parse(response);

                // Set the name fields
                modal.find('#edit_nameAr').val(data.title.AR);
                modal.find('#edit_nameEn').val(data.title.EN);

                // Set the description fields using Summernote
                modal.find('#edit_description_ar').summernote('code', data.description.AR);
                modal.find('#edit_description_en').summernote('code', data.description.EN);

                // Set the image if it exists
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
<script>
    function validateSummernoteFields(event) {
        const descriptionAr = $('.summernote[name="description_ar"]').summernote('code').trim();
        const descriptionEn = $('.summernote[name="description_en"]').summernote('code').trim();

        // التحقق من الحقل العربي
        if (descriptionAr === '' || descriptionAr === '<p><br></p>') {
            event.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'حقل الوصف بالعربي فارغ',
                text: 'يرجى إدخال الوصف بالعربي قبل إرسال النموذج',
                confirmButtonText: 'حسنًا',
                confirmButtonColor: '#3085d6'
            });
            return false;
        }

        // التحقق من الحقل الإنجليزي
        if (descriptionEn === '' || descriptionEn === '<p><br></p>') {
            event.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'حقل الوصف بالإنجليزي فارغ',
                text: 'يرجى إدخال الوصف بالإنجليزي قبل إرسال النموذج',
                confirmButtonText: 'حسنًا',
                confirmButtonColor: '#3085d6'
            });
            return false;
        }
    }

</script>