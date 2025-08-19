<?php
require_once realpath(__DIR__ . '/../../../models/Order.php');

if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $Order = Order::getOrderByCondition($mongoDBConnection, $condition);
    foreach ($Order['products'] as $product) {
        // print_r($product);die;
        Product::deleteField($mongoDBConnection, ['_id' => $product['productId']], 'Order');
        Product::deleteField($mongoDBConnection, ['_id' => $product['productId']], 'OrderPrice');
    }
    Order::deleteOrder($mongoDBConnection, $condition, $id);
    print '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=2" />';
    die;
}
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
                    data.orderStatus = 'READY_FOR_SHIPPING';
                }
            },
            'columns': [
                { data: 'orderId' },
                { data: 'name' },
                { data: 'totalAmount' },
                { data: 'paymentStatus' },
                { data: 'orderStatus' },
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
            <h4><i class="icon-cart icon"></i> <span class="font-weight-semibold">الطلبات جاهزة للتوصيل</h4>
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