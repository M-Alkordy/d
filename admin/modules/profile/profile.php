<?php
require_once realpath(__DIR__ . '/../../../models/User.php');

$mongoDBConnection = new MongoDBConnection();
$token = $_SESSION['token'] ?? null;
$time = time();

if ($token) {
    $userToken = $mongoDBConnection->getAdminDataFromToken($token);

    $userId = new MongoDB\BSON\ObjectId($userToken->id);

    $user = Admin::getAdminArrayByCondition($mongoDBConnection, ['_id' => $userId]);
} else {
    echo "Token not found in session.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'];
    $data = [
        'name' => $_POST['name'],
        'name_store' => $_POST['name_store'],
    ];
    if ($_FILES['image']['size']) {
        $img = upload_images('image', '../images/sellers/', $time . rand(0, 9) . '_main');
        $data['image'] = 'sellers/' . $img;

    }
    if (!empty($_POST['password'])) {
        $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
    }

    if (isset($_POST['commercial_registration_no'])) {
        $data['commercial_registration_no'] = $_POST['commercial_registration_no'];
        $data['date_commercial_registry'] = $_POST['date_commercial_registry'];
    }

    $condition = ['_id' => new MongoDB\BSON\ObjectId($user_id)];

    $updateResult = Admin::updateData($mongoDBConnection, $condition, $data);

    if ($updateResult->getModifiedCount() > 0) {
        print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        die;
    }
}

?>
<div class="page-content">
    <div class="content-wrapper">

        <div class="content-inner">

            <div class="page-header">
                <div class="page-header-content header-elements-lg-inline">
                    <div class="page-title d-flex">
                        <h4> <span class="font-weight-semibold">بروفايلي</span></h4>
                    </div>
                </div>
            </div>

            <div class="content pt-0">
                <div class="d-lg-flex align-items-lg-start">
                    <div class="tab-content flex-1">
                        <div class="tab-pane fade active show" id="profile">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="card-title">معلومات بروفايلي</h6>
                                </div>

                                <div class="card-body">
                                    <form name="CMS_FORM" method="POST" enctype="multipart/form-data"
                                        class="form-horizontal" runat="server"> 
                                        <input type="hidden" name="user_id" value="<?php echo $user[0]['_id']; ?>">

                                        <div class="form-group">
                                            <label>الاسم</label>
                                            <input type="text" name="name"
                                                value="<?php echo htmlspecialchars($user[0]['name']); ?>"
                                                class="form-control">
                                        </div>

                                        <div class="form-group">
                                            <label>اسم المتجر</label>
                                            <input type="text" name="name_store"
                                                value="<?php echo htmlspecialchars($user[0]['name_store']); ?>"
                                                class="form-control">
                                        </div>

                                        <div class="form-group">
                                            <label>كلمة المرور</label>
                                            <input type="password" name="password"
                                                placeholder="اكتب هنا في حال اردت تغيير كلمة المرور"
                                                class="form-control">
                                        </div>

                                        <div class="form-group">
                                            <label>Email</label>
                                            <input type="text" readonly="readonly"
                                                value="<?php echo htmlspecialchars($user[0]['email']); ?>"
                                                class="form-control">
                                        </div>

                                        <?php if (isset($user[0]['commercial_registration_no'])): ?>
                                            <div class="form-group">
                                                <label>رقم السجل التجاري</label>
                                                <input type="text" name="commercial_registration_no"
                                                    value="<?php echo htmlspecialchars($user[0]['commercial_registration_no']); ?>"
                                                    class="form-control">
                                            </div>
                                            <div class="form-group">
                                                <label>تاريخ السجل التجاري</label>
                                                <input type="date" name="date_commercial_registry"
                                                    value="<?php echo htmlspecialchars($user[0]['date_commercial_registry']); ?>"
                                                    class="form-control">
                                            </div>
                                        <?php endif; ?>

                                        <div class="form-group">
                                            <label>صورة البروفايل</label>
                                            <div class="custom-file">
                                                <input type="file" name="image" class="custom-file-input"
                                                    id="customFile" onchange="handleFileChange(this)">
                                                <label class="custom-file-label" for="customFile">اختر صورة</label>
                                                <?php if (isset($user[0]['image'])): ?>
                                                    <img id="previewImage"
                                                        src="../images/<?php echo htmlspecialchars($user[0]['image']); ?>"
                                                        width="100" />
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="text-right">
                                            <button type="submit" class="btn btn-primary">حفظ التغيرات</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

</div>