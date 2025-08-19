<?php
require_once realpath(__DIR__ . '/../../../models/Country.php');

// Handle Update
if (isset($_POST['edit'])) {
    $id = $_POST['edit'];
    $time = time();
    $currentDateTime = date('Y-m-d H:i:s');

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
        'is_seen' => isset($_POST['is_seen']) ? 1 : 0,
        'updated_at' => $currentDateTime
    );

    // Handle password update if provided
    if (isset($_POST['password']) && !empty($_POST['password'])) {
        $password_jwt = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $update_arr['password'] = $password_jwt;
    }

    // Handle profile image update
    if (!empty($_FILES['image']['name'])) {
        $img = upload_images('image', '../images/sellers/', $time . rand(0, 9) . '_main');
        $update_arr['image'] = 'sellers/' . $img;
    }

    // Handle cover image update
    if (!empty($_FILES['cover_image']['name'])) {
        $cover_img = upload_images('cover_image', '../images/sellers/', $time . rand(0, 9) . '_cover');
        $update_arr['cover_image'] = 'sellers/' . $cover_img;
    }

    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $update_obj = (object) $update_arr;
    $update = Admin::updateData($mongoDBConnection, $condition, $update_obj);
    
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=seller_profile&id=' . $id . '&success=1" />';
    die;
}

// Get Seller Data
if (!isset($_GET['id'])) {
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=seller" />';
    die;
}

$id = $_GET['id'];
$condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
$seller = Admin::getAdminByCondition($mongoDBConnection, $condition);

if (!$seller) {
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=seller" />';
    die;
}

// Get country information
$country = Country::getCountryArrayByCondition($mongoDBConnection, ['_id' => $seller->country_sale_id])[0];

// Display success message if update was successful
if (isset($_GET['success'])) {
    echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="icon-checkmark3 mr-2"></i>
            تم تحديث بيانات البائع بنجاح
          </div>';
}
?>

<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-store2"></i> <span class="font-weight-semibold">معلومات البائع</span></h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
        </div>

        <div class="header-elements d-none mb-3 mb-lg-0">
            <div class="d-flex justify-content-center">
                <a href="index.php?cmd=seller" class="btn btn-light">
                    <i class="icon-arrow-right8 mr-2"></i>
                    العودة للبائعين
                </a>
            </div>
        </div>
    </div>
</div>

