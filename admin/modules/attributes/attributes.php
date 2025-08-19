<?php

require_once realpath(__DIR__ . '/../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../models/AttributeClass.php');
require_once realpath(__DIR__ . '/../../../models/AttributeValue.php');
require_once realpath(__DIR__ . '/../../../models/Localization.php');

$time = time();
$currentDateTime = date('Y-m-d H:i:s');
$categoryName = isset($_GET['categoryName']) ? $_GET['categoryName'] : '';
if (isset($_POST['add'])) {
    try {
        $localization = new Localization($_POST['nameAr'], $_POST['nameEn']);
        $insert_arr = [
            'name' => $localization->toArray(),
            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime,
            'values' => []
        ];

        $objectOfValues = processAttributeValues($_POST, $_FILES, $time);
        
        if (!empty($objectOfValues)) {
            $insertedValueIds = AttributeValue::insertAttributeValue($mongoDBConnection, $objectOfValues);
            $insert_arr['values'] = $insertedValueIds;
        }

        $category_ids = array_filter($_POST['category_id']);
        $insert_arr['category'] = !empty($category_ids) ? 
            new MongoDB\BSON\ObjectId(end($category_ids)) : null;

        AttributeClass::insertAttribute($mongoDBConnection, $insert_arr);
        redirectWithSuccess($_GET["cmd"], $id, 1);
    } catch (Exception $e) {
        die("Error: " . $e->getMessage());
    }
}

if (isset($_GET['del'])) {
    try {
        $attributeId = new MongoDB\BSON\ObjectId($_GET['del']);
        deleteAttributeAndValues($mongoDBConnection, $attributeId);
        redirectWithSuccess($_GET["cmd"], null, 2);
    } catch (Exception $e) {
        die("Error deleting attribute: " . $e->getMessage());
    }
}

$categoriesAdded = Category::getCategoryByCondition($mongoDBConnection, ['parent' => null]);
?>
<script>
    $(document).ready(function () {
        $('#empTable').DataTable({
            autoWidth: false,
            dom: '<"datatable-header"fl><"datatable-scroll"t><"datatable-footer"ip>',
            language: {
                search: '<span>Filter:</span> _INPUT_',
                searchPlaceholder: 'Type to filter...',
                lengthMenu: '<span>Show:</span> _MENU_',
                url: 'assets/js/main/ar.json',
                paginate: {
                    'first': 'First',
                    'last': 'Last',
                    'next': $('html').attr('dir') == 'rtl' ? '&larr;' : '&rarr;',
                    'previous': $('html').attr('dir') == 'rtl' ? '&rarr;' : '&larr;'
                }
            },
            processing: true,
            serverSide: true,
            serverMethod: 'post',
            ajax: {
                url: 'modules/ajax/attributes/attributes.php',
                data: function (d) {
                    d.category = '<?php echo isset($_GET["category"]) ? $_GET["category"] : 0; ?>';
                    d.cmd = '<?php echo $_GET['cmd']; ?>';
                }
            },
            columns: [
                { data: 'created_at' },
                { data: 'name.AR' },
                { data: 'name.EN' },
                { data: 'category' },
                { data: 'actions' }
            ],
            columnDefs: [
                {
                    targets: [0],
                    searchable: false,
                    orderable: true,
                    visible: false
                },
                {
                    targets: [4], // index of the actions column
                    searchable: false,
                    orderable: false,
                    className: 'dt-body-center'
                }
            ],
            order: [[0, 'asc']]
        });
    });
</script>

