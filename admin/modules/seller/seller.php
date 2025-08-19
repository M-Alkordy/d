<?php
require_once realpath(__DIR__ . '/../../../models/Country.php');

$time = time();
$currentDateTime = date('Y-m-d H:i:s');

if (isset($_POST['edit'])) {
    $id = $_POST['edit'];
    $update_arr = array(
        'name' => $_POST['name'],
        'phone' => $_POST['phone'],
        'email' => $_POST['email'],
        'address' => $_POST['address'],
        'name_store' => $_POST['name_store'],
        'country_sale_id' => new MongoDB\BSON\ObjectId($_POST['country_sale_id']),
        'commercial_registration_no' => $_POST['commercial_registration_no'],
        'date_commercial_registry' => $_POST['date_commercial_registry'],
        'gender' => $_POST['gender'],
        'commission_rate' => floatval($_POST['commission_rate']),
        'is_basic' => 0,
        'status' => 1,
        'is_seen' => isset($_POST['is_seen']) ? intval($_POST['is_seen']) : 0,
        'updated_at' => $currentDateTime
    );

    if (!empty($_FILES['image']['name'])) {
        $img = upload_images('image', '../images/sellers/', $time . rand(0, 9) . '_main');
        $update_arr['image'] = 'sellers/' . $img;
    }

    if (isset($_POST['password']) && !empty($_POST['password'])) {
        $password_jwt = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $update_arr['password'] = $password_jwt;
    }

    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $update_obj = (object) $update_arr;
    $update = Admin::updateData($mongoDBConnection, $condition, $update_obj);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
    die;
}

if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    Admin::deleteAdmins($mongoDBConnection, $condition);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=2" />';
    die;
}

