<?php
require_once realpath(__DIR__ . '/../../../models/Localization.php');
require_once realpath(__DIR__ . '/../../../models/DetailProduct.php');
require_once realpath(__DIR__ . '/../../../models/DetailProductValues.php');

function deleteImageFile($filePath)
{
    if (file_exists($filePath)) {
        unlink($filePath);
    }
}
$currentDateTime = date('Y-m-d H:i:s');
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $all_array = DetailProduct::getDetailProductByCondition($mongoDBConnection, $condition);
} else {
    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=details_product' . '&success=1" />';
}

if (isset($_POST['edit'])) {
    $id = $_POST['edit'];
    $time = time();

    $localization = new Localization($_POST['nameAr'], $_POST['nameEn']);

    $update_arr = [
        'name' => $localization->toArray(),
        'updated_at' => $currentDateTime,
        'values' => [] // Initialize empty array for values
    ];

    $currentAttribute = DetailProduct::getDetailProductByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($id)]);
    $currentValues = $currentAttribute[0]['values'] ?? [];

    if (isset($_POST['values']) && is_array($_POST['values'])) {
        $values = [];
        $newValues = [];

        foreach ($_POST['values'] as $index => $value) {
            $valueLocalization = new Localization($value['valueNameAr'], $value['valueNameEn']);
            $valueArr = [
                'name' => $valueLocalization->toArray(),
            ];

            if (!empty($value['_id'])) {
                $valueId = new MongoDB\BSON\ObjectId($value['_id']);
                $valueArr['_id'] = $valueId;
            } else {
                $valueId = new MongoDB\BSON\ObjectId();
                $valueArr['_id'] = $valueId;
            }

            if (!empty($value['_id'])) {
                DetailProductValues::updateData($mongoDBConnection, ['_id' => $valueId], $valueArr);
            } else {
                $valueArr['created_at'] = $currentDateTime;
                $valueArr['updated_at'] = $currentDateTime;
                DetailProductValues::insertOneDetailProductValue($mongoDBConnection, $valueArr);
            }

            $values[] = $valueId;
            $newValues[] = $valueId->__toString();
        }

        $update_arr['values'] = $values;
    }

    // Delete all current values that are not in the new values array
    foreach ($currentValues as $currentValueId) {
        if (!isset($_POST['values']) || !in_array($currentValueId->__toString(), $newValues)) {
            DetailProductValues::deleteDetailProductValues($mongoDBConnection, ['_id' => $currentValueId]);
        }
    }

    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $update = DetailProduct::updateData($mongoDBConnection, $condition, $update_arr);

    if ($update) {
        print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&id=' . $id . '&success=1" />';
    } else {
        print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&id=' . $id . '&error=1" />';
    }
    die;
}

?>

