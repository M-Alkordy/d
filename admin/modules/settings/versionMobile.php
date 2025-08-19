<?php

require_once realpath(__DIR__ . '/../../../models/VersionMobile.php');
require_once realpath(__DIR__ . '/../../enum/VersionStatus.php');
$time = time();
$currentDateTime = date('Y-m-d H:i:s');

if (isset($_POST['add'])) {

    try {
        $insert_arr = array(
            'type' => $_POST['type_version'],
            'numVersions' => $_POST['num_version'],
            'is_new' => isset($_POST['is_new']) ? true : false,
            'status' => (int) $_POST['status'],
            'download_url' => $_POST['download_url'],

            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime
        );
        VersionMobile::insertVersionMobile($mongoDBConnection, $insert_arr);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}

if (isset($_POST['update_url'])) {
    $id = $_POST['version_id'];
    $download_url = $_POST['download_url'];

    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $update_arr = array(
        'download_url' => $download_url,
        'updated_at' => date('Y-m-d H:i:s')
    );

    $update = VersionMobile::updateData($mongoDBConnection, $condition, $update_arr);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
    die;
}

if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    VersionMobile::deleteVersionMobile($mongoDBConnection, $condition, $id);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=2" />';
    die;
}
?>

<script>
    $(document).ready(function () {
        $('#empTable').DataTable({
            autoWidth: false,
            dom: '<"datatable-header"fl><"datatable-scroll-wrap"t><"datatable-footer"ip>',
            language: {
                url: 'assets/js/main/ar.json'
            },
            processing: true,
            serverSide: true,
            ajax: {
                url: 'modules/ajax/versions_mobile.php',
                type: 'POST',
                data: {
                    cmd: '<?php echo $_GET['cmd']; ?>'
                }
            },
            columns: [
                {
                    data: 'type',
                    render: function (data) {
                        return '<span class="badge ' + (data === 'iOS' ? 'badge-info' : 'badge-success') + '">' + data + '</span>';
                    }
                },
                { data: 'numVersions' },
                { data: 'status' },
                {
                    data: 'download_url',
                    render: function (data) {
                        if (data) {
                            return '<a href="' + data + '" target="_blank" class="btn btn-link"><i class="icon-download mr-1"></i>رابط التحميل</a>';
                        }
                        return '<span class="text-muted">لا يوجد رابط</span>';
                    }
                },
                {
                    data: 'created_at',
                    render: function (data) {
                        return moment(data).format('YYYY-MM-DD HH:mm');
                    }
                },
                { data: 'actions', orderable: false, searchable: false }
            ],
            order: [[4, 'desc']], // Sort by created_at by default
            responsive: true
        });

        // Update status options based on is_new checkbox
        $('#is_new').change(function () {
            var statusSelect = $('select[name="status"]');
            statusSelect.empty();

            if ($(this).is(':checked')) {
                statusSelect.append('<option value="">اختر الحالة</option>');
                statusSelect.append('<option value="0">لا يتطلب تحديث</option>');
                statusSelect.append('<option value="1">يتطلب تحديث</option>');
                statusSelect.append('<option value="2">تعليق</option>');
            } else {
                statusSelect.append('<option value="">اختر الحالة</option>');
                statusSelect.append('<option value="0">التطبيق يعمل</option>');
                statusSelect.append('<option value="1">التطبيق معطل</option>');
            }
        });
    });
</script>

<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4>
                <i class="icon-versions mr-2"></i>
                <span class="font-weight-semibold">إصدارات التطبيق</span>
            </h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
        </div>

        <div class="header-elements d-none mb-3 mb-lg-0">
            <div class="d-flex justify-content-center">
                <button type="button" data-toggle="modal" data-target="#add_popup" class="btn btn-primary">
                    <i class="icon-plus2 mr-2"></i>
                    إضافة إصدار جديد
                </button>
            </div>
        </div>
    </div>
</div>