<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-chip mr-2"></i> <span class="font-weight-semibold">الخصائص</span></h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
        </div>
        <?php if ($categoryName): ?>
            <div class="category-name">
                <h5>الصنف: <?php echo htmlspecialchars($categoryName); ?></h5>
            </div>
        <?php endif; ?>
        <div class="header-elements d-none mb-3 mb-lg-0">
            <div class="d-flex justify-content-between">
                <div class="d-flex justify-content-center">
                    <a href="#" data-toggle="modal" data-target="#add_popup" class="btn btn-link btn-float text-body">
                        <i class="icon-add"></i>
                        <span>إضافة</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="page-content">
    <div class="content-wrapper">
        <div class="content-inner">
            <div class="content pt-0">
                <div class="card" style="padding: 10px;">
                    <div class="flex-1 order-2 order-lg-1">
                        <div class="row">
                            <div class="col-lg-12" id="tableContainer">
                                <table id='empTable'
                                    class='display dataTable table datatable-basic table-bordered table-striped table-hover'
                                    style="width: 100%;">
                                    <thead>
                                        <tr>
                                            <th>created_at</th>
                                            <th>الاسم العربي</th>
                                            <th>الاسم الانجليزي</th>
                                            <th>اسم الصنف</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="add_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="icon-plus2 mr-2"></i>اضافة خصائص</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <div class="modal-body">
                    <!-- Main Category Section -->
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="icon-folder mr-2"></i>معلومات الصنف</h6>
                        </div>
                        <div class="card-body">
                            <div class="form-group row">
                                <label class="col-form-label col-sm-3">صنف</label>
                                <div class="col-sm-9">
                                    <select class="form-control form-control-select2" name="category_id[]"
                                        id="mainCategorySelect" required>
                                        <option value="" selected>اختر صنف</option>
                                        <?php
                                        for ($i = 0; $i < count($categoriesAdded); $i++) {
                                            $categoryId = $categoriesAdded[$i]['_id']->__toString();
                                            ?>
                                            <option value="<?php echo $categoryId; ?>">
                                                <?php echo $categoriesAdded[$i]['name']['AR']; ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                            <div id="categories_1">
                                <!-- Additional categories will be appended here -->
                            </div>
                        </div>
                    </div>

                    <!-- Attribute Details Section -->
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="icon-pencil mr-2"></i>تفاصيل الخاصية</h6>
                        </div>
                        <div class="card-body">
                            <div class="form-group row">
                                <label class="col-form-label col-sm-3">الاسم بالعربي</label>
                                <div class="col-sm-9">
                                    <input type="text" name="nameAr" class="form-control" required
                                        placeholder="ادخل الاسم بالعربي">
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-form-label col-sm-3">الاسم بالانجليزي</label>
                                <div class="col-sm-9">
                                    <input type="text" name="nameEn" class="form-control" required
                                        placeholder="Enter name in English">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Attribute Values Section -->
                    <div class="card">
                        <div class="card-header bg-light d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><i class="icon-list mr-2"></i>قيم الخاصية</h6>
                            <button type="button" class="btn btn-primary btn-sm" id="addValueButton">
                                <i class="icon-plus2 mr-1"></i>اضافة قيمة
                            </button>
                        </div>
                        <div class="card-body" id="objectOfValuesContainer">
                            <!-- Values will be added here -->
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-link" data-dismiss="modal">اغلاق</button>
                    <button type="submit" name="add" value="1" class="btn btn-primary">
                        <i class="icon-checkmark3 mr-1"></i>إضافة خاصة
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        // إضافة مستمع حدث للـ mainCategorySelect
        $('#mainCategorySelect').on('change', function() {
            var selectedValue = $(this).val();
            if (selectedValue) {
                AppendCategory(selectedValue, 1);
            }
        });

        function addObjectOfValue() {
            var container = $('#objectOfValuesContainer');
            var newValue = $(`
                <div class="object-of-values card mb-3">
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label class="font-weight-semibold">الاسم بالعربي</label>
                                <input type="text" name="valueNameAr[]" required class="form-control" placeholder="الاسم بالعربي">
                            </div>
                            <div class="form-group col-md-6">
                                <label class="font-weight-semibold">الاسم بالانجليزي</label>
                                <input type="text" name="valueNameEn[]" required class="form-control" placeholder="الاسم بالانجليزي">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-semibold">الصورة</label>
                            <div class="custom-file">
                                <input type="file" name="valueImage[]" class="custom-file-input" accept="image/*" onchange="previewImage(this)">
                                <span class="custom-file-label">اختر صورة</span>
                            </div>
                            <div class="image-preview mt-2" style="display: none;">
                                <img src="" class="img-thumbnail" style="max-height: 150px;">
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mt-3">
                            <button type="button" class="btn btn-light add-value mx-1">
                                <i class="icon-plus2 mr-1"></i>إضافة
                            </button>
                            <button type="button" class="btn btn-danger remove-value mx-1">
                                <i class="icon-cross2 mr-1"></i>حذف
                            </button>
                        </div>
                    </div>
                </div>
            `);
            container.append(newValue);
            toggleFileInput();
            handleFirstSelection();
        }

        $('#addValueButton').on('click', function () {
            addObjectOfValue();
        });
        $(document).on('click', '.remove-value', function () {
            $(this).closest('.object-of-values').remove();
        });
        $(document).on('click', '.add-value', function () {
            addObjectOfValue();
        });

        $(document).ready(function () {
            $('#add_popup').on('shown.bs.modal', function () {
                setTimeout(function () {
                    if ($.fn.select2) {
                        $('#add_popup').find('.form-control-select2').select2({
                            dropdownParent: $('#add_popup'),
                            width: '100%'
                        });
                    } else {
                        console.log('Select2 غير متاح.');
                    }
                }, 300);
            });
        });

        // Add this new function for image preview
        function previewImage(input) {
            const previewContainer = $(input).closest('.form-group').find('.image-preview');
            const previewImg = previewContainer.find('img');
            const fileLabel = $(input).closest('.custom-file').find('.custom-file-label');

            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImg.attr('src', e.target.result);
                    previewContainer.show();
                }
                
                reader.readAsDataURL(input.files[0]);
                fileLabel.text(input.files[0].name);
            } else {
                previewImg.attr('src', '');
                previewContainer.hide();
                fileLabel.text('اختر صورة');
            }
        }

        // Add this to handle file input label
        $(document).on('change', '.custom-file-input', function() {
            var fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').html(fileName);
        });
    });
