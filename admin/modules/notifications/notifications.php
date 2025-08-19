<?php

require_once realpath(__DIR__ . '/../../../models/Notification.php');
require_once realpath(__DIR__ . '/../../enum/NotificationEnum.php');
require_once realpath(__DIR__ . '/../../../models/Localization.php');
$time = time();
$currentDateTime = date('Y-m-d H:i:s');

if (isset($_POST['add'])) {
    $localization = new Localization($_POST['titleAr'], $_POST['titleEn']);
    $localizationMessage = new Localization($_POST['messageAr'], $_POST['messageEn']);

    try {
        $insert_arr = array(
            'title' => $localization->toArray(),
            'message' => $localizationMessage->toArray(),
            'type' => 'system',
            'to' => $_POST['to'],
            'read_by' => [],
            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime
        );
        $inserted_id = Notification::insertNotification($mongoDBConnection, $insert_arr);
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
    Notification::deleteNotification($mongoDBConnection, $condition, $id);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=2" />';
    die;
}
?>

<!-- Include EmojiOneArea CSS and JS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/emojionearea/3.4.1/emojionearea.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/emojionearea/3.4.1/emojionearea.min.js"></script>

<script>
    $(document).ready(function () {
        $("input[name='titleAr'], input[name='titleEn'], input[name='messageAr'], input[name='messageEn']").emojioneArea({
            pickerPosition: "bottom"
        });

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
                'url': 'modules/ajax/notifications.php',
                'data': {
                    'cmd': '<?php echo $_GET['cmd']; ?>'
                }
            },
            'columns': [
                { data: 'title.AR' },
                { data: 'title.EN' },
                { data: 'message.AR' },
                { data: 'message.EN' },
                { data: 'to' },
                { data: 'created_at' },
                { data: 'actions' }
            ],
            'columnDefs': [
                {
                    'targets': [6], // index of the actions column
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                },
                {
                    'targets': [0], // index of the actions column
                    'searchable': false,
                    'orderable': true,
                    'className': 'dt-body-center'
                }
            ]
        });
    });
</script>

<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-bell3 mr-2"></i> <span class="font-weight-semibold">الاشعارات</span></h4>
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
                    <th>الرسالة بالعربي</th>
                    <th>الرسالة بالانجليزي</th>
                    <th>النوع</th>
                    <th>التاريخ والوقت</th>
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
                <h5 class="modal-title">إضافة اشعار</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal ">
                <div class="modal-body">

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">جهة الإرسال</label>
                        <div class="col-sm-9">
                            <select name="to" class="form-control" required>
                                <option value="">اختر الجهة</option>
                                <option value="users">المستخدمين</option>
                                <option value="seller">التجار</option>
                                <option value="admin">الموظفين</option>
                            </select>
                        </div>
                    </div>

                    <!-- <div class="form-group row">
                        <label class="col-form-label col-sm-3">نوع الإشعار</label>
                        <div class="col-sm-9">
                            <select name="notificationType" class="form-control" required>
                                <option value="">اختر نوع الإشعار</option>
                                <?php foreach (NotificationEnum::cases() as $notificationType): ?>
                                    <option value="<?= $notificationType->value ?>"><?= $notificationType->name ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div> -->
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">العنوان بالعربي</label>
                        <div class="col-sm-9">
                            <input type="text" name="titleAr" value="" required="" class="form-control"
                                placeholder="العنوان بالعربي">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">العنوان بالانجليزي</label>
                        <div class="col-sm-9">
                            <input type="text" name="titleEn" value="" required="" class="form-control"
                                placeholder="العنوان بالانجليزي">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الرسالة بالعربي</label>
                        <div class="col-sm-9">
                            <input type="text" name="messageAr" value="" required="" class="form-control"
                                placeholder="الرسالة بالعربي">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الرسالة بالانجليزي</label>
                        <div class="col-sm-9">
                            <input type="text" name="messageEn" value="" required="" class="form-control"
                                placeholder="الرسالة بالانجليزي">
                        </div>
                    </div>


                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                    <button type="submit" name="add" value="1" class="btn btn-primary">إضافة اشعار</button>
                </div>
            </form>
        </div>
    </div>
</div>