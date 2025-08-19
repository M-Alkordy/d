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
                    data.status = 'pending';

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
                    <option value="accepted">الموافقة</option>
                    <option value="rejected">الرفض</option>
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
            url: 'modules/ajax/Influencers/update_request_influencer_status.php',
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