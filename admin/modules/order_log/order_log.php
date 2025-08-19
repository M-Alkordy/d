<?php
require_once realpath(__DIR__ . '/../../../models/OrderLog.php');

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
                'url': 'modules/ajax/orders/order_log.php',
                'data': function (data) {
                    data.cmd = '<?php echo $_GET['cmd']; ?>';
                    data.status = '<?php echo isset($_GET["status"]) && $_GET["status"] !== "" ? $_GET["status"] : "all"; ?>';

                }
            },
            'columns': [
                { data: 'orderId' },
                { data: 'updatedBy' },
                { data: 'oldStatus' },
                { data: 'newStatus' },
                { data: 'timestamp' },
                { data: 'action' }
            ],
            'columnDefs': [
                {
                    'targets': [5], // actions column index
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

</script>


<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-basket icon"></i> <span class="font-weight-semibold">سجل الطلبات</span></h4>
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
                    <th>اسم المسؤول</th>
                    <th>الحالة القديمة</th>
                    <th>الحالة الجديدة</th>
                    <th>تاريخ</th>
                    <th>Actions</th>
                </tr>
            </thead>

        </table>

    </div>
</div>