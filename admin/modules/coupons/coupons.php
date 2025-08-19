<?php
require_once '../models/Admin.php';
require_once '../models/User.php';
require_once '../models/Coupon.php';


if (isset($_POST['add'])) {
    try {
        $currentDateTime = date('Y-m-d H:i:s');
        $insert_arr = array(
            'code' => $_POST['code_coupon'],
            'discountPercentage' => $_POST['discountPercentage'],
            'isInternal' => 1,
            'status' => 1,
            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime,
        );

        if (Coupon::checkCouponExists($mongoDBConnection, $insert_arr['code'])) {
            throw new Exception("The coupon code already exists.");
        }

        Coupon::insertCoupon($mongoDBConnection, $insert_arr);

        print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        die;
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        die;
    }
}

if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    Coupon::deleteCoupon($mongoDBConnection, $condition);
    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=2" />';
    die;
}

if (isset($_POST['edit'])) {
    try {
        $id = $_POST['edit'];
        $update_arr = array(
            'code' => $_POST['code_coupon'],
            'discountPercentage' => $_POST['discountPercentage'],
        );

        $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
        Coupon::updateData($mongoDBConnection, $condition, $update_arr);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
        die;
    } catch (Exception $e) {
        error_log($e->getMessage()); // Log exception message
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}

?>
<script>
    $(document).ready(function () {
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
                'url': 'modules/ajax/coupons/coupons.php',
                'data': {
                    'cmd': '<?php echo $_GET['cmd']; ?>'
                }
            },
            'columns': [
                { data: 'code' },
                { data: 'discountPercentage' },
                { data: 'status' },
                { data: 'actions' },
            ],
            'columnDefs': [
                {
                    'targets': [3], // index of the actions column
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                },
                {
                    'targets': [1], // index of the actions column
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                }
            ]
        });

    });
    $(document).on('change', '.employee-status', function () {
        var id = $(this).data('id');
        var status = $(this).is(':checked') ? 1 : 0;
        $.ajax({
            url: 'modules/coupons/update_status.php',
            type: 'POST',
            data: {
                id: id,
                status: status
            },
            success: function (response) {
                console.log(response);
            },
            error: function (xhr, status, error) {
                console.error(error);
            }
        });
    });
</script>

<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-price-tag3 mr-2"></i> <span class="font-weight-semibold">كوبونات الخصم</span></h4>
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
                    <th>code</th>
                    <th>نسبة الخصم</th>
                    <th>الحالة</th>
                    <th>#</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
<div id="add_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إضافة Coupon</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <div class="modal-body">
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">عنوان ال Coupon</label>
                        <div class="col-sm-9">
                            <input type="text" name="title_coupon" id="title_coupon" required class="form-control"
                                placeholder="عنوان ال Coupon">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">Code Coupon</label>
                        <div class="col-sm-6">
                            <input type="text" name="code_coupon" id="code_coupon" required class="form-control"
                                placeholder="Enter coupon code">
                        </div>
                        <div class="col-sm-3">
                            <button type="button" id="generateCoupon" class="btn btn-secondary btn-block">Generate
                                Code</button>
                        </div>
                    </div>

                    <div id="offerPercentField" class="form-group row">
                        <label class="col-form-label col-sm-3">نسبة العرض</label>
                        <div class="col-sm-9 input-group">
                            <input type="number" class="form-control" name="discountPercentage" placeholder="نسبة العرض"
                                min="0" max="100" step="0.01">
                            <div class="input-group-append">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                        <button type="submit" name="add" value="1" class="btn btn-primary">إضافة</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<!-- <div id="edit_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">تعديل Coupon</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="edit_form" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <input type="hidden" name="edit" id="edit_id">
                <div class="modal-body">

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">عنوان ال Coupon</label>
                        <div class="col-sm-9">
                            <input type="text" name="title_coupon" id="edit_title_coupon" required class="form-control"
                                placeholder="عنوان ال Coupon">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">Code Coupon</label>
                        <div class="col-sm-6">
                            <input type="text" name="code_coupon" id="edit_code_coupon" required class="form-control"
                                placeholder="Enter coupon code">
                        </div>
                        <div class="col-sm-3">
                            <button type="button" id="edit_generateCoupon" class="btn btn-secondary btn-block">Generate
                                Code</button>
                        </div>
                    </div>

                    <div id="edit_offerPercentField" class="form-group row">
                        <label class="col-form-label col-sm-3">نسبة العرض</label>
                        <div class="col-sm-9 input-group">
                            <input type="number" class="form-control" name="discountPercentage" id="edit_discountPercentage"
                                placeholder="نسبة العرض" min="0" max="100" step="0.01">
                            <div class="input-group-append">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                    </div>



                    <div class="modal-footer">
                        <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                        <button type="submit" class="btn btn-primary">تعديل</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div> -->

<script>
    document.getElementById('generateCoupon').addEventListener('click', function () {
        var couponInput = document.getElementById('code_coupon');
        couponInput.value = generateUniqueCoupon();
    });

    function generateUniqueCoupon() {
        var titleInput = document.getElementById('title_coupon').value.trim();
        if (titleInput) {
            return 'COUPON-' + titleInput.replace(/\s+/g, '-').toUpperCase() + '-' + Math.random().toString(36).substr(2, 5).toUpperCase();
        } else {
            return 'COUPON-' + Math.random().toString(36).substr(2, 9).toUpperCase();
        }
    }

    $('#edit_popup').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var id = button.data('id');
        var modal = $(this);
        modal.find('#edit_id').val(id);
        $.ajax({
            url: 'modules/ajax/coupons/get_coupon_data.php',
            method: 'GET',
            data: { id: id },
            success: function (response) {
                var data = JSON.parse(response);
                // modal.find('#edit_title_coupon').val(data.get_coupon_data);
                modal.find('#edit_code_coupon').val(data.code);
                modal.find('#edit_discountPercentage').val(data.discountPercentage);

             
            },
            error: function (xhr, status, error) {
                console.error("Error: " + error);
            }
        });
    });
</script>