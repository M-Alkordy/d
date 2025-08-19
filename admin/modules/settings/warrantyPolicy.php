<?php
require_once realpath(__DIR__ . '/../../../models/Setting.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentDateTime = date('Y-m-d H:i:s');
    $descriptionAr = $_POST['description_ar'];
    $descriptionEn = $_POST['description_en'];

    $data = [
        'type' => 'warrantyPolicy',
        'description' => [
            'AR' => $descriptionAr,
            'EN' => $descriptionEn,
        ],
        'isWeb' => (int) 1,
        'isMobile' => (int) 1,

        'updated_at' => $currentDateTime
    ];

    if (isset($_POST['add_warrantyPolicy'])) {
        $data['created_at'] = $currentDateTime;
        try {
            $inserted_id = Setting::insertSetting($mongoDBConnection, $data);
            echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
            exit;
        } catch (Exception $e) {
            echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
            exit;
        }
    }

    if (isset($_POST['edit_warrantyPolicy'])) {
        $id = $_POST['edit_warrantyPolicy'];
        $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
        try {
            Setting::updateData($mongoDBConnection, $condition, $data);
            echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
            exit;
        } catch (Exception $e) {
            echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
            exit;
        }
    }
}

if (isset($_GET['delAboutUs'])) {
    $id = $_GET['delAboutUs'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    Setting::deletesetting($mongoDBConnection, $condition);
    header('Location: index.php?cmd=' . $_GET['cmd'] . '&success=1');
    exit;
}

$settings = Setting::getsettingArrayByCondition($mongoDBConnection, ['type' => 'warrantyPolicy']);

function shorten_text($text, $max_length = 100)
{
    return strlen($text) > $max_length ? substr($text, 0, $max_length) . '...' : $text;
}
?>
<div class="content pt-0">
    <div class="card">
        <div class="page-header">
            <div class="page-header-content header-elements-lg-inline">
                <div class="page-title d-flex">
                    <h4><i class="icon-users4"></i> <span class="font-weight-semibold">سياسة الضمان</span></h4>
                    <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
                </div>

                <div class="header-elements d-none mb-3 mb-lg-0">
                    <?php if (count($settings) == 0) { ?>
                        <div class="d-flex justify-content-center">
                            <a href="#" data-toggle="modal" data-target="#add_popup"
                                class="btn btn-link btn-float text-body">
                                <i class="icon-add"></i>
                                <span>إضافة</span>
                            </a>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>

    <div class="content pt-0">
        <div class="card">
            <div class="card-body">
                <?php if (!empty($settings)) { ?>
                    <h5 class="card-title">الوصف بالعربي:</h5>
                    <div class="summernote-content arabic-content">
                        <?php echo html_entity_decode($settings[0]['description']['AR'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>

                    <h5 class="card-title">الوصف بالإنجليزي:</h5>
                    <div class="summernote-content english-content">
                        <?php echo html_entity_decode($settings[0]['description']['EN'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>


                    <div class="text-right">
                        <button type="button" class="btn btn-primary" data-toggle="modal"
                            data-target="#edit_modal<?php echo htmlspecialchars((string) $settings[0]['_id']); ?>">
                            تعديل
                        </button>

                    </div>
                <?php } else { ?>
                    <p class="text-center">لا توجد سياسة خصوصية مضافة حتى الآن.</p>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div id="edit_modal<?php echo htmlspecialchars((string) $settings[0]['_id']); ?>" class="modal fade" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">تعديل سياسة الضمان</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="إغلاق">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="description_ar">الوصف بالعربي</label>
                        <textarea id="description_ar" name="description_ar" class="form-control summernote">
                            <?php echo htmlspecialchars($settings[0]['description']['AR'], ENT_QUOTES, 'UTF-8'); ?>
                        </textarea>
                    </div>

                    <div class="form-group">
                        <label for="description_en">الوصف بالإنجليزي</label>
                        <textarea id="description_en" name="description_en" class="form-control summernote">
                            <?php echo htmlspecialchars($settings[0]['description']['EN'], ENT_QUOTES, 'UTF-8'); ?>
                        </textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">إغلاق</button>
                    <button type="submit" name="edit_warrantyPolicy"
                        value="<?php echo htmlspecialchars((string) $settings[0]['_id']); ?>"
                        class="btn btn-primary">تعديل</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Add Modal -->
<div id="add_popup" class="modal fade" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إضافة سياسة الضمان</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="إغلاق">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="description_ar">الوصف بالعربي</label>
                        <textarea id="description_ar" name="description_ar" class="form-control summernote"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="description_en">الوصف بالإنجليزي</label>
                        <textarea id="description_en" name="description_en" class="form-control summernote"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">إغلاق</button>
                    <button type="submit" name="add_warrantyPolicy" class="btn btn-primary">إضافة</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    $(document).ready(function () {
        $('.summernote').summernote({
            height: 200,
            toolbar: [
                ['style', ['bold', 'italic', 'underline', 'clear']],
                ['font', ['strikethrough', 'superscript', 'subscript']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['height', ['height']]
            ]
        });
    });

</script>