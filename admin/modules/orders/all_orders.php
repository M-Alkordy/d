<?php
require_once realpath(__DIR__ . '/../../../models/Order.php');
require_once realpath(__DIR__ . '/../../../models/DeliveryMan.php');

if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $Order = Order::getOrderByCondition($mongoDBConnection, $condition);
    foreach ($Order['products'] as $product) {
        Product::deleteField($mongoDBConnection, ['_id' => $product['productId']], 'Order');
        Product::deleteField($mongoDBConnection, ['_id' => $product['productId']], 'OrderPrice');
    }
    Order::deleteOrder($mongoDBConnection, $condition, $id);
    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=2" />';
    die;
}


if (isset($_POST['delivery_man'])) {
    
    $id = $_POST['delivery_man'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    Order::addField($mongoDBConnection, $condition, 'delivery_man', new MongoDB\BSON\ObjectId($_POST['delivery_man_id']));
    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=2" />';
    die;
}
$deliveryMen = DeliveryMan::getDeliveryManByCondition($mongoDBConnection, []);
?>

<script>
    $(document).ready(function () {
        var table = $('#empTable').DataTable({
            autoWidth: false,
            dom: '<"datatable-header"fl><"datatable-scroll"t><"datatable-footer"ip>',
            language: {
                url: 'assets/js/main/ar.json'
            },
            'processing': true,
            'serverSide': true,
            'serverMethod': 'post',
            'ajax': {
                'url': 'modules/ajax/orders/orders.php',
                'data': function (data) {
                    data.cmd = '<?php echo $_GET['cmd']; ?>';
                    data.status = '<?php echo isset($_GET["status"]) && $_GET["status"] !== "" ? $_GET["status"] : "all"; ?>';

                }
            },
            'columns': [
                { data: 'orderId' },
                { data: 'name' },
                { data: 'totalAmount' },
                { data: 'paymentStatus' },
                { data: 'orderStatus' },
                // { data: 'deliveryMan' },
                { data: 'createdAt' },
                { data: 'actions' }
            ],
            'order': [[5, 'desc']],
            'columnDefs': [
                {
                    'targets': [6], // actions column index
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                },
                {
                    'targets': [0], // orderId column index
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                }
            ]
        });


    });

    function updateStatus(userId, newStatus) {
        $.ajax({
            url: 'modules/ajax/update_user_status.php',
            method: 'POST',
            data: {
                id: userId,
                status: newStatus
            },
            success: function (response) {
                $('#empTable').DataTable().ajax.reload();
            },
            error: function (xhr, status, error) {
                console.error("Error: " + error);
            }
        });
    }

    function confirmStatusUpdate(userId, newStatus) {
        $('#modal_status' + userId).modal('hide');
        updateStatus(userId, newStatus);
    }
</script>


<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-cart icon"></i> <span class="font-weight-semibold">جميع الطلبات</h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
        </div>

    </div>

</div>
<div class="content pt-0">
    <div class="card" style="padding: 10px;">

        <table id='empTable' class='display dataTable table datatable-basic table-bordered table-striped table-hover '
            style="width: 100%;">
            <thead>
                <tr>
                    <th>رقم الطلب</th>
                    <th>الاسم</th>
                    <th>السعر الكلي</th>
                    <th>حالة الدفع</th>
                    <th>حالة الطلب</th>
                    <!-- <th>رجل التوصيل</th> -->
                    <th>تاريخ الطلب</th>
                    <th>Actions</th>
                </tr>
            </thead>

        </table>

    </div>
</div>

<!-- Modal Structure -->
<div class="modal fade" id="statusModal" tabindex="-1" role="dialog" aria-labelledby="statusModalLabel"
    aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="statusModalLabel">تأكيد تغيير حالة الطلب</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>هل أنت متأكد أنك تريد تغيير حالة الطلب؟</p>
                <select id="newStatus" class="form-control">
                    <option value="" selected>اختر حالة</option>
                    <option value="pending">الطلبات الجديدة</option>
                    <option value="Preparing">طلبات قيد التجهيز او التعبئة</option>
                    <option value="confirmed">طلبات موافق عليها</option>
                    <option value="shipped">طلبات خارجة للتوصيل</option>
                    <option value="cancelled">طلبات مرتجعة</option>
                    <option value="delivered">طلبات تم تسليمها</option>
                    <option value="undelivered">طلبات لم تسلم</option>
                    <option value="paid">طلبات مدفوعة</option>
                    <option value="unpaid">طلبات لم تدفع</option>

                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-primary" onclick="confirmStatusUpdate()">تأكيد</button>
            </div>
        </div>
    </div>
</div>

<div id="delivery_man_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إضافة رجال توصيل</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="delivery_man_form" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <input type="hidden" name="delivery_man" id="delivery_man_id">
                <div class="modal-body">

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">رجال التوصيل</label>
                        <div class="col-sm-9">

                            <select name="delivery_man_id" class="form-control form-control-select2" data-fouc required>
                                <option value="">اختر رجل توصيل</option>
                                <?php
                                foreach ($deliveryMen as $deliveryMan) { ?>
                                    <option value="<?php echo $deliveryMan['_id']; ?>"><?php echo $deliveryMan['name']; ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                    <button type="submit" class="btn btn-primary">تعديل</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    var orderId; // To hold the current order ID being updated

    function openStatusModal(id, currentStatus) {
        orderId = id; // Store the current order ID
        $('#newStatus').val(currentStatus); // Set the current status as the selected value in dropdown
        $('#statusModal').modal('show'); // Show the modal
    }

    function confirmStatusUpdate() {
        var newStatus = $('#newStatus').val(); // Get the selected status

        // Send the AJAX request to update the status
        $.ajax({
            url: 'modules/ajax/orders/update_order_status.php',
            type: 'POST',
            data: {
                id: orderId,
                status: newStatus
            },
            success: function (response) {
                $('#statusModal').modal('hide'); // Hide the modal
                $('#empTable').DataTable().ajax.reload(); // Reload the table
            },
            error: function (xhr, status, error) {
                console.error("Error: " + error);
                alert("Failed to update status");
            }
        });
    }
</script>

<script>
    $(document).on('click', '.dropdown-item[data-target="#delivery_man_popup"]', function () {
        var id = $(this).data('id');
        $('#delivery_man_id').val(id);
    });
</script>