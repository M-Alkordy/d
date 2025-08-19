<?php
require_once realpath(__DIR__ . '/../../../models/Setting.php');

if (isset($_POST['add_social_media'])) {
    try {
        $currentDateTime = date('Y-m-d H:i:s');
        $socialMediaList = array();

        foreach ($_POST['social_media']['title'] as $key => $title) {
            if (!empty($title) && !empty($_POST['social_media']['value'][$key])) {
                $socialMediaList[] = array(
                    'title' => $title,
                    'value' => $_POST['social_media']['value'][$key]
                );
            }
        }

        $existingSetting = Setting::getsettingByCondition($mongoDBConnection, ['type' => 'social_media']);

        if ($existingSetting) {
            $existingSocialMedia = $existingSetting['social_media'];
            foreach ($socialMediaList as $newEntry) {
                $exists = false;
                foreach ($existingSocialMedia as &$entry) {
                    if ($entry['title'] == $newEntry['title']) {
                        $entry['value'] = $newEntry['value'];
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $existingSocialMedia[] = $newEntry;
                }
            }

            $update_arr = [
                'social_media' => $existingSocialMedia,
                'updated_at' => $currentDateTime
            ];

            $condition = ['_id' => new MongoDB\BSON\ObjectId($existingSetting['_id'])];

            $result = Setting::updateData($mongoDBConnection, $condition, $update_arr);

            if ($result->getModifiedCount() > 0) {
                echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
            } else {
                echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
            }

        } else {
            $insert_arr = [
                'type' => 'social_media',
                'social_media' => $socialMediaList,
                'isWeb' => (int) 1,
                'isMobile' => (int) 1,
                'created_at' => $currentDateTime,
                'updated_at' => $currentDateTime
            ];

            $inserted_id = Setting::insertSetting($mongoDBConnection, $insert_arr);
            echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        }

        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}


if (isset($_POST['edit_social_media'])) {
    try {
        $id = $_POST['edit_social_media'];
        $currentDateTime = date('Y-m-d H:i:s');

        $social_media = array();
        foreach ($_POST['social_media']['title'] as $key => $title) {
            if (!empty($title) && !empty($_POST['social_media']['value'][$key])) {
                $social_media[] = array(
                    'title' => $title,
                    'value' => $_POST['social_media']['value'][$key]
                );
            }
        }

        $update_arr = array(
            'social_media' => $social_media,
            'updated_at' => $currentDateTime
        );

        $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
        Setting::updateData($mongoDBConnection, $condition, $update_arr);

        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}

if (isset($_GET['delete_social_media'])) {
    try {
        $id = $_GET['delete_social_media'];
        $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
        Setting::deletesetting($mongoDBConnection, $condition);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}

$settings = Setting::getsettingArrayByCondition($mongoDBConnection, ['type' => 'social_media']);
?>

<div class="content pt-0">

    <div class="card">
        <div class="page-header">
            <div class="page-header-content header-elements-lg-inline">
                <div class="page-title d-flex">
                    <h4><i class="icon-stack-text mr-2"></i> <span class="font-weight-semibold">مواقع التواصل
                            الاجتماعي</span></h4>
                    <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
                </div>
                <div class="header-elements d-none mb-3 mb-lg-0">
                    <div class="d-flex justify-content-center">
                        <a href="#" data-toggle="modal" data-target="#add_popup"
                            class="btn btn-link btn-float text-body"><i class="icon-add"></i> <span>إضافة</span></a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="content pt-0">
        <div class="card">
            <table class="table datatable-basic table-bordered table-striped table-hover">
                <thead>
                    <tr>
                        <th>اسم الموقع</th>
                        <th>الموقع</th>
                        <th class="text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($settings)) { ?>
                        <tr>
                            <td colspan="3" class="text-center">لا يوجد بيانات</td>
                        </tr>
                    <?php } else { ?>
                        <?php foreach ($settings as $setting): ?>
                            <?php foreach ($setting['social_media'] as $media): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($media['title']); ?></td>
                                    <td><?php echo htmlspecialchars($media['value']); ?></td>
                                    <td class="text-center">
                                        <div class="list-icons">
                                            <button type="button" class="dropdown-item" data-toggle="modal"
                                                data-target="#edit_modal<?php echo htmlspecialchars((string) $setting['_id']); ?>">
                                                <i class="icon-pencil ml-2"></i>
                                            </button>
                                            <button type="button" class="dropdown-item" data-toggle="modal"
                                                data-target="#delete_modal<?php echo htmlspecialchars((string) $setting['_id']); ?>">
                                                <i class="icon-trash ml-2"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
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
                    <h5 class="modal-title">إضافة مواقع التواصل الاجتماعي</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal">
                    <div class="modal-body">
                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">إضافة مواقع التواصل الاجتماعي</label>
                            <div class="col-sm-9">
                                <div id="social_media_fields">
                                    <div class="d-flex align-items-center mb-2">
                                        <input type="text" name="social_media[title][]" class="form-control mr-2"
                                            placeholder="اسم الموقع" required>
                                        <input type="text" name="social_media[value][]" class="form-control"
                                            placeholder="رابط الموقع" required>
                                        <button type="button" class="btn btn-danger remove_field ml-2"><i
                                                class="icon-trash"></i></button>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-success" id="add_field">إضافة موقع</button>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                        <button type="submit" name="add_social_media" value="1" class="btn btn-primary">إضافة</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Modals -->
    <?php if (!empty($settings)) { ?>
        <?php foreach ($settings as $setting): ?>
        <div id="edit_modal<?php echo htmlspecialchars((string) $setting['_id']); ?>" class="modal fade" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">تعديل مواقع التواصل الاجتماعي</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal">
                        <div class="modal-body">
                            <div class="form-group row">
                                <label class="col-form-label col-sm-3">تعديل مواقع التواصل الاجتماعي</label>
                                <div class="col-sm-9">
                                    <div id="edit_social_media_fields<?php echo htmlspecialchars((string) $setting['_id']); ?>">
                                        <?php foreach ($setting['social_media'] as $index => $media): ?>
                                            <div class="d-flex align-items-center mb-2">
                                                <input type="text" name="social_media[title][]" class="form-control mr-2"
                                                    placeholder="اسم الموقع" value="<?php echo htmlspecialchars($media['title']); ?>" required>
                                                <input type="text" name="social_media[value][]" class="form-control"
                                                    placeholder="رابط الموقع" value="<?php echo htmlspecialchars($media['value']); ?>" required>
                                                <button type="button" class="btn btn-danger remove_field ml-2"><i class="icon-trash"></i></button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <button type="button" class="btn btn-success" id="add_edit_field<?php echo htmlspecialchars((string) $setting['_id']); ?>">إضافة موقع</button>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                            <button type="submit" name="edit_social_media" value="<?php echo htmlspecialchars((string) $setting['_id']); ?>" class="btn btn-primary">تحديث</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Delete Modal -->
        <div id="delete_modal<?php echo htmlspecialchars((string) $setting['_id']); ?>" class="modal fade" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">تأكيد الحذف</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p>هل أنت متأكد من حذف جميع مواقع التواصل الاجتماعي؟</p>
                        <div class="alert alert-warning">
                            <strong>تحذير:</strong> هذا الإجراء لا يمكن التراجع عنه!
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-link" data-dismiss="modal">إلغاء</button>
                        <a href="index.php?cmd=<?php echo $_GET['cmd']; ?>&delete_social_media=<?php echo htmlspecialchars((string) $setting['_id']); ?>" 
                           class="btn btn-danger">حذف</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php } ?>
</div>

<script>
    document.getElementById('add_field').addEventListener('click', function () {
        const socialMediaFields = document.getElementById('social_media_fields');
        const newField = document.createElement('div');
        newField.className = 'd-flex align-items-center mb-2';
        newField.innerHTML = `
        <input type="text" name="social_media[title][]" class="form-control mr-2" placeholder="اسم الموقع" required>
        <input type="text" name="social_media[value][]" class="form-control" placeholder="رابط الموقع" required>
        <button type="button" class="btn btn-danger remove_field ml-2"><i class="icon-trash"></i></button>
    `;
        socialMediaFields.appendChild(newField);
    });

    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove_field') || e.target.closest('.remove_field')) {
            const fieldToRemove = e.target.closest('.d-flex');
            if (fieldToRemove) {
                // Check if this is the last field in the container
                const container = fieldToRemove.parentElement;
                const remainingFields = container.querySelectorAll('.d-flex');
                
                if (remainingFields.length > 1) {
                    fieldToRemove.remove();
                } else {
                    alert('يجب أن يكون هناك على الأقل حقل واحد');
                }
            }
        }
    });

    // JavaScript for dynamically adding fields in edit modal
    document.addEventListener('click', function(e) {
        if (e.target.id && e.target.id.startsWith('add_edit_field')) {
            const id = e.target.id.replace('add_edit_field', '');
            const editFields = document.getElementById(`edit_social_media_fields${id}`);
            const newField = document.createElement('div');
            newField.className = 'd-flex align-items-center mb-2';
            newField.innerHTML = `
                <input type="text" name="social_media[title][]" class="form-control mr-2" placeholder="اسم الموقع" required>
                <input type="text" name="social_media[value][]" class="form-control" placeholder="رابط الموقع" required>
                <button type="button" class="btn btn-danger remove_field ml-2"><i class="icon-trash"></i></button>
            `;
            editFields.appendChild(newField);
        }
    });


</script>