<div class="page-content">
    <div class="content-wrapper">
        <div class="content-inner">
            <div class="card shadow">
                <div class="card-header bg-light d-flex justify-content-between align-items-center py-3">
                    <h4 class="card-title mb-0">تفاصيل خاصة</h4>
                    <a href="index.php?cmd=details_product" class="btn btn-primary">العودة للخصائص</a>
                </div>
                <div class="card-body">
                    <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal"
                        runat="server">
                        <div class="form-group mb-4">
                            <div class="row">
                                <div class="col-lg-4">
                                    <label class="font-weight-bold mb-2">الاسم بالعربي</label>
                                    <input type="text" name="nameAr" value="<?php print $all_array[0]['name']['AR']; ?>"
                                        required="" class="form-control form-control-lg" placeholder="Arabic Name">
                                </div>
                                <div class="col-lg-4">
                                    <label class="font-weight-bold mb-2">الاسم بالانجليزي</label>
                                    <input type="text" name="nameEn" value="<?php print $all_array[0]['name']['EN']; ?>"
                                        class="form-control form-control-lg" placeholder="English Name">
                                </div>
                            </div>
                        </div>

                        <div id="values-container" class="mb-4">
                            <?php $valuesCondition = ['_id' => ['$in' => $all_array[0]['values']]];
                            $detailProductValues = DetailProductValues::getDetailProductValuesByCondition($mongoDBConnection, $valuesCondition)
                                ?>
                            <?php foreach ($detailProductValues as $index => $value): ?>
                                <div class="form-group value-group bg-light p-3 rounded mb-3 position-relative">
                                    <div class="row">
                                        <input type="hidden" name="values[<?php echo $index; ?>][_id]"
                                            value="<?php echo $value['_id']; ?>">
                                        <div class="col-lg-4">
                                            <label class="font-weight-bold mb-2">اسم القيمة بالعربي</label>
                                            <input type="text" name="values[<?php echo $index; ?>][valueNameAr]"
                                                value="<?php echo htmlspecialchars($value['name']['AR']); ?>"
                                                class="form-control" required placeholder="اسم القيمة بالعربي">
                                        </div>
                                        <div class="col-lg-4">
                                            <label class="font-weight-bold mb-2">اسم القيمة بالانجليزي</label>
                                            <input type="text" name="values[<?php echo $index; ?>][valueNameEn]"
                                                value="<?php echo htmlspecialchars($value['name']['EN']); ?>"
                                                class="form-control" required placeholder="اسم القيمة بالانجليزي">
                                        </div>
                                        <div class="col-lg-1">
                                            <button type="button" class="btn btn-danger btn-sm mt-4"
                                                onclick="removeValueField(this)">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                        </div>
                        
                        <div class="form-actions mt-4">
                            <button type="button" class="btn btn-primary btn-lg ml-2" onclick="addValueField()">
                                <i class="fas fa-plus"></i> إضافة قيمة جديدة
                            </button>
                            <button type="submit" class="btn btn-success btn-lg" name="edit"
                                value="<?php echo $id; ?>">
                                <i class="fas fa-save"></i> حفظ التغييرات
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>


<script type="text/javascript">
    function readURL(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();

            reader.onload = function (e) {
                $('#blah1').attr('src', e.target.result);
            }

            reader.readAsDataURL(input.files[0]);
        }
    }

    function deleteImage(button, index) {
        if (index === 'main') {
            document.getElementById('deleteMainImage').value = '1';
        } else {
            document.getElementById('deleteValueImage_' + index).value = '1';
        }
        var img = button.parentNode.querySelector('img');
        img.src = '';
        button.style.display = 'none';
    }

    function removeValueField(button) {
        const valueGroup = button.closest('.value-group');
        valueGroup.remove();
    }

    function addValueField() {
        const container = document.getElementById('values-container');
        const index = container.children.length;
        const newValueGroup = document.createElement('div');
        newValueGroup.classList.add('form-group', 'value-group', 'bg-light', 'p-3', 'rounded', 'mb-3');
        newValueGroup.innerHTML = `
        <div class="row">
            <input type="hidden" name="values[${index}][_id]" value="">
            <div class="col-lg-4">
                <label class="font-weight-bold mb-2">اسم القيمة بالعربي</label>
                <input type="text" name="values[${index}][valueNameAr]" class="form-control" required placeholder="اسم القيمة بالعربي">
            </div>
            <div class="col-lg-4">
                <label class="font-weight-bold mb-2">اسم القيمة بالانجليزي</label>
                <input type="text" name="values[${index}][valueNameEn]" class="form-control" required placeholder="اسم القيمة بالانجليزي">
            </div>
            <div class="col-lg-1">
                <button type="button" class="btn btn-danger btn-sm mt-4" onclick="removeValueField(this)">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
        </div>
    `;
        container.appendChild(newValueGroup);
    }


    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.custom-file-input').forEach(input => {
            input.addEventListener('change', function () {
                const label = this.nextElementSibling;
                label.textContent = this.files[0].name;
            });
        });
    });
</script>