<div class="content pt-0">
    <div class="card">
        <div class="card-header">
            <h5 class="card-title">قائمة الإصدارات</h5>
        </div>
        <div class="card-body">
            <table id='empTable' class='table table-hover datatable-responsive'>
                <thead>
                    <tr>
                        <th>النوع</th>
                        <th>رقم النسخة</th>
                        <th>الحالة</th>
                        <th>رابط التحميل</th>
                        <th>تاريخ الإضافة</th>
                        <th style="width: 100px;">الإجراءات</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<div id="add_popup" class="modal fade" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h5 class="modal-title">
                    <i class="icon-plus2 mr-2"></i>
                    إضافة إصدار جديد
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" class="form-horizontal">
                <div class="modal-body">
                    <div class="form-group">
                        <label>نوع التطبيق</label>
                        <select name="type_version" class="form-control" required>
                            <option value="">اختر نوع التطبيق</option>
                            <option value="iOS">iOS</option>
                            <option value="Android">Android</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>رقم النسخة</label>
                        <input type="text" name="num_version" class="form-control" placeholder="مثال: 1.0.0" required>
                    </div>

                    <div class="form-group">
                        <label>رابط التحميل</label>
                        <div class="input-group">
                            <input type="url" name="download_url" class="form-control" placeholder="https://example.com/app.apk" required>
                            <div class="input-group-append">
                                <span class="input-group-text">
                                    <i class="icon-download"></i>
                                </span>
                            </div>
                        </div>
                        <small class="form-text text-muted">
                            أدخل رابط تحميل التطبيق (App Store لـ iOS أو رابط مباشر للـ APK لـ Android)
                        </small>
                    </div>

                    <div class="form-group">
                        <div class="custom-control custom-switch mb-2">
                            <input type="checkbox" class="custom-control-input" id="is_new" name="is_new" value="1">
                            <label class="custom-control-label" for="is_new">إصدار جديد</label>
                        </div>
                        <select name="status" class="form-control" required>
                            <option value="">اختر الحالة</option>
                            <option value="0">لا يتطلب تحديث</option>
                            <option value="1">يتطلب تحديث</option>
                            <option value="2">تعليق</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إلغاء</button>
                    <button type="submit" name="add" value="1" class="btn btn-primary">
                        <i class="icon-plus2 mr-1"></i>
                        إضافة
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="statusModal" tabindex="-1" role="dialog" aria-labelledby="statusModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="statusModalLabel">تغيير حالة الإصدار</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <div class="custom-control custom-switch mb-3">
                        <input type="checkbox" class="custom-control-input" id="edit_is_new" name="edit_is_new">
                        <label class="custom-control-label" for="edit_is_new">إصدار جديد</label>
                    </div>
                    <select id="newStatus" class="form-control">
                        <option value="0">لا يتطلب تحديث</option>
                        <option value="1">يتطلب تحديث</option>
                        <option value="2">تعليق</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" onclick="confirmStatusUpdate()">تأكيد</button>
            </div>
        </div>
    </div>
</div>

<script>
    var currentVersionId = null;
    var currentIsNew = false;

    function openStatusModal(id, isNew, status) {
        currentVersionId = id;
        currentIsNew = isNew;

        $('#edit_is_new').prop('checked', isNew);
        $('#newStatus').val(status);

        // Update status options based on is_new
        updateStatusOptions(isNew);

        $('#statusModal').modal('show');
    }

    function updateStatusOptions(isNew) {
        var statusSelect = $('#newStatus');
        statusSelect.empty();

        if (isNew) {
            statusSelect.append('<option value="0">لا يتطلب تحديث</option>');
            statusSelect.append('<option value="1">يتطلب تحديث</option>');
            statusSelect.append('<option value="2">تعليق</option>');
        } else {
            statusSelect.append('<option value="0">التطبيق يعمل</option>');
            statusSelect.append('<option value="1">التطبيق معطل</option>');
        }
    }

    $('#edit_is_new').change(function () {
        updateStatusOptions($(this).is(':checked'));
    });

    function confirmStatusUpdate() {
        var isNew = $('#edit_is_new').is(':checked');
        var newStatus = $('#newStatus').val();

        $.ajax({
            url: 'modules/ajax/update_version_status.php',
            type: 'POST',
            data: {
                id: currentVersionId,
                is_new: isNew,
                status: newStatus
            },
            success: function (response) {
                $('#statusModal').modal('hide');
                $('#empTable').DataTable().ajax.reload();
            },
            error: function (xhr, status, error) {
                console.error("Error: " + error);
                alert("فشل في تحديث الحالة");
            }
        });
    }
</script>

<!-- Edit URL Modal -->
<div class="modal fade" id="editUrlModal" tabindex="-1" role="dialog" aria-labelledby="editUrlModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editUrlModalLabel">تعديل رابط التحميل</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label>رابط التحميل</label>
                        <div class="input-group">
                            <input type="url" name="download_url" id="edit_download_url" class="form-control" placeholder="https://example.com/app.apk" required>
                            <div class="input-group-append">
                                <span class="input-group-text">
                                    <i class="icon-download"></i>
                                </span>
                            </div>
                        </div>
                        <small class="form-text text-muted">
                            أدخل رابط تحميل التطبيق (App Store لـ iOS أو رابط مباشر للـ APK لـ Android)
                        </small>
                    </div>
                    <input type="hidden" name="version_id" id="edit_version_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                    <button type="submit" name="update_url" class="btn btn-primary">تحديث</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openEditUrlModal(id, currentUrl) {
        $('#edit_version_id').val(id);
        $('#edit_download_url').val(currentUrl);
        $('#editUrlModal').modal('show');
    }
</script>