<div class="content">
    <!-- Cover Image with Overlay -->
    <div class="card">
        <div class="card-img-actions mx-1 mt-1 position-relative">
            <img class="card-img img-fluid" src="<?php echo $seller->cover_image ? '../images/' . $seller->cover_image : '../images/cover-default.jpg'; ?>" 
                style="height: 300px; object-fit: cover;" alt="صورة الغلاف">
            <div class="card-img-actions-overlay card-img-actions-overlay-top">
                <div class="d-flex justify-content-between align-items-center p-3">
                    <div>
                        <h5 class="font-weight-semibold text-white mb-0"><?php echo $seller->name_store; ?></h5>
                        <p class="text-white-50 mb-0"><?php echo $seller->name; ?></p>
                    </div>
                    <div>
                        <?php if ($seller->status == 1): ?>
                            <span class="badge badge-success">نشط</span>
                        <?php elseif ($seller->status == 2): ?>
                            <span class="badge badge-warning">قيد الانتظار</span>
                        <?php else: ?>
                            <span class="badge badge-danger">غير نشط</span>
                        <?php endif; ?>
                        
                        <?php 
                        $is_seen = isset($seller->is_seen) ? $seller->is_seen : 0;
                        if ($is_seen == 1): ?>
                            <span class="badge badge-info ml-2">ظاهر</span>
                        <?php else: ?>
                            <span class="badge badge-secondary ml-2">مخفي</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Seller Information -->
    <div class="card">
        <div class="card-header bg-light">
            <h5 class="card-title mb-0">
                <i class="icon-user mr-2"></i>
                معلومات البائع
            </h5>
        </div>

        <div class="card-body">
            <div class="row">
                <!-- Profile Image -->
                <div class="col-md-3 text-center">
                    <div class="position-relative d-inline-block">
                        <img src="<?php echo $seller->image ? '../images/' . $seller->image : '../images/user-default.jpg'; ?>" 
                            class="rounded-circle" style="width: 150px; height: 150px; object-fit: cover;" alt="صورة البائع">
                        <div class="badge badge-primary badge-pill position-absolute" style="bottom: 10px; right: 10px;">
                            <?php echo $seller->commission_rate ? $seller->commission_rate . '%' : 'غير محدد'; ?>
                        </div>
                    </div>
                </div>

                <!-- Basic Information -->
                <div class="col-md-9">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-semibold text-primary">الاسم:</label>
                                <p class="mb-3"><?php echo $seller->name; ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-semibold text-primary">البريد الإلكتروني:</label>
                                <p class="mb-3"><?php echo $seller->email; ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-semibold text-primary">رقم الهاتف:</label>
                                <p class="mb-3"><?php echo $seller->phone; ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-semibold text-primary">الجنس:</label>
                                <p class="mb-3"><?php echo $seller->gender == 1 ? 'ذكر' : 'أنثى'; ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-semibold text-primary">اسم المتجر:</label>
                                <p class="mb-3"><?php echo $seller->name_store; ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-semibold text-primary">رقم السجل التجاري:</label>
                                <p class="mb-3"><?php echo $seller->commercial_registration_no; ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-semibold text-primary">تاريخ السجل التجاري:</label>
                                <p class="mb-3"><?php echo $seller->date_commercial_registry; ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-semibold text-primary">بلد المبيع:</label>
                                <p class="mb-3"><?php echo $country ? $country->name->AR : 'غير محدد'; ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-semibold text-primary">العنوان:</label>
                                <p class="mb-3"><?php echo $seller->address; ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-semibold text-primary">تاريخ التسجيل:</label>
                                <p class="mb-3"><?php echo $seller->created_at; ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-semibold text-primary">الظهور في الموقع:</label>
                                <p class="mb-3">
                                    <?php 
                                    $is_seen = isset($seller->is_seen) ? $seller->is_seen : 0;
                                    echo $is_seen == 1 ? 'ظاهر' : 'مخفي';
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer bg-light">
            <div class="text-right">
                <a href="index.php?cmd=seller" class="btn btn-light">
                    <i class="icon-arrow-right8 mr-2"></i>
                    العودة للبائعين
                </a>
                <a href="#" class="btn btn-primary" data-toggle="modal" data-target="#edit_popup" data-id="<?php echo $seller->_id; ?>">
                    <i class="icon-pencil7 mr-2"></i>
                    تعديل
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div id="edit_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title">
                    <i class="icon-pencil7 mr-2"></i>
                    تعديل معلومات البائع
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="edit_form" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <input type="hidden" name="edit" id="edit_id">
                <div class="modal-body">
                    <!-- Tabs -->
                    <ul class="nav nav-tabs nav-tabs-highlight">
                        <li class="nav-item">
                            <a href="#basic-info" class="nav-link active" data-toggle="tab">
                                <i class="icon-user mr-2"></i>
                                المعلومات الأساسية
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#store-info" class="nav-link" data-toggle="tab">
                                <i class="icon-store2 mr-2"></i>
                                معلومات المتجر
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#images" class="nav-link" data-toggle="tab">
                                <i class="icon-images2 mr-2"></i>
                                الصور
                            </a>
                        </li>
                    </ul>

                    <!-- Tab content -->
                    <div class="tab-content">
                        <!-- Basic Information Tab -->
                        <div class="tab-pane fade show active" id="basic-info">
                            <div class="form-group row mt-3">
                                <label class="col-form-label col-sm-3">اسم البائع</label>
                                <div class="col-sm-9">
                                    <input type="text" name="name" id="edit_name" required class="form-control" placeholder="اسم البائع">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-form-label col-sm-3">البريد الإلكتروني</label>
                                <div class="col-sm-9">
                                    <input type="email" name="email" id="email" required class="form-control" placeholder="البريد الإلكتروني">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-form-label col-sm-3">كلمة المرور</label>
                                <div class="col-sm-9">
                                    <input type="password" name="password" class="form-control" placeholder="اتركها فارغة لعدم التغيير">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-form-label col-sm-3">رقم الهاتف</label>
                                <div class="col-sm-9">
                                    <input type="text" name="phone" id="edit_phone" required class="form-control" placeholder="رقم الهاتف">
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
                                <label class="col-form-label col-sm-3">العنوان</label>
                                <div class="col-sm-9">
                                    <input type="text" name="address" id="edit_address" required class="form-control" placeholder="عنوان البائع">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-form-label col-sm-3">الظهور في الموقع</label>
                                <div class="col-sm-9">
                                    <div class="form-check form-check-switchery form-check-switchery-double">
                                        <label class="form-check-label">
                                            <input type="checkbox" name="is_seen" id="edit_is_seen" class="form-check-input-switchery" data-fouc>
                                            ظاهر للعملاء في الموقع
                                        </label>
                                    </div>
                                    <small class="form-text text-muted">عند عدم التحديد سيكون البائع مخفي من الموقع</small>
                                </div>
                            </div>
                        </div>

                        <!-- Store Information Tab -->
                        <div class="tab-pane fade" id="store-info">
                            <div class="form-group row mt-3">
                                <label class="col-form-label col-sm-3">اسم المتجر</label>
                                <div class="col-sm-9">
                                    <input type="text" name="name_store" id="edit_name_store" required class="form-control" placeholder="اسم المتجر">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-form-label col-sm-3">رقم السجل التجاري</label>
                                <div class="col-sm-9">
                                    <input type="text" name="commercial_registration_no" id="edit_commercial_registration_no" required class="form-control" placeholder="رقم السجل التجاري">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-form-label col-sm-3">تاريخ السجل التجاري</label>
                                <div class="col-sm-9">
                                    <input type="date" name="date_commercial_registry" id="edit_date_commercial_registry" required class="form-control">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-form-label col-sm-3">بلد المبيع</label>
                                <div class="col-sm-9">
                                    <select name="country_sale_id" class="form-control" required>
                                        <option value="">اختر بلد المبيع</option>
                                        <?php
                                        $countries = Country::getCountryArrayByCondition($mongoDBConnection, []);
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
                                    <input type="number" name="commission_rate" id="edit_commission_rate" required class="form-control" 
                                        placeholder="نسبة العمولة" min="0" max="100" step="0.01">
                                </div>
                            </div>
                        </div>

                        <!-- Images Tab -->
                        <div class="tab-pane fade" id="images">
                            <div class="form-group row mt-3">
                                <label class="col-form-label col-sm-3">الصورة الشخصية</label>
                                <div class="col-sm-9">
                                    <div class="d-flex align-items-center">
                                        <div class="mr-3">
                                            <img id="previewImage" src="#" alt="Preview Image" 
                                                style="width: 100px; height: 100px; object-fit: cover; border-radius: 50%; display: none;">
                                        </div>
                                        <div class="flex-grow-1">
                                            <label class="custom-file">
                                                <input type="file" name="image" id="edit_image" class="custom-file-input" onchange="handleFileChange(this)">
                                                <span class="custom-file-label">اختر صورة</span>
                                            </label>
                                            <small class="form-text text-muted">يفضل أن تكون الصورة مربعة الشكل</small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-form-label col-sm-3">صورة الغلاف</label>
                                <div class="col-sm-9">
                                    <div class="d-flex align-items-center">
                                        <div class="mr-3">
                                            <img id="previewCoverImage" src="#" alt="Preview Cover Image" 
                                                style="width: 150px; height: 100px; object-fit: cover; display: none;">
                                        </div>
                                        <div class="flex-grow-1">
                                            <label class="custom-file">
                                                <input type="file" name="cover_image" class="custom-file-input" onchange="handleFileChange(this)">
                                                <span class="custom-file-label">اختر صورة الغلاف</span>
                                            </label>
                                            <small class="form-text text-muted">يفضل أن تكون الصورة أفقية الشكل</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="icon-checkmark3 mr-2"></i>
                        حفظ التغييرات
                    </button>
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

        modal.find('#edit_id').val(id);

        $.ajax({
            url: 'modules/ajax/get_employee_data.php',
            method: 'GET',
            data: { id: id },
            success: function (response) {
                var data = JSON.parse(response);
                
                // Basic Info
                modal.find('#email').val(data.email);
                modal.find('[name="password"]').val('');
                modal.find('[name="gender"]').val(data.gender);
                modal.find('#edit_name').val(data.name);
                modal.find('#edit_phone').val(data.phone);
                modal.find('#edit_address').val(data.address);

                // Store Info
                modal.find('#edit_name_store').val(data.name_store);
                modal.find('#edit_commercial_registration_no').val(data.commercial_registration_no);
                modal.find('#edit_date_commercial_registry').val(data.date_commercial_registry);
                modal.find('#edit_commission_rate').val(data.commission_rate);

                if (data.country_sale_id && data.country_sale_id.$oid) {
                    modal.find('[name="country_sale_id"]').val(data.country_sale_id.$oid);
                }

                // Visibility
                var is_seen = data.is_seen !== undefined ? data.is_seen : 0;
                modal.find('#edit_is_seen').prop('checked', is_seen == 1);

                // Images
                if (data.image) {
                    var previewImage = document.getElementById('previewImage');
                    previewImage.src = data.image;
                    previewImage.style.display = 'block';
                }

                if (data.cover_image) {
                    var previewCoverImage = document.getElementById('previewCoverImage');
                    previewCoverImage.src = data.cover_image;
                    previewCoverImage.style.display = 'block';
                }
            },
            error: function (xhr, status, error) {
                console.error('Error fetching employee data:', error);
            }
        });
    });
});

</script> 