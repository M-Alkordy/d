<?php
require_once realpath(__DIR__ . '/../../../models/Admin.php');
require_once realpath(__DIR__ . '/../../../models/Country.php');

$time = time();
$countries = Country::getCountryArrayByCondition($mongoDBConnection, []);

if (isset($_POST['add'])) {
    try {
        $currentDateTime = date('Y-m-d H:i:s');

        $insert_arr = array(
            'name' => $_POST['name'],
            'email' => $_POST['email'],
            'gender' => $_POST['gender'],
            'phone' => $_POST['phone'],
            'is_basic' => 1,
            'status' => 1,
            'name_store' => 'Tikmool',
            'created_at' => $currentDateTime
        );

        if (isset($_POST['Country_sale_id']) && (!empty($_POST['Country_sale_id']))) {
            $insert_arr['Country_sale_id'] = new MongoDB\BSON\ObjectId($_POST['Country_sale_id']);
        }

        if (!empty($_FILES['image']['name'])) {
            $img = upload_images('image', '../images/employees/', $time . rand(0, 9) . '_main');
            $insert_arr['image'] = 'employees/' . $img;
        }

        if (isset($_POST['password']) && (!empty($_POST['password']))) {
            $password_jwt = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $insert_arr['password'] = $password_jwt;
        }

        if (isset($_POST['modules']) && is_array($_POST['modules'])) {
            $permissions = [];

            foreach ($_POST['modules'] as $moduleId) {
                $module = CmsModule::getCmsModulesByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($moduleId)]);
                if (!isset($module[0])) {
                    continue;
                }

                $moduleData = $module[0];
                $basePermissions = [
                    '_id' => $moduleData['_id'],
                    'name' => $moduleData['name'],
                    'links' => $moduleData['links'],
                    'icon' => $moduleData['icon'],
                    'status' => $moduleData['status'],
                    'show' => 1,
                    'update' => 1,
                    'edit' => 1,
                    'add' => 1,
                    'delete' => 1,
                ];

                if (!empty($moduleData['sub_module'])) {
                    $basePermissions['sub_module'] = $moduleData['sub_module'];
                }

                $permissions[] = $basePermissions;

                // Handle child modules, if they exist
                if (!empty($moduleData['children'])) {
                    foreach ($moduleData['children'] as $childModule) {
                        $childPermissions = [
                            '_id' => $childModule['_id'],
                            'name' => $childModule['name'],
                            'links' => $childModule['links'],
                            'icon' => $childModule['icon'],
                            'status' => $childModule['status'],
                            'show' => 1,
                            'update' => 1,
                            'edit' => 1,
                            'add' => 1,
                            'delete' => 1,
                        ];

                        if (isset($childModule['sub_link'])) {
                            $childPermissions['sub_link'] = $childModule['sub_link'];
                        }
                        $permissions[] = $childPermissions;
                    }
                }
            }

            $insert_arr['modules'] = $permissions;
        } else {
            $insert_arr['modules'] = [];
        }

        $inserted_id = Admin::insertAdmin($mongoDBConnection, $insert_arr);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}

if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    Admin::deleteAdmin($mongoDBConnection, $condition);
    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=2" />';
    die;
}

