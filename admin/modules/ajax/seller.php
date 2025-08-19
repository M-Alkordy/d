<?php

require_once realpath(__DIR__ . '/../../../models/Admin.php');
require_once realpath(__DIR__ . '/../../../models/Country.php');
require_once realpath(__DIR__ . '/../../../includes/MongoDBConnection.php');

$mongoDBConnection = new MongoDBConnection();

## Read value
$draw = $_POST['draw'];
$row = $_POST['start'];
$rowperpage = $_POST['length'];
$columnIndex = $_POST['order'][0]['column']; // Column index
$columnName = $_POST['columns'][$columnIndex]['data']; // Column name
$columnSortOrder = $_POST['order'][0]['dir']; // asc or desc
$searchValue = preg_quote($_POST['search']['value'], '/');

session_start();

$token = $_SESSION['token'];
$filterQuery = [];  // Initialize the filter query

// Fetch admin data using the token
$adminData = $mongoDBConnection->getAdminDataFromToken($token);
$admin = Admin::getAdminByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($adminData->id)]);
if (isset($admin->Country_sale_id)) {
    $filterQuery['country_sale_id'] = $admin->Country_sale_id;
}
if (isset($_POST['status']) && $_POST['status'] !== 'all' && $_POST['status'] !== '') {
    $filterQuery['status'] = (int)$_POST['status'];
}

// Add is_seen filter
if (isset($_POST['is_seen']) && $_POST['is_seen'] !== 'all' && $_POST['is_seen'] !== '') {
    $filterQuery['is_seen'] = (int)$_POST['is_seen'];
}

$level = ['is_basic' => 0];

$filterQuery = array_merge($filterQuery, $level);
if ($searchValue != "") {
    $searchQuery['$or'] = [
        ['name' => ['$regex' => $searchValue, '$options' => 'i']],
        ['phone' => ['$regex' => $searchValue, '$options' => 'i']],
        ['email' => ['$regex' => $searchValue, '$options' => 'i']]
    ];
    
    // Merge $searchQuery into $filterQuery
    if (isset($filterQuery['$or'])) {
        $filterQuery['$or'] = array_merge($filterQuery['$or'], $searchQuery['$or']);
    } else {
        $filterQuery['$or'] = $searchQuery['$or'];
    }
}

$records = count(Admin::getAdminArrayByCondition($mongoDBConnection, $filterQuery));
$filteredCount = count(Admin::getAdminArrayByCondition($mongoDBConnection, $filterQuery));

// Fetch the paginated and sorted records based on $filterQuery
$col = Admin::getAdminArrayByCondition(
    $mongoDBConnection, 
    $filterQuery, 
    $row, 
    $rowperpage, 
    $columnName, 
    $columnSortOrder
);

$dataForDatatable = array();
$result = array();
foreach ($col as $data) {

    $country = Country::getCountryByCondition($mongoDBConnection, ['_id' => $data['country_sale_id']]);
    $result['country'] = $country[0]['name']['AR'];

    $result['image'] = isset($data['image']) ? "<h3><img src='../images/" . htmlspecialchars($data['image'], ENT_QUOTES, 'UTF-8') . "' width='100' /></h3>" : "<h3>_______</h3>";

    $result['name'] = $data['name'];
    $result['email'] = $data['email'];
    $result['phone'] = $data['phone'];
    $result['commission_rate'] = isset($data['commission_rate']) ? $data['commission_rate'] : 'غير محدد';
    // $result['status'] = $data['status'] == 1 ? '<i class="icon-user-check"></i>' : '<i class="icon-user-block"></i>';
    $result['status'] = "
    <input type='checkbox' class='seller-status' data-id='" . $data['_id']->__toString() . "' " . ($data['status'] == 1 ? 'checked' : '') . ">";

    // Add is_seen field
    $is_seen_status = isset($data['is_seen']) ? $data['is_seen'] : 0; // Default to hidden if not set
    $result['is_seen'] = "
    <input type='checkbox' class='seller-visibility' data-id='" . $data['_id']->__toString() . "' " . ($is_seen_status == 1 ? 'checked' : '') . ">
    <span class='ml-2'>" . ($is_seen_status == 1 ? '<span class="text-success">مرئي</span>' : '<span class="text-muted">مخفي</span>') . "</span>";

    $delete_modal = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal_default' . $data['_id'] . '"><i class="icon-trash "></i>حذف</button>';
    $edit = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#edit_popup" data-id="' . $data['_id']->__toString() . '"><i class="icon-pencil7"></i>تعديل</button>
';
    $result['actions'] = '
    <td class="text-center">
        <div class="list-icons">
            <div class="dropdown">
                <a href="#" class="list-icons-item" data-toggle="dropdown">
                    <i class="icon-menu9"></i>
                </a>

                <div class="dropdown-menu dropdown-menu-right">
                    <a href="index.php?cmd=seller_profile&id=' . $data['_id'] . '" class="dropdown-item"><i class="icon-eye"></i> عرض البروفايل</a>
                    '. $edit . $delete_modal  . '
                </div>

                <div id="modal_default' . $data['_id'] . '" class="modal fade" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">تأكيد عملية الحذف</h5>
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                            </div>

                            <div class="modal-body">
                                <h6 class="font-weight-semibold">هل انت متأكد من عملية الحذف</h6>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                                <a href="index.php?cmd=' . $_POST["cmd"] . '&del=' . $data['_id'] . '" class="btn btn-primary">حذف</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="modal_status' . $data['_id'] . '" class="modal fade" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">تأكيد عملية ' . ($data['status'] === 1 ? 'الحظر' : 'إلغاء الحظر') . '</h5>
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                            </div>

                            <div class="modal-body">
                                <h6 class="font-weight-semibold">هل انت متأكد من عملية ' . ($data['status'] === 1 ? 'الحظر' : 'إلغاء الحظر') . '</h6>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                                <button type="button" class="btn btn-primary" onclick="confirmStatusUpdate(\'' . $data['_id'] . '\', ' . ($data['status'] === 1 ? 0 : 1) . ')">' . ($data['status'] === 1 ? 'حظر' : 'إلغاء الحظر') . '</button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </td>';

    $dataForDatatable[] = $result;
}

## Response
$response = array(
    "draw" => intval($draw),
    "iTotalRecords" => $records,
    "iTotalDisplayRecords" => $filteredCount,
    "aaData" => $dataForDatatable
);

echo json_encode($response);

?>