<!-- تبويب التفاصيل -->
<div class="tab-pane fade" id="details" role="tabpanel" aria-labelledby="details-tab">
    <div class="card">
        <div class="card-header">
            <i class="bi bi-list-check"></i> تفاصيل المنتج
        </div>
        <div class="card-body">
            <div id="detailsContainer">
                <?php

                if (isset($product['detailProduct']) && !empty($product['detailProduct'])) {
                    foreach ($product['detailProduct'] as $index => $detail) {
                        $detailObj = null;
                        $valueObj = null;


                        if (isset($detail['key'])) {
                            $detailId = $detail['key'] instanceof MongoDB\BSON\ObjectId ? $detail['key']->__toString() : (string) $detail['key'];
                            $detailObj = DetailProduct::getDetailProductByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($detailId)])[0];
                        }

                        if (isset($detail['value'])) {
                            $valueId = $detail['value'] instanceof MongoDB\BSON\ObjectId ? $detail['value']->__toString() : (string) $detail['value'];
                            $valueObj = DetailProductValues::getDetailProductValuesByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($valueId)])[0];
                        }


                        $detailName = isset($detailObj->name->AR) ? $detailObj->name->AR : 'غير معروف';
                        $valueName = isset($valueObj->name->AR) ? $valueObj->name->AR : 'غير معروف';
                        ?>
                        <div class="row mb-3 detail-row" data-detail-index="<?php echo $index; ?>">
                            <div class="col-md-5">
                                <label class="form-label">التفصيل</label>
                                <select class="form-select detail-key-select" name="details[<?php echo $index; ?>][key]" onchange="loadDetailValues(this, <?php echo $index; ?>)">
                                    <option value="">اختر تفصيل</option>
                                    <?php
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">القيمة</label>
                                <select class="form-select detail-value-select" name="details[<?php echo $index; ?>][value]">
                                    <option value="">اختر قيمة</option>
                                    <?php
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="button" class="btn btn-danger btn-sm" onclick="removeDetailField(this)">
                                    <i class="bi bi-trash"></i> حذف
                                </button>
                            </div>
                        </div>
                        <?php
                    }
                }
                ?>
            </div>

            <button type="button" class="btn btn-primary mt-3" onclick="addNewDetail()">
                <i class="bi bi-plus-lg"></i> إضافة تفصيل جديد
            </button>
        </div>
    </div>
</div>

<script>
    // تحديث الدوال الخاصة بالتفاصيل
function loadProductDetails() {
    var categoryId = '<?php echo isset($product['category']) ? $product['category'] : ""; ?>';
    if (!categoryId) return;

    fetch('./modules/ajax/products/ajax_product_details.php?categoryId=' + categoryId)
        .then(function (response) { return response.json(); })
        .then(function (data) {
            productDetails = data;
            prepareNewDetailTemplate();
            updateExistingDetails();
        })
        .catch(function (error) { console.error('Error fetching product details:', error); });
}

function updateExistingDetails() {
    $('.detail-row').each(function() {
        const row = $(this);
        const detailSelect = row.find('.detail-key-select');
        const valueSelect = row.find('.detail-value-select');
        const currentDetailId = detailSelect.val();
        const currentValueId = valueSelect.val();

        detailSelect.empty().append('<option value="">اختر تفصيل</option>');
        productDetails.forEach(detail => {
            const option = $('<option></option>')
                .val(detail._id.$oid)
                .text(detail.name.AR)
                .data('values', detail.values);
            
            if (detail._id.$oid === currentDetailId) {
                option.prop('selected', true);
            }
            
            detailSelect.append(option);
        });

        if (currentDetailId) {
            const selectedDetail = productDetails.find(d => d._id.$oid === currentDetailId);
            if (selectedDetail) {
                valueSelect.empty().append('<option value="">اختر قيمة</option>');
                selectedDetail.values.forEach(value => {
                    const option = $('<option></option>')
                        .val(value._id.$oid)
                        .text(value.name.AR);
                    
                    if (value._id.$oid === currentValueId) {
                        option.prop('selected', true);
                    }
                    
                    valueSelect.append(option);
                });
            }
        }

        detailSelect.select2({
            dir: "rtl",
            width: '100%'
        });
        valueSelect.select2({
            dir: "rtl",
            width: '100%'
        });
    });
}

$(document).ready(function() {
    loadProductDetails();
});

function loadDetailValues(selectElement, index) {
    const selectedOption = $(selectElement).find('option:selected');
    const values = selectedOption.data('values') || [];
    const valueSelect = $(selectElement).closest('.detail-row').find('.detail-value-select');

    valueSelect.empty().append('<option value="">اختر قيمة</option>');
    values.forEach(value => {
        valueSelect.append(
            $('<option></option>')
                .val(value._id.$oid)
                .text(value.name.AR)
        );
    });

    valueSelect.select2({
        dir: "rtl",
        width: '100%'
    });
}
</script>