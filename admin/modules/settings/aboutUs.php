<?php
require_once realpath(__DIR__ . '/../../../models/Setting.php');

if (isset($_POST['add_about_us'])) {
    try {
        $currentDateTime = date('Y-m-d H:i:s');
        $time = time();
        $insert_arr = array(
            'type' => 'aboutUs',
            'title' => [
                'AR' => $_POST['titleAr'],
                'EN' => $_POST['titleEn'],
            ],
            'description' => [
                'AR' => $_POST['description_ar'],
                'EN' => $_POST['description_en'],
            ],
            'isWeb' => (int) 1,
            'isMobile' => (int) 1,
            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime
        );

        $inserted_id = Setting::insertSetting($mongoDBConnection, $insert_arr);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}

if (isset($_POST['edit_about_us'])) {
    try {
        $id = $_POST['edit_about_us'];
        $currentDateTime = date('Y-m-d H:i:s');
        $update_arr = array(
            'type' => 'aboutUs',
            'title' => [
                'AR' => $_POST['titleAr'],
                'EN' => $_POST['titleEn'],
            ],
            'description' => [
                'AR' => $_POST['description_ar'],
                'EN' => $_POST['description_en'],
            ],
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

if (isset($_GET['delAboutUs'])) {
    $id = $_GET['delAboutUs'];

    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    Setting::deletesetting($mongoDBConnection, $condition);
    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
    die;
}

$settings = Setting::getsettingArrayByCondition($mongoDBConnection, ['type' => 'aboutUs']);
function shorten_text($text, $max_length = 100)
{
    if (strlen($text) > $max_length) {
        return substr($text, 0, $max_length) . '...';
    }
    return $text;
}

?>

<div class="content pt-0" id="advImageContainer1">
    <div class="card">
        <div class="page-header">
            <div class="page-header-content header-elements-lg-inline">
                <div class="page-title d-flex">
                    <h4><i class="icon-users4"></i> <span class="font-weight-semibold">من نحن
                    </h4>
                    <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
                </div>

                <div class="header-elements d-none mb-3 mb-lg-0">
                    <?php if (count($settings) == 0) { ?>

                        <div class="d-flex justify-content-center">

                            <a href="#" data-toggle="modal" data-target="#add_popup"
                                class="btn btn-link btn-float text-body"><i class="icon-add"></i>
                                <span>إضافة</span></a>
                        </div>
                    <?php } ?>
                </div>

            </div>
        </div>
    </div>

    <div class="content pt-0">
        <div class="card">
            <table class="table datatable-basic table-bordered table-striped table-hover">
                <thead>
                    <tr>
                        <th>العنوان</th>
                        <th>الوصف</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($settings)) { ?>
                        <tr>
                            <td colspan="3" class="text-center">لا يوجد بيانات</td>
                        </tr>
                    <?php } else { ?>
                        <tr>
                            <td>
                                <div class="row">
                                    <div class="col-sm-12">
                                        <?php echo $settings[0]['title']['AR'] ?>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <div class="row">
                                    <div class="col-sm-12">
                                        <?php echo shorten_text($settings[0]['description']['AR'], 100); ?>
                                    </div>
                                </div>
                            </td>


                            <td class="text-center">
                                <div class="list-icons">
                                    <button type="button" class="dropdown-item" data-toggle="modal"
                                        data-target="#edit_modal<?php echo htmlspecialchars((string) $settings[0]['_id']); ?>"><i
                                            class="icon-pencil ml-2"></i></button>

                                    <button type="button" class="dropdown-item" data-toggle="modal"
                                        data-target="#modal_default<?php echo htmlspecialchars((string) $settings[0]['_id']); ?>"><i
                                            class="icon-trash ml-2"></i></button>

                                    <div id="edit_modal<?php echo htmlspecialchars((string) $settings[0]['_id']); ?>"
                                        class="modal fade" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">تعديل الصورة</h5>
                                                    <button type="button" class="close" data-dismiss="modal"
                                                        aria-label="إغلاق">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>

                                                <form
                                                    name="edit_adv_form<?php echo htmlspecialchars((string) $settings[0]['_id']); ?>"
                                                    method="POST" enctype="multipart/form-data" class="form-horizontal">
                                                    <div class="modal-body">
                                                        <div class="form-group row">
                                                            <label for="titleAr" class="col-form-label col-sm-3">العنوان
                                                                بالعربي</label>
                                                            <div class="col-sm-9">
                                                                <input type="text" name="titleAr" id="titleAr" required
                                                                    class="form-control"
                                                                    value="<?php echo htmlspecialchars($settings[0]['title']['AR'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                    placeholder="العنوان بالعربي">
                                                            </div>
                                                        </div>

                                                        <div class="form-group row">
                                                            <label for="titleEn" class="col-form-label col-sm-3">العنوان
                                                                بالإنجليزي</label>
                                                            <div class="col-sm-9">
                                                                <input type="text" name="titleEn" id="titleEn" required
                                                                    class="form-control"
                                                                    value="<?php echo htmlspecialchars($settings[0]['title']['EN'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                    placeholder="العنوان بالإنجليزي">
                                                            </div>
                                                        </div>

                                                        <div class="form-group row">
                                                            <label for="description_ar"
                                                                class="col-form-label col-lg-2">الوصف</label>
                                                            <div class="col-sm-10">
                                                                <textarea name="description_ar" id="description_ar" required
                                                                    class="form-control custom-textarea summernote"
                                                                    placeholder="الوصف"><?php echo htmlspecialchars($settings[0]['description']['AR'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                                                            </div>
                                                        </div>
                        
                                                        <div class="form-group row">
                                                            <label for="description_en"
                                                                class="col-form-label col-lg-2">الوصف بالإنجليزي</label>
                                                            <div class="col-sm-10">
                                                                <textarea name="description_en" id="description_en" required
                                                                    class="form-control custom-textarea summernote"
                                                                    placeholder="Description"><?php echo htmlspecialchars($settings[0]['description']['EN'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Modal Footer -->
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary"
                                                            data-dismiss="modal">إغلاق</button>
                                                        <button type="submit" name="edit_about_us"
                                                            value="<?php echo htmlspecialchars((string) $settings[0]['_id']); ?>"
                                                            class="btn btn-primary">تعديل</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Delete Modal -->
                                    <div id="modal_default<?php echo htmlspecialchars((string) $settings[0]['_id']); ?>"
                                        class="modal fade" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">تأكيد الحذف</h5>
                                                    <button type="button" class="close"
                                                        data-dismiss="modal">&times;</button>
                                                </div>
                                                <div class="modal-body">
                                                    <h6 class="font-weight-semibold">هل أنت متأكد من الحذف؟</h6>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-link"
                                                        data-dismiss="modal">إلغاء</button>
                                                    <a href="index.php?cmd=<?php echo htmlspecialchars($_GET['cmd']); ?>&delAboutUs=<?php echo urlencode((string) $settings[0]['_id']); ?>"
                                                        class="btn btn-primary">حذف</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>

            </table>
        </div>
        <div id="add_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <!-- Header -->
                    <div class="modal-header">
                        <h5 class="modal-title">إضافة من نحن</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="إغلاق">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <!-- Form -->
                    <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal">
                        <div class="modal-body">
                            <!-- Title in Arabic -->
                            <div class="form-group row">
                                <label for="titleAr" class="col-form-label col-sm-3">العنوان بالعربي</label>
                                <div class="col-sm-9">
                                    <input type="text" name="titleAr" id="titleAr" required class="form-control"
                                        placeholder="العنوان بالعربي">
                                </div>
                            </div>

                            <!-- Title in English -->
                            <div class="form-group row">
                                <label for="titleEn" class="col-form-label col-sm-3">العنوان بالإنجليزي</label>
                                <div class="col-sm-9">
                                    <input type="text" name="titleEn" id="titleEn" required class="form-control"
                                        placeholder="العنوان بالإنجليزي">
                                </div>
                            </div>

                            <!-- Description in Arabic -->
                            <div class="form-group row">
                                <label for="description_ar" class="col-form-label col-sm-3">الوصف</label>
                                <div class="col-sm-9">
                                    <textarea class="summernote" name="description_ar" id="description_ar" required
                                        class="form-control custom-textarea" placeholder="الوصف"></textarea>
                                </div>
                            </div>

                            <!-- Description in English -->
                            <div class="form-group row">
                                <label for="description_en" class="col-form-label col-sm-3">Description</label>
                                <div class="col-sm-9">
                                    <textarea class="summernote" name="description_en" id="description_en" required
                                        class="form-control custom-textarea" placeholder="Description"></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">إغلاق</button>
                            <button type="submit" name="add_about_us" value="1" class="btn btn-primary">إضافة</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>