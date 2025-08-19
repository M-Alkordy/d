<?php

require_once realpath(__DIR__ . '/../../../models/InfluencersPayment.php');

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
                'url': 'modules/ajax/Influencers/influencers_payments.php',
                'data': function (data) {
                    data.cmd = '<?php echo $_GET['cmd']; ?>';
                    data.status = 'rejected';

                }
            },
            'columns': [
                { data: 'name' },
                { data: 'status' },
                { data: 'amount' },
                { data: 'created_at' },
            ],
            'columnDefs': [
                {
                    'targets': [3], // actions column index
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
            <h4><i class="icon-cart icon"></i> <span class="font-weight-semibold">طلبات المسوقين</h4>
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
                    <th>اسم المسوق</th>
                    <th>حالة الطلب</th>
                    <th>الكمية</th>
                    <th>تاريخ الطلب</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
