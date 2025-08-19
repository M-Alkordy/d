<?php
require_once realpath(__DIR__ . '/../../../models/User.php');


$time = time();

if (isset($_POST['edit'])) {
    $id = $_POST['edit'];
    $update_arr = array(
        'name_ar' => $_POST['name_ar'],
        'name_en' => $_POST['name_en'],
    );
    if (!empty($_FILES['image']['name'])) {
        $img = upload_images('image', '../images/brands/', $time . rand(0, 9) . '_main');
        $update_arr['image'] = $img;
    }
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $update_obj = (object) $update_arr;
    $update = Brand::updateData($mongoDBConnection, $condition, $update_obj);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=1" />';
    die;
}

if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    User::deleteUser($mongoDBConnection, $condition);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=2" />';
    die;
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
                'url': 'modules/ajax/users.php',
                'data': function (data) {
                    data.cmd = '<?php echo $_GET['cmd']; ?>';
                    data.status = '<?php echo isset($_GET["status"]) && $_GET["status"] !== "" ? $_GET["status"] : "all"; ?>';
                }
            },
            'columns': [
                { data: 'name' },
                { data: 'email' },
                {
                    data: 'phone',
                    render: function (data, type, row) {
                        return '<span style="direction: ltr; display: inline-block;">' + data + '</span>';
                    }
                }, { data: 'country' },
                { data: 'is_influencer' },
                { data: 'coupon' },
                { data: 'status' },
                { data: 'actions' }
            ],
            'columnDefs': [
                {
                    'targets': [7], // index of the actions column
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                },
                {
                    'targets': [0], // index of the actions column
                    'searchable': false,
                    'orderable': true,
                    'className': 'dt-body-center'
                }   
            ]
        });
    });

    function updateStatus(userId, newStatus) {
        // Get the current page number and ordering
        var table = $('#empTable').DataTable();
        var currentPage = table.page();
        var currentOrder = table.order();

        $.ajax({
            url: 'modules/ajax/update_user_status.php',
            method: 'POST',
            data: {
                id: userId,
                status: newStatus
            },
            success: function (response) {
                // Reload the data and maintain the current page and order
                table.ajax.reload(null, false);
                table.page(currentPage).order(currentOrder).draw(false);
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
            <h4><i class="icon-user-plus mr-2"></i> <span class="font-weight-semibold">المشتركون</span></h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
        </div>
        <div class="header-elements d-none mb-3 mb-lg-0">
            <div class="d-flex justify-content-center">
                <a href="index.php?cmd=users&status=0" class="btn btn-link btn-float text-body">
                    <i class="icon-user-block"></i>
                    <span <?php if (isset($_GET['status']) && $_GET['status'] == '0')
                        echo 'style="color: red;"'; ?>>
                        محظورون
                    </span>
                </a>
                <a href="index.php?cmd=users&status=1" class="btn btn-link btn-float text-body">
                    <i class="icon-user-check"></i>
                    <span <?php if (isset($_GET['status']) && $_GET['status'] == '1')
                        echo 'style="color: red;"'; ?>>
                        فعالون
                    </span>
                </a>

                <a href="index.php?cmd=users&status=all" class="btn btn-link btn-float text-body">
                    <i class="icon-users"></i>
                    <span <?php if (!isset($_GET['status']) || $_GET['status'] == 'all')
                        echo 'style="color: red;"'; ?>>
                        الكل
                    </span>
                </a>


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
                    <th>الاسم</th>
                    <th>البريد الالكتروني</th>
                    <th>الرقم</th>
                    <th>البلد</th>
                    <th>مسوق</th>
                    <th>كوبون المسوق</th>
                    <th>الحالة</th>
                    <th>Actions</th>
                </tr>
            </thead>

        </table>

    </div>
</div>