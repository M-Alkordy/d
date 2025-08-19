<?php

require_once realpath(__DIR__ . '/../../../models/Category.php');


if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $all_array = Category::getCategoryByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($id)]);
} else {
    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=categories' . '&success=1" />';
}

if (isset($_POST['edit'])) {
    $id = $_POST['edit'];
    $time = time();
    $currentDateTime = date('Y-m-d H:i:s');

    $update_arr = array(
        'name' => [
            'AR' => $_POST['nameAr'],
            'EN' => $_POST['nameEn']
        ],
        'sort_order' => intval($_POST['sort_order']),
        'updated_at' => $currentDateTime,
    );

    $existingCategory = Category::getCategoryByCondition($mongoDBConnection, [
        'sort_order' => $update_arr['sort_order'],
        '_id' => ['$ne' => new MongoDB\BSON\ObjectId($id)]
    ]);

    if ($existingCategory) {
        $collection = $mongoDBConnection->selectCollection('categories');
        
        $collection->updateMany(
            ['sort_order' => ['$gte' => $update_arr['sort_order']]],
            ['$inc' => ['sort_order' => 1]]
        );
    }

    if ($_FILES['image']['size']) {
        $img = upload_images('image', '../images/categories/', $time . rand(0, 9) . '_main');
        $update_arr['image'] = 'categories/' . $img;
    } elseif (isset($_POST['delete_image']) && $_POST['delete_image'] == '1') {
        $update_arr['image'] = null;
    }

    $update = Category::updateData($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($id)], $update_arr);

    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=categories&success=1" />';
    die;
}


?>
<div class="page-content">
    <div class="content-wrapper">
        <div class="content-inner">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">تفاصيل الفئة</h5>
                </div>
                <div class="card-body">
                    <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal"
                        runat="server">
                        <div class="form-group">
                            <div class="row mb-3">
                                <div class="col-lg-6">
                                    <label class="form-label"><i class="bi bi-fonts"></i> الاسم بالعربي</label>
                                    <input type="text" name="nameAr" value="<?php print $all_array[0]['name']['AR']; ?>"
                                        required class="form-control border-primary" placeholder="الاسم بالعربي">
                                </div>

                                <div class="col-lg-6">
                                    <label class="form-label"><i class="bi bi-translate"></i> الاسم بالإنجليزي</label>
                                    <input type="text" name="nameEn" value="<?php print $all_array[0]['name']['EN']; ?>"
                                        required class="form-control border-primary" placeholder="الاسم بالإنجليزي">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="row mb-3">
                                <div class="col-lg-6">
                                    <label class="form-label"><i class="bi bi-list-ol"></i> ترتيب الفئة
                                        (sort_order)</label>
                                    <input type="number" name="sort_order"
                                        value="<?php print $all_array[0]['sort_order']; ?>" required
                                        class="form-control border-primary" placeholder="ترتيب الفئة">
                                    <small class="form-text text-muted">أدخل ترتيب الفئة بالنسبة للفئات الأخرى (مثلاً:
                                        1, 2, 3).</small>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="row mb-4">
                                <div class="col-lg-6">
                                    <label class="form-label"><i class="bi bi-image"></i> صورة الفئة</label>
                                    <div class="custom-file">
                                        <input type="file" name="image" class="custom-file-input" id="customFile"
                                            onchange="previewImage(this)">
                                        <label class="custom-file-label" for="customFile">اختر صورة</label>
                                    </div>
                                    <small class="form-text text-muted">اختر صورة واضحة تمثل الفئة.</small>
                                </div>

                                <div class="col-lg-6 d-flex flex-column align-items-center">
                                    <div id="imageContainer" class="position-relative mb-3">
                                        <?php if (isset($all_array[0]['image']) && !empty($all_array[0]['image'])): ?>
                                            <img id="blah1" style="max-width: 200px; border-radius: 8px;"
                                                src="../images/<?php echo $all_array[0]['image']; ?>" alt="current image" />
                                            <button type="button"
                                                class="btn btn-danger btn-sm position-absolute top-0 end-0"
                                                onclick="deleteImage()">×</button>
                                        <?php else: ?>
                                            <img id="blah1" style="display: none; max-width: 200px;" src=""
                                                alt="No image" />
                                        <?php endif; ?>
                                    </div>
                                    <div id="previewContainer" style="display: none;">
                                        <img id="previewImage" style="max-width: 200px; border-radius: 8px;" src="#"
                                            alt="Preview Image">
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="delete_image" id="delete_image" value="0">
                        </div>

                        <!-- أزرار التحكم -->
                        <div class="text-right mt-4">
                            <button type="button" class="btn btn-outline-secondary me-2"
                                onclick="goBackToCategories()">إغلاق</button>
                            <button type="submit" name="edit" value="<?php print $all_array[0]['_id']->__toString(); ?>"
                                class="btn btn-success">حفظ التعديلات</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    function goBackToCategories() {
        window.location.href = 'index.php?cmd=categories';
    }

    function previewImage(input) {
        const previewImage = document.getElementById('previewImage');
        const previewContainer = document.getElementById('previewContainer');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function (e) {
                previewImage.src = e.target.result;
                previewContainer.style.display = 'block';
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function deleteImage() {
        document.getElementById('delete_image').value = '1';
        const img = document.getElementById('blah1');
        img.src = '';
        img.style.display = 'none';
        const deleteButton = document.querySelector('#imageContainer .btn-danger');
        if (deleteButton) {
            deleteButton.remove();
        }
        const fileInput = document.getElementById('customFile');
        fileInput.value = '';
        document.querySelector('.custom-file-label').textContent = 'اختر صورة';
    }
</script>