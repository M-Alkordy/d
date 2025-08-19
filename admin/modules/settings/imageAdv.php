<?php
require_once realpath(__DIR__ . '/../../../models/Setting.php');

if (isset($_POST['add_adv_image'])) {
    try {
        $currentDateTime = date('Y-m-d H:i:s');
        $time = time();
        $insert_arr = array(
            'type' => 'advImage',
            'status' => (int) 1,
            'isWeb' => (int) 1,
            'isMobile' => (int) 0,
            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime
        );

        if (!empty($_FILES['image']['name'])) {
            $img = upload_images('image', '../images/settings/', $time . rand(0, 9) . '_main');
            $insert_arr['image'] = 'settings/' . $img;
        } else {
            $insert_arr['image'] = null;
        }
        $inserted_id = Setting::insertSetting($mongoDBConnection, $insert_arr);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}
if (isset($_GET['suspendAdvImage'])) {
    $id = $_GET['suspendAdvImage'];
    $update_arr = array(
        'status' => (int) 0
    );

    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    Setting::updateData($mongoDBConnection, $condition, $update_arr);
    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
    die;
}

if (isset($_GET['activeAdvImage'])) {
    $id = $_GET['activeAdvImage'];
    $update_arr = array(
        'status' => (int) 1
    );

    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    Setting::updateData($mongoDBConnection, $condition, $update_arr);
    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
    die;
}

if (isset($_POST['edit_adv_image'])) {
    try {
        $id = $_POST['edit_adv_image'];
        $currentDateTime = date('Y-m-d H:i:s');
        $update_arr = array(
            'updated_at' => $currentDateTime
        );

        if (!empty($_FILES['edit_image']['name'])) {    
            $img = upload_images('edit_image', '../images/settings/', $id . '_main');
            $update_arr['image'] = 'settings/' . $img;
        } else {
            $existingSetting = Setting::getsettingByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($id)]);
            $update_arr['image'] = $existingSetting['image'];
        }

        $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
        Setting::updateData($mongoDBConnection, $condition, $update_arr);

        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}

if (isset($_GET['delAdvImage'])) {
    $id = $_GET['delAdvImage'];

    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    Setting::deletesetting($mongoDBConnection, $condition);
    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
    die;
}

$settings = Setting::getsettingArrayByCondition($mongoDBConnection, ['type' => 'advImage']);

?>

<div class="container mt-5" id="advImageContainer1">
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0"><i class="bi bi-image"></i> <span class="font-weight-semibold">صورة الاعلان العامة للويب</span></h4>
            <?php if (count($settings) == 0) { ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#add_popup">
                    <i class="bi bi-plus-lg"></i> إضافة
                </button>
            <?php } ?>
        </div>
    </div>

    <div class="card mt-3 shadow-sm">
        <div class="card-body">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>الصورة</th>
                        <th>الحالة</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($settings)) { ?>
                        <tr>
                            <td colspan="3" class="text-center">لا يوجد بيانات</td>
                        </tr>
                    <?php } else { ?>
                        <?php foreach ($settings as $setting): ?>
                            <tr>
                                <td>
                                    <img src="../images/<?php echo htmlspecialchars($setting['image']); ?>" alt="Country Image" class="img-thumbnail" style="max-width: 100px;">
                                </td>
                                <td>
                                    <?php if ($setting['status'] == 1) { ?>
                                        <a href="index.php?cmd=<?php echo htmlspecialchars($_GET['cmd']); ?>&suspendAdvImage=<?php echo urlencode((string) $setting['_id']); ?>" class="btn btn-warning">
                                            <i class="bi bi-eye-slash"></i> غير نشط
                                        </a>
                                    <?php } else { ?>
                                        <a href="index.php?cmd=<?php echo htmlspecialchars($_GET['cmd']); ?>&activeAdvImage=<?php echo urlencode((string) $setting['_id']); ?>" class="btn btn-success">
                                            <i class="bi bi-eye"></i> نشط
                                        </a>
                                    <?php } ?>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#edit_modal<?php echo htmlspecialchars((string) $setting['_id']); ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modal_default<?php echo htmlspecialchars((string) $setting['_id']); ?>">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="add_popup" class="modal fade" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إضافة الصورة العامة</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="image" class="form-label">الصورة</label>
                            <input type="file" name="image" class="form-control" id="image" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                        <button type="submit" name="add_adv_image" value="1" class="btn btn-primary">إضافة</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php foreach ($settings as $setting): ?>
    <div id="edit_modal<?php echo htmlspecialchars((string) $setting['_id']); ?>" class="modal fade" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تعديل الصورة</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <form name="edit_adv_form<?php echo htmlspecialchars((string) $setting['_id']); ?>" method="POST" enctype="multipart/form-data" class="form-horizontal">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_image" class="form-label">الصورة</label>
                            <input type="file" name="edit_image" class="form-control" id="edit_image">
                            <img src="../images/<?php echo htmlspecialchars($setting['image']); ?>" alt="Current Image" class="img-thumbnail mt-2" style="max-width: 100px;">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                        <button type="submit" name="edit_adv_image" value="<?php echo htmlspecialchars((string) $setting['_id']); ?>" class="btn btn-primary">تعديل</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <?php foreach ($settings as $setting): ?>
    <div id="modal_default<?php echo htmlspecialchars((string) $setting['_id']); ?>" class="modal fade" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تأكيد الحذف</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body">
                    <h6 class="font-weight-semibold">هل أنت متأكد من الحذف؟</h6>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-close" data-bs-dismiss="modal">إلغاء</button>
                    <a href="index.php?cmd=<?php echo htmlspecialchars($_GET['cmd']); ?>&delAdvImage=<?php echo urlencode((string) $setting['_id']); ?>" class="btn btn-danger">حذف</a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>