if (isset($_POST['add'])) {
    try {

        $insert_arr = array(
            'name' => $_POST['name'],
            'phone' => $_POST['phone'],
            'email' => $_POST['email'],
            'country_sale_id' => new MongoDB\BSON\ObjectId($_POST['country_sale_id']),
            'name_store' => $_POST['name_store'],
            'commercial_registration_no' => $_POST['commercial_registration_no'],
            'date_commercial_registry' => $_POST['date_commercial_registry'],
            'gender' => $_POST['gender'],
            'address' => $_POST['address'],
            'commission_rate' => floatval($_POST['commission_rate']),
            'is_basic' => 0,
            'status' => 1,
            'is_seen' => isset($_POST['is_seen']) ? intval($_POST['is_seen']) : 0,
            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime
        );

        if (!empty($_FILES['image']['name'])) {
            $img = upload_images('image', '../images/sellers/', $time . rand(0, 9) . '_main');
            $insert_arr['image'] = 'sellers/' . $img;
        } else {
            $insert_arr['image'] = null;
        }

        if (!empty($_FILES['cover_image']['name'])) {
            $cover_img = upload_images('cover_image', '../images/sellers/', $time . rand(0, 9) . '_cover');
            $insert_arr['cover_image'] = 'sellers/' . $cover_img;
        } else {
            $insert_arr['cover_image'] = null;
        }

        if (isset($_POST['password']) && (!empty($_POST['password']))) {
            $password_jwt = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $insert_arr['password'] = $password_jwt;
        }
        $insert_arr['modules'] = [
            [
                "edit" => 1,
                "add" => 1,
                "update" => 1,
                "delete" => 1,
                "name" => "منتجات",
                "links" => "products",
                "show" => 1,
                "icon" => "icon-copy",
                "status" => 1
            ],
            [
                "edit" => 1,
                "add" => 1,
                "update" => 1,
                "delete" => 1,
                "name" => "اضافة منتج",
                "links" => "addProduct",
                "show" => 1,
                "icon" => "icon-users",
                "status" => 0
            ],
            [
                "edit" => 1,
                "add" => 1,
                "update" => 1,
                "delete" => 1,
                "name" => "product",
                "links" => "product",
                "show" => 1,
                "icon" => "icon-users",
                "status" => 0
            ],
            [
                "edit" => 1,
                "add" => 1,
                "update" => 1,
                "delete" => 1,
                "name" => "ادارة منتجات البائعون",
                "links" => "productSellerManage",
                "show" => "1",
                "icon" => "icon-copy",
                "status" => 1
            ],
            [
                "edit" => 1,
                "add" => 1,
                "update" => 1,
                "delete" => 1,
                "name" => "سمات المنتج",
                "links" => "attributeProduct",
                "show" => "1",
                "icon" => "icon-copy",
                "status" => 0
            ],
            [
                "edit" => 1,
                "add" => 1,
                "update" => 1,
                "delete" => 1,
                "name" => "بروفايل",
                "links" => "profile",
                "show" => "1",
                "icon" => "icon-copy",
                "status" => 0
            ],
        ];


        $inserted_id = Admin::insertAdmin($mongoDBConnection, $insert_arr);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}

$countries = Country::getCountryArrayByCondition($mongoDBConnection, []);
?>
<script>
    $(document).ready(function () {
        // Initialize DataTable
        var table = $('#empTable').DataTable({
            autoWidth: false,
            dom: '<"datatable-header"fl><"datatable-scroll"t><"datatable-footer"ip>',
            language: {
                url: 'assets/js/main/ar.json'
            },
            processing: true,
            serverSide: true,
            serverMethod: 'post',
            ajax: {
                url: 'modules/ajax/seller.php',
                data: function (data) {
                    data.cmd = '<?php echo $_GET['cmd']; ?>';
                    data.status = $('#statusFilter').val(); // Add status filter
                    data.is_seen = $('#visibilityFilter').val(); // Add visibility filter
                    data.seller_id = $('#sellerFilter').val();
                }
            },
            columns: [
                { data: 'image' },
                { data: 'name' },
                { data: 'email' },
                {
                    data: 'phone',
                    render: function (data, type, row) {
                        return '<span style="direction: ltr; display: inline-block;">' + data + '</span>';
                    }
                },
                { data: 'country' },
                { data: 'commission_rate' },
                { data: 'status' },
                { data: 'is_seen' },
                { 
                    data: 'actions',
                }
            ],
            columnDefs: [
                {
                    targets: [6],
                    searchable: true,
                    orderable: true,
                    className: 'dt-body-center'
                },
                {
                    targets: [7],
                    searchable: true,
                    orderable: true,
                    className: 'dt-body-center'
                },
                {
                    targets: [0],
                    searchable: false,
                    orderable: false,
                    className: 'dt-body-center'
                },
                {
                    targets: [8],
                    searchable: false,
                    orderable: false,
                    className: 'dt-body-center'
                }
            ],
            order: [[1, 'asc']] // Default sort by the second column (name)
        });

        // Trigger table reload on dropdown changes
        $('#statusFilter, #visibilityFilter, #sellerFilter').on('change', function () {
            table.ajax.reload();
        });
    });
</script>

<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-store2"></i> <span class="font-weight-semibold">البائعون</h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
        </div>

        <div class="header-elements d-none mb-3 mb-lg-0">
            <div class="d-flex justify-content-center">
                <div class="header-elements d-none mb-3 mb-lg-0">
                    <div class="d-flex justify-content-center">
                        <a href="#" data-toggle="modal" data-target="#add_popup"
                            class="btn btn-link btn-float text-body"><i class="icon-add"></i> <span>إضافة</span></a>
                    </div>
                </div>

            </div>
        </div>

    </div>

</div>

<!-- Add Modal -->
<div class="content pt-0">
    <div class="card">
        <!-- Improved filter design with pending status -->
        <div class="card-header bg-light d-flex align-items-center py-2">
            <div class="mr-3">
                <label class="font-weight-semibold mb-0 text-primary">
                    <i class="icon-filter3 mr-2"></i>تصفية حسب الحالة:
                </label>
            </div>
            <div class="mr-3" style="width: 200px;">
                <select id="statusFilter" class="form-control select-search" data-fouc>
                    <option value="all">الكل</option>
                    <option value="1">
                        <span class="text-success">نشط</span>
                    </option>
                    <option value="2">
                        <span class="text-warning">قيد الانتظار</span>
                    </option>
                    <option value="0">
                        <span class="text-danger">غير نشط</span>
                    </option>
                </select>
            </div>
            <div class="mr-3">
                <label class="font-weight-semibold mb-0 text-info">
                    <i class="icon-eye mr-2"></i>تصفية حسب الظهور:
                </label>
            </div>
            <div style="width: 200px;">
                <select id="visibilityFilter" class="form-control select-search" data-fouc>
                    <option value="all">الكل</option>
                    <option value="1">
                        <span class="text-success">مرئي في الموقع</span>
                    </option>
                    <option value="0">
                        <span class="text-muted">مخفي من الموقع</span>
                    </option>
                </select>
            </div>
        </div>

        <div class="card-body">
            <table id='empTable'
                class='display dataTable table datatable-basic table-bordered table-striped table-hover'
                style="width: 100%;">
                <thead>
                    <tr>
                        <th>الصورة</th>
                        <th>الاسم</th>
                        <th>البريد الالكتروني</th>
                        <th>الرقم</th>
                        <th>البلد</th>
                        <th>نسبة العمولة</th>
                        <th>الحالة</th>
                        <th>ظاهر في الموقع</th>
                        <th>Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<div id="edit_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">تعديل بائع</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="edit_form" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <input type="hidden" name="edit" id="edit_id">
                <div class="modal-body">
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">البريد الإلكتروني</label>
                        <div class="col-sm-9">
                            <input type="email" name="email" id="email" required class="form-control"
                                placeholder="البريد الإلكتروني">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">كلمة المرور</label>
                        <div class="col-sm-9">
                            <input type="password" name="password" class="form-control"
                                placeholder="اتركها فارغة لعدم التغيير">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">Gender</label>
                        <div class="col-sm-9">
                            <select name="gender" class="form-control">
                                <option value="1">ذكر</option>
                                <option value="2">أنثى</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">اسم البائع</label>
                        <div class="col-sm-9">
                            <input type="text" name="name" id="edit_name" required class="form-control"
                                placeholder="اسم البائع">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">رقم البائع</label>
                        <div class="col-sm-9">
                            <input type="text" name="phone" id="edit_phone" required class="form-control"
                                placeholder="رقم البائع">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">اسم المتجر</label>
                        <div class="col-sm-9">
                            <input type="text" name="name_store" id="edit_name_store" required class="form-control"
                                placeholder="اسم المتجر">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">رقم السجل التجاري</label>
                        <div class="col-sm-9">
                            <input type="text" name="commercial_registration_no" id="edit_commercial_registration_no"
                                required class="form-control" placeholder="رقم السجل التجاري">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">تاريخ السجل التجاري</label>
                        <div class="col-sm-9">
                            <input type="date" name="date_commercial_registry" id="edit_date_commercial_registry"
                                required class="form-control" placeholder="تاريخ السجل التجاري">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">عنوان البائع</label>
                        <div class="col-sm-9">
                            <input type="text" name="address" id="edit_address" required class="form-control"
                                placeholder="عنوان البائع">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">بلد المبيع</label>
                        <div class="col-sm-9">
                            <select name="country_sale_id" class="form-control" required>
                                <option value="">اختر بلد المبيع</option>
                                <?php
                                foreach ($countries as $country) { ?>
                                    <option value="<?php echo $country['_id']; ?>">
                                        <?php echo $country['name']['AR']; ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">نسبة العمولة (%)</label>
                        <div class="col-sm-9">
                            <input type="number" name="commission_rate" id="edit_commission_rate" required
                                class="form-control" placeholder="نسبة العمولة" min="0" max="100" step="0.01">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">ظاهر في الموقع</label>
                        <div class="col-sm-9">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="edit_is_seen" name="is_seen" value="1">
                                <label class="custom-control-label" for="edit_is_seen">إظهار البائع في الموقع</label>
                            </div>
                            <small class="text-muted">عند التفعيل، سيظهر البائع ومنتجاته في الموقع للزوار</small>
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
                            <img id="previewImage" src="#" alt="Preview Image"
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

<div id="add_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">

    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إضافة بائع</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal ">
                <div class="modal-body">

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">البريد الالكتروني</label>
                        <div class="col-sm-9">
                            <input type="email" name="email" required class="form-control"
                                placeholder="البريد الالكتروني">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">كلمة المرور</label>
                        <div class="col-sm-9">
                            <input type="password" name="password" class="form-control" placeholder="كلمة السر"
                                required>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">اسم البائع</label>
                        <div class="col-sm-9">
                            <input type="text" name="name" required class="form-control" placeholder="اسم البائع">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">رقم الهاتف للبائع</label>
                        <div class="col-sm-9">
                            <input type="text" name="phone" required class="form-control" placeholder="رقم البائع">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">اسم المتجر</label>
                        <div class="col-sm-9">
                            <input type="text" name="name_store" required class="form-control" placeholder="اسم المتجر">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">رقم السجل التجاري</label>
                        <div class="col-sm-9">
                            <input type="text" name="commercial_registration_no" required class="form-control"
                                placeholder="رقم السجل التجاري">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">تاريخ السجل التجاري</label>
                        <div class="col-sm-9">
                            <input type="date" name="date_commercial_registry" required class="form-control"
                                placeholder="تاريخ السجل التجاري">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">عنوان البائع</label>
                        <div class="col-sm-9">
                            <input type="text" name="address" required class="form-control" placeholder="عنوان البائع">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الجنس</label>
                        <div class="col-sm-9">
                            <select name="gender" class="form-control">
                                <option value="1">ذكر</option>
                                <option value="2">أنثى</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">بلد المبيع</label>
                        <div class="col-sm-9">
                            <select name="country_sale_id" class="form-control" required>
                                <option value="">اختر بلد المبيع</option>
                                <?php
                                foreach ($countries as $country) { ?>
                                    <option value="<?php echo $country['_id']; ?>">
                                        <?php echo $country['name']['AR']; ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">نسبة العمولة (%)</label>
                        <div class="col-sm-9">
                            <input type="number" name="commission_rate" required class="form-control"
                                placeholder="نسبة العمولة" min="0" max="100" step="0.01">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">ظاهر في الموقع</label>
                        <div class="col-sm-9">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="add_is_seen" name="is_seen" value="1">
                                <label class="custom-control-label" for="add_is_seen">إظهار البائع في الموقع</label>
                            </div>
                            <small class="text-muted">عند التفعيل، سيظهر البائع ومنتجاته في الموقع للزوار</small>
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
                            <img id="previewImage1" src="#" alt="Preview Image"
                                style="display: none; max-width: 100%; height: auto;">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">صورة الغلاف</label>
                        <div class="col-sm-9">
                            <label class="custom-file">
                                <input type="file" name="cover_image" class="custom-file-input"
                                    onchange="handleFileChange(this, 'previewCoverImage1')">
                                <span class="custom-file-label">اختر صورة الغلاف</span>
                            </label>
                            <img id="previewCoverImage1" src="#" alt="Preview Cover Image"
                                style="display: none; max-width: 100%; height: auto;">
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                        <button type="submit" name="add" value="1" class="btn btn-primary">إضافة بائع</button>
                    </div>
            </form>
        </div>
    </div>
</div>


<script>
    $(document).ready(function () {
        $('#edit_popup').on('show.bs.modal', function (event) {
            var button = $(event.relatedTarget);
            var id = button.data('id');
            var modal = $(this);

            console.log("Modal triggered by button with ID: ", id);

            modal.find('#edit_id').val(id);

            $.ajax({
                url: 'modules/ajax/get_employee_data.php',
                method: 'GET',
                data: { id: id },
                success: function (response) {
                    var data = JSON.parse(response);
                    console.log("AJAX Response: ", data);
                    modal.find('#email').val(data.email);
                    modal.find('[name="password"]').val('');
                    modal.find('[name="gender"]').val(data.gender);
                    modal.find('#edit_name').val(data.name);
                    modal.find('#edit_phone').val(data.phone);
                    modal.find('#edit_name_store').val(data.name_store);
                    modal.find('#edit_address').val(data.address);
                    modal.find('#edit_commercial_registration_no').val(data.commercial_registration_no);
                    modal.find('#edit_date_commercial_registry').val(data.date_commercial_registry);
                    modal.find('#edit_commission_rate').val(data.commission_rate);

                    // Set is_seen checkbox
                    modal.find('#edit_is_seen').prop('checked', data.is_seen == 1);

                    if (data.country_sale_id && data.country_sale_id.$oid) {
                        modal.find('[name="country_sale_id"]').val(data.country_sale_id.$oid);
                    }

                    if (data.image) {
                        var previewImage = document.getElementById('previewImage');
                        previewImage.src = data.image;
                        previewImage.style.display = 'block';
                    } else {        
                        var previewImage = document.getElementById('previewImage');
                        previewImage.style.display = 'none';
                    }
                },
                error: function (xhr, status, error) {
                    console.error('Error fetching employee data:', error);
                }
            });
        });
    });

    $(document).on('change', '.seller-status', function () {
        var id = $(this).data('id');
        var status = $(this).is(':checked') ? 1 : 0;
        $.ajax({
            url: 'modules/employees/update_status.php',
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

    $(document).on('change', '.seller-visibility', function () {
        var id = $(this).data('id');
        var is_seen = $(this).is(':checked') ? 1 : 0;
        var checkbox = $(this);
        var statusSpan = $(this).siblings('span');
        
        $.ajax({
            url: 'modules/ajax/update_seller_visibility.php',
            type: 'POST',
            data: {
                id: id,
                is_seen: is_seen
            },
            success: function (response) {
                console.log(response);
                // Update the status text
                if (is_seen == 1) {
                    statusSpan.html('<span class="text-success">مرئي</span>');
                } else {
                    statusSpan.html('<span class="text-muted">مخفي</span>');
                }
            },
            error: function (xhr, status, error) {
                console.error(error);
                // Revert checkbox on error
                checkbox.prop('checked', !checkbox.is(':checked'));
            }
        });
    });
</script>