</script>

<style>
    .image-preview {
        transition: all 0.3s ease;
        text-align: center;
    }
    
    .image-preview img {
        border: 1px solid #ddd;
        border-radius: 4px;
        padding: 3px;
    }

    .custom-file-label {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const radioSelected1 = document.getElementById('radio_selected_1');
        const radioSelected2 = document.getElementById('radio_selected_2');
        const radio1 = document.getElementById('radio1');
        const radio2 = document.getElementById('radio2');

        function toggleRadioButtons() {
            if (radioSelected2.checked) {
                radio1.disabled = true;
                radio2.checked = true;
            } else {
                radio1.disabled = false;
            }
        }

        radioSelected1.addEventListener('change', toggleRadioButtons);
        radioSelected2.addEventListener('change', toggleRadioButtons);
        toggleRadioButtons();
    });
</script>

<?php

// Helper functions
function processAttributeValues($post, $files, $time) {
    $objectOfValues = [];
    if (!empty($post['valueNameAr'])) {
        foreach ($post['valueNameAr'] as $i => $valueAr) {
            $valueEn = $post['valueNameEn'][$i] ?? '';
            $imagePath = null;
            
            if (!empty($files['valueImage']['name'][$i])) {
                $img = upload_multi_images(
                    $files['valueImage']['name'][$i],
                    $files['valueImage']['tmp_name'][$i],
                    '../images/attributes/',
                    $time,
                    $i
                );
                $imagePath = 'attributes/' . $img;
            }

            $objectOfValues[] = [
                '_id' => new MongoDB\BSON\ObjectId(),
                'name' => (new Localization($valueAr, $valueEn))->toArray(),
                'image' => $imagePath
            ];
        }
    }
    return $objectOfValues;
}

function deleteAttributeAndValues($mongoDBConnection, $attributeId) {
    $attribute = AttributeClass::getAttributeArrayByCondition(
        $mongoDBConnection, 
        ['_id' => $attributeId]
    );

    if (!empty($attribute[0]['values'])) {
        $valuesArray = $attribute[0]['values']->getArrayCopy();
        AttributeValue::deleteAttributeValue(
            $mongoDBConnection, 
            ['_id' => ['$in' => $valuesArray]]
        );
    }

    AttributeClass::deleteAttribute(
        $mongoDBConnection, 
        ['_id' => $attributeId]
    );
}

function redirectWithSuccess($cmd, $id = null, $success = null) {
    $url = "index.php?cmd=" . $cmd;
    if ($id) $url .= "&id=" . $id;
    if ($success) $url .= "&success=" . $success;
    
    header("Location: " . $url);
    exit;
}