if (isset($_POST['edit'])) {
    try {
        $id = $_POST['edit'];
        $update_arr = array(
            'email' => $_POST['email'],
            'name' => $_POST['name'],
            'gender' => $_POST['gender'],
        );

        if (isset($_POST['password']) && (!empty($_POST['password']))) {
            $password_jwt = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $update_arr['password'] = $password_jwt;
        }

        if (isset($_POST['modules']) && is_array($_POST['modules'])) {
            $permissions = [];

            foreach ($_POST['modules'] as $moduleId) {
                $module = CmsModule::getCmsModulesByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($moduleId)]);
                if (!$module) {
                    error_log("Module not found: " . $moduleId);
                    continue;
                }

                $permissions[] = array(
                    '_id' => $module[0]['_id'],
                    'name' => $module[0]['name'],
                    'links' => $module[0]['links'],
                    'icon' => $module[0]['icon'],
                    'status' => $module[0]['status'],
                    'show' => 1,
                    'update' => 1,
                    'edit' => 1,
                    'add' => 1,
                    'delete' => 1
                );

                if (isset($module[0]['children'])) {
                    foreach ($module[0]['children'] as $childModule) {
                        $permissions[] = array(
                            '_id' => $childModule['_id'],
                            'name' => $childModule['name'],
                            'links' => $childModule['links'],
                            'icon' => $childModule['icon'],
                            'status' => $childModule['status'],
                            'show' => 1,
                            'update' => 1,
                            'edit' => 1,
                            'add' => 1,
                            'delete' => 1
                        );
                    }
                }
            }
            $update_arr['modules'] = $permissions;
        } else {
            $update_arr['modules'] = array();
        }

        // Debug: Log update array
        error_log(print_r($update_arr, true));

        $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
        Admin::updateData($mongoDBConnection, $condition, $update_arr);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        die;
    } catch (Exception $e) {
        error_log($e->getMessage()); // Log exception message
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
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
                'url': 'modules/ajax/employees.php',
                'data': {
                    'cmd': '<?php echo $_GET['cmd']; ?>'
                }
            },
            'columns': [
                { data: 'image' },
                { data: 'email' },
                { data: 'name' },
                { data: 'gender' },
                { data: 'country' },
                {
                    data: 'phone',
                    render: function (data, type, row) {
                        return '<span style="direction: ltr; display: inline-block;">' + data + '</span>';
                    }
                },
                { data: 'status' },
                { data: 'actions' },
                { data: 'created_at' } // Keep this in the columns array if you need it for ordering
            ],
            'columnDefs': [
                {
                    'targets': [7], // Actions column
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                },
                {
                    'targets': [0], // Image column
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                },
                {
                    'targets': [8], // created_at column
                    'visible': false, // Hide the created_at column
                    'searchable': false,
                    'orderable': true // Allow ordering by created_at even if it's hidden
                }
            ],
            order: [[8, 'desc']] // Order by the hidden created_at column
        });
    });
    $(document).on('change', '.employee-status', function () {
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
</script>

<script src="assets/js/plugins/tables/datatables/datatables.min.js"></script>
<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-users4 mr-2"></i> <span class="font-weight-semibold">الموظفون</span></h4>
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
                    <th>البريد الالكتروني</th>
                    <th>الاسم</th>
                    <th>الجنس</th>
                    <th>البلد</th>
                    <th>الرقم</th>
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
            <div class="modal-header">
                <h5 class="modal-title">إضافة موظف</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal">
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
                            <input type="password" name="password" class="form-control" placeholder="كلمة السر" required
                                minlength="8">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">اسم الموظف</label>
                        <div class="col-sm-9">
                            <input type="text" name="name" required class="form-control" placeholder="اسم الموظف">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">رقم الهاتف</label>
                        <div class="col-sm-9">
                            <input type="tel" name="phone" required class="form-control" placeholder="+1234567890"
                                pattern="\+[1-9][0-9]{1,3}[0-9]{4,14}"
                                title="يرجى إدخال رقم هاتف دولي صحيح. يجب أن يبدأ بـ +، يليه رمز البلد من 1 إلى 3 أرقام، ثم رقم الهاتف من 4 إلى 14 رقمًا.">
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
                            <select id="Country_sale_id" name="Country_sale_id"
                                class="form-control form-control-select2">
                                <option value="">اختر بلد المبيع</option>
                                <?php foreach ($countries as $country) { ?>
                                    <option value="<?php echo $country['_id']; ?>"
                                        data-currency-ar="<?php echo $country['currency']['AR']; ?>"
                                        data-currency-en="<?php echo $country['currency']['EN']; ?>">
                                        <?php echo $country['name']['AR']; ?>
                                    </option>
                                <?php } ?>
                            </select>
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
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الصلاحيات</label>
                        <div class="col-sm-9">
                            <div class="row">
                                <?php
                                $cmsModules = CmsModule::getCmsModulesByCondition($mongoDBConnection, ['status' => 1]);
                                foreach ($cmsModules as $cmsModule):
                                    $moduleId = $cmsModule['_id']->__toString();
                                    ?>
                                    <div class="col-sm-4">
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="<?php echo $moduleId; ?>"
                                                class="form-check-input" checked>
                                            <label class="form-check-label" for="<?php echo 'dc_ls_' . $moduleId; ?>">
                                                <?php echo $cmsModule['name']; ?>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">إغلاق</button>
                    <button type="submit" name="add" value="1" class="btn btn-primary">إضافة موظف</button>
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
                <h5 class="modal-title">تعديل موظف</h5>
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
                        <label class="col-form-label col-sm-3">اسم الموظف</label>
                        <div class="col-sm-9">
                            <input type="text" name="name" id="name" required class="form-control"
                                placeholder="اسم الموظف">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">رقم الهاتف</label>
                        <div class="col-sm-9">
                            <input type="tel" name="phone" required id="phone" class="form-control"
                                placeholder="+1234567890" pattern="\+[1-9][0-9]{1,3}[0-9]{4,14}"
                                title="يرجى إدخال رقم هاتف دولي صحيح. يجب أن يبدأ بـ +، يليه رمز البلد من 1 إلى 3 أرقام، ثم رقم الهاتف من 4 إلى 14 رقمًا.">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">كلمة المرور</label>
                        <div class="col-sm-9">
                            <input type="password" name="password" class="form-control"
                                placeholder="اتركها فارغة لعدم التغيير" minlength="8"
                                pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[@#$%^&+=]).{8,}"
                                title="كلمة المرور يجب أن تحتوي على الأقل على 8 أحرف، تشمل حرفًا كبيرًا، حرفًا صغيرًا، رقمًا واحدًا، ورمزًا خاصًا (@, #, $, %, ^, &, +, =).">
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
                        <label class="col-form-label col-sm-3">Permissions</label>
                        <div class="col-sm-9">
                            <div class="row">
                                <?php
                                $cmsModules = CmsModule::getCmsModulesByCondition($mongoDBConnection, ['status' => 1]);
                                foreach ($cmsModules as $cmsModule):
                                    $moduleId = $cmsModule['_id']->__toString();
                                    ?>
                                    <div class="col-sm-4">
                                        <div class="form-check">
                                            <input type="checkbox" name="modules[]" value="<?php echo $moduleId; ?>"
                                                class="form-check-input" id="<?php echo 'dc_ls_' . $moduleId; ?>">
                                            <label class="form-check-label" for="<?php echo 'dc_ls_' . $moduleId; ?>">
                                                <?php echo $cmsModule['name']; ?>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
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
            url: 'modules/ajax/get_employee_data.php',
            method: 'GET',
            data: { id: id },
            success: function (response) {
                var data = JSON.parse(response);
                console.log(response); // Ensure this logs the correct data
                modal.find('#email').val(data.email);
                modal.find('#name').val(data.name);
                modal.find('#phone').val(data.phone);

                // Clear previous checked state
                modal.find('input[name="modules[]"]').prop('checked', false);

                var modules = data.modules;
                modules.forEach(function (module) {
                    // Check the checkbox corresponding to the module ID
                    var moduleId = module._id.$oid; // Access the module ID within the nested structure
                    modal.find('input[name="modules[]"][value="' + moduleId + '"]').prop('checked', true);
                });
            },
            error: function (xhr, status, error) {
                console.error("Error: " + error);
            }
        });
    });

</script>