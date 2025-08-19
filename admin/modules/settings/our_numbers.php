<?php
require_once realpath(__DIR__ . '/../../../models/Setting.php');
require_once realpath(__DIR__ . '/../../../models/Country.php');

if (isset($_POST['add_numbers'])) {
    try {
        $currentDateTime = date('Y-m-d H:i:s');
        $phones = $_POST['phones'];
        $countryNameAr = $_POST['country_ar'];
        $countryNameEn = $_POST['country_en'];

        $existingSetting = Setting::getsettingByCondition($mongoDBConnection, ['type' => 'our_numbers']);

        if ($existingSetting) {
            $numbers = $existingSetting['numbers'];
            $countryExists = false;

            foreach ($numbers as &$numberEntry) {
                if ($numberEntry['country']['AR'] == $countryNameAr) {
                    $existingPhones = (array)$numberEntry['phones'];
                    $numberEntry['phones'] = array_unique(array_merge($existingPhones, $phones));
                    $countryExists = true;
                    break;
                }
            }

            if (!$countryExists) {
                $numbers[] = [
                    'country' => [
                        'AR' => $countryNameAr,
                        'EN' => $countryNameEn
                    ],
                    'phones' => $phones
                ];
            }

            $update_arr = [
                'numbers' => $numbers,
                'updated_at' => $currentDateTime
            ];

            $condition = ['_id' => new MongoDB\BSON\ObjectId($existingSetting['_id'])];
            $result = Setting::updateData($mongoDBConnection, $condition, $update_arr);

            if ($result->getModifiedCount() > 0) {
                header('Location: index.php?cmd=' . $_GET["cmd"] . '&success=1');
            } else {
                header('Location: index.php?cmd=' . $_GET["cmd"] . '&error=1');
            }
        } else {
            $insert_arr = [
                'type' => 'our_numbers',
                'numbers' => [
                    [
                        'country' => [
                            'AR' => $countryNameAr,
                            'EN' => $countryNameEn
                        ],
                        'phones' => $phones
                    ]
                ],
                'isWeb' => (int) 1,
                'isMobile' => (int) 1,
                'created_at' => $currentDateTime,
                'updated_at' => $currentDateTime
            ];

            Setting::insertSetting($mongoDBConnection, $insert_arr);
            header('Location: index.php?cmd=' . $_GET["cmd"] . '&success=1');
        }
        exit;
    } catch (Exception $e) {
        header('Location: index.php?cmd=' . $_GET["cmd"] . '&error=1');
        exit;
    }
}

if (isset($_POST['edit_setting'])) {
    try {
        $currentDateTime = date('Y-m-d H:i:s');
        $id = $_POST['edit_setting'];
        $countryNameAr = $_POST['country_ar'];
        $countryNameEn = $_POST['country_en'];
        $phones = array_values(array_filter($_POST['edit_phones']));

        $existingSetting = Setting::getsettingByCondition($mongoDBConnection, ['type' => 'our_numbers']);

        if ($existingSetting) {
            $numbers = (array)$existingSetting['numbers'];
            
            foreach ($numbers as $key => $numberEntry) {
                if ($numberEntry['country']['AR'] == $countryNameAr) {
                    unset($numbers[$key]);
                    break;
                }
            }

            $numbers[] = [
                'country' => [
                    'AR' => $countryNameAr,
                    'EN' => $countryNameEn
                ],
                'phones' => $phones
            ];

            $numbers = array_values($numbers);

            $update_arr = [
                'numbers' => $numbers,
                'updated_at' => $currentDateTime
            ];

            $condition = ['_id' => new MongoDB\BSON\ObjectId($existingSetting['_id'])];
            $result = Setting::updateData($mongoDBConnection, $condition, $update_arr);

            if ($result->getModifiedCount() > 0) {
                header('Location: index.php?cmd=' . $_GET["cmd"] . '&success=1');
            } else {
                header('Location: index.php?cmd=' . $_GET["cmd"] . '&error=1');
            }
        }
        exit;
    } catch (Exception $e) {
        header('Location: index.php?cmd=' . $_GET["cmd"] . '&error=1');
        exit;
    }
}

if (isset($_GET['delSetting']) && isset($_GET['country'])) {
    try {
        $settingId = $_GET['delSetting'];
        $countryNameAr = $_GET['country'];

        $existingSetting = Setting::getsettingByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($settingId)]);

        if ($existingSetting) {
            $numbers = (array)$existingSetting['numbers'];
            
            foreach ($numbers as $key => $numberEntry) {
                if ($numberEntry['country']['AR'] == $countryNameAr) {
                    unset($numbers[$key]);
                    break;
                }
            }

            $numbers = array_values($numbers);

            $update_arr = [
                'numbers' => $numbers,
                'updated_at' => date('Y-m-d H:i:s')
            ];

            $condition = ['_id' => new MongoDB\BSON\ObjectId($settingId)];
            Setting::updateData($mongoDBConnection, $condition, $update_arr);
        }

        header('Location: index.php?cmd=' . $_GET["cmd"] . '&success=1');
        exit;
    } catch (Exception $e) {
        header('Location: index.php?cmd=' . $_GET["cmd"] . '&error=1');
        exit;
    }
}

$settings = Setting::getsettingArrayByCondition($mongoDBConnection, ['type' => 'our_numbers']);
$countries = Country::getCountryArrayByCondition($mongoDBConnection, []);
?>

<div class="content pt-0">
    <div class="card">
        <div class="page-header">
            <div class="page-header-content header-elements-lg-inline">
                <div class="page-title d-flex">
                    <h4><i class="icon-stack-text mr-2"></i> <span class="font-weight-semibold">أرقامنا</span></h4>
                    <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
                </div>

                <div class="header-elements d-none mb-3 mb-lg-0">
                    <div class="d-flex justify-content-center">
                        <a href="#" data-toggle="modal" data-target="#add_popup" class="btn btn-link btn-float text-body">
                            <i class="icon-add"></i> <span>إضافة</span>
                        </a>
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
                        <th>اسم البلد</th>
                        <th>الأرقام</th>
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
                            <?php if (!empty($setting['numbers'])): ?>
                                <?php foreach ($setting['numbers'] as $number): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($number['country']['AR']); ?></td>
                                        <td>
                                            <?php foreach ($number['phones'] as $phone): ?>
                                                <div><?php echo htmlspecialchars($phone); ?></div>
                                            <?php endforeach; ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="list-icons">
                                                <button type="button" class="dropdown-item" data-toggle="modal"
                                                    data-target="#edit_modal<?php echo htmlspecialchars((string) $setting['_id']); ?>"
                                                    data-country-ar="<?php echo htmlspecialchars($number['country']['AR']); ?>"
                                                    data-country-en="<?php echo htmlspecialchars($number['country']['EN']); ?>">
                                                    <i class="icon-pencil ml-2"></i>
                                                </button>

                                                <button type="button" class="dropdown-item" data-toggle="modal"
                                                    data-target="#delete_modal<?php echo htmlspecialchars((string) $setting['_id']); ?>">
                                                    <i class="icon-trash ml-2"></i>
                                                </button>

                                                <div id="edit_modal<?php echo htmlspecialchars((string) $setting['_id']); ?>"
                                                    class="modal fade" tabindex="-1">
                                                    <div class="modal-dialog modal-lg">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">تعديل البلد والأرقام</h5>
                                                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                            </div>
                                                            <form method="POST" class="form-horizontal">
                                                                <div class="modal-body">
                                                                    <div class="form-group row">
                                                                        <label class="col-form-label col-sm-3">البلد</label>
                                                                        <div class="col-sm-9">
                                                                            <select name="country_id" class="form-control form-control-select2" required>
                                                                                <option value="">اختر البلد</option>
                                                                                <?php foreach ($countries as $country): ?>
                                                                                    <option value="<?php echo $country['_id']; ?>" 
                                                                                            data-name-ar="<?php echo htmlspecialchars($country['name']['AR']); ?>"
                                                                                            data-name-en="<?php echo htmlspecialchars($country['name']['EN']); ?>">
                                                                                        <?php echo htmlspecialchars($country['name']['AR']); ?>
                                                                                    </option>
                                                                                <?php endforeach; ?>
                                                                            </select>
                                                                        </div>
                                                                    </div>

                                                                    <div class="form-group row">
                                                                        <label class="col-form-label col-sm-3">الأرقام</label>
                                                                        <div class="col-sm-9">
                                                                            <div id="edit_phones_container">
                                                                            </div>
                                                                            <button type="button" class="btn btn-link" onclick="addEditPhone()">إضافة رقم آخر</button>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                                                                    <button type="submit" name="edit_setting" value="<?php echo htmlspecialchars((string) $setting['_id']); ?>" class="btn btn-primary">تعديل</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div id="delete_modal<?php echo htmlspecialchars((string) $setting['_id']); ?>"
                                                    class="modal fade" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">تأكيد الحذف</h5>
                                                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <h6 class="font-weight-semibold">هل أنت متأكد من أنك تريد حذف هذا البلد وأرقامه؟</h6>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-link" data-dismiss="modal">إلغاء</button>
                                                                <a href="index.php?cmd=<?php echo htmlspecialchars($_GET['cmd']); ?>&delSetting=<?php echo urlencode((string) $setting['_id']); ?>&country=<?php echo urlencode($number['country']['AR']); ?>" class="btn btn-danger">حذف</a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <div id="add_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">إضافة بلد وأرقام</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <form method="POST" class="form-horizontal">
                        <div class="modal-body">
                            <div class="form-group row">
                                <label class="col-form-label col-sm-3">البلد</label>
                                <div class="col-sm-9">
                                    <select name="country_id" class="form-control form-control-select2" required>
                                        <option value="">اختر البلد</option>
                                        <?php foreach ($countries as $country): ?>
                                            <option value="<?php echo $country['_id']; ?>" 
                                                    data-name-ar="<?php echo htmlspecialchars($country['name']['AR']); ?>"
                                                    data-name-en="<?php echo htmlspecialchars($country['name']['EN']); ?>">
                                                <?php echo htmlspecialchars($country['name']['AR']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label class="col-form-label col-sm-3">الأرقام</label>
                                <div class="col-sm-9">
                                    <div id="phones_container">
                                        <input type="text" name="phones[]" class="form-control" required>
                                    </div>
                                    <button type="button" class="btn btn-link" onclick="addPhone()">إضافة رقم آخر</button>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                            <button type="submit" name="add_numbers" class="btn btn-primary">إضافة</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function addPhone() {
    const container = document.getElementById('phones_container');
    const div = document.createElement('div');
    div.className = 'd-flex mb-2';
    
    const input = document.createElement('input');
    input.type = 'text';
    input.name = 'phones[]';
    input.className = 'form-control';
    input.required = true;

    const removeBtn = document.createElement('button');
    removeBtn.type = 'button';
    removeBtn.className = 'btn btn-danger btn-sm ml-2';
    removeBtn.onclick = function() { this.parentElement.remove(); };
    removeBtn.textContent = 'حذف';

    div.appendChild(input);
    div.appendChild(removeBtn);
    container.appendChild(div);
}

function addEditPhone() {
    const container = document.getElementById('edit_phones_container');
    const div = document.createElement('div');
    div.className = 'd-flex mb-2';
    
    const input = document.createElement('input');
    input.type = 'text';
    input.name = 'edit_phones[]';
    input.className = 'form-control';
    input.required = true;

    const removeBtn = document.createElement('button');
    removeBtn.type = 'button';
    removeBtn.className = 'btn btn-danger btn-sm ml-2';
    removeBtn.onclick = function() { this.parentElement.remove(); };
    removeBtn.textContent = 'حذف';

    div.appendChild(input);
    div.appendChild(removeBtn);
    container.appendChild(div);
}

$('.modal').on('show.bs.modal', function (event) {
    const button = $(event.relatedTarget);
    const countryAr = button.data('country-ar');
    const countryEn = button.data('country-en');
    const modal = $(this);
    
    if (countryAr && countryEn) {
        const countrySelect = modal.find('select[name="country_id"]');
        countrySelect.find('option').each(function() {
            if ($(this).data('name-ar') === countryAr) {
                countrySelect.val($(this).val()).trigger('change');
            }
        });
        
        const container = modal.find('#edit_phones_container');
        container.empty();
        
        const phones = button.closest('tr').find('td:nth-child(2) div').map(function() {
            return $(this).text();
        }).get();
        
        phones.forEach(phone => {
            const div = $('<div class="d-flex mb-2">');
            const input = $(`<input type="text" name="edit_phones[]" class="form-control" required>`).val(phone);
            const removeBtn = $('<button type="button" class="btn btn-danger btn-sm ml-2">حذف</button>')
                .on('click', function() { $(this).parent().remove(); });
            
            div.append(input, removeBtn);
            container.append(div);
        });
    }
});

$(document).ready(function() {
    $('.form-control-select2').select2({
        dropdownParent: $('.modal'),
        width: '100%',
        dir: "rtl"
    });

    $('select[name="country_id"]').on('change', function() {
        const selectedOption = $(this).find('option:selected');
        const nameAr = selectedOption.data('name-ar');
        const nameEn = selectedOption.data('name-en');
            
        const form = $(this).closest('form');
        if (!form.find('input[name="country_ar"]').length) {
            form.append(`<input type="hidden" name="country_ar" value="${nameAr}">`);
            form.append(`<input type="hidden" name="country_en" value="${nameEn}">`);
        } else {
            form.find('input[name="country_ar"]').val(nameAr);
            form.find('input[name="country_en"]').val(nameEn);
        }
    });
});
</script>