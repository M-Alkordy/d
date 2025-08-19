<?php
require_once realpath(__DIR__ . '/../../../models/User.php');
require_once realpath(__DIR__ . '/../../../models/Coupon.php');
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

// Search 
$searchQuery = [];
if ($searchValue != "") {
    $searchQuery['$or'] = [
        ['name' => ['$regex' => $searchValue, '$options' => 'i']],
        ['phone' => ['$regex' => $searchValue, '$options' => 'i']],
        ['email' => ['$regex' => $searchValue, '$options' => 'i']]
    ];
}
// setcookie('status', $_POST['status']);
if (isset($_POST['status']) && $_POST['status'] != 'all') {
    $status = (int) $_POST['status'];
    $searchQuery['status'] = $status;
}


$records = count(User::getUserByCondition($mongoDBConnection, []));
$filteredCount = count(User::getUserByCondition($mongoDBConnection, $searchQuery));

## Fetch records
$col = User::getUserByCondition($mongoDBConnection, $searchQuery, $row, $rowperpage, $columnName, $columnSortOrder);
$dataForDatatable = array();
$result = array();
foreach ($col as $data) {

    $result['name'] = $data['name'];
    $result['email'] = $data['email'];
        // Check for country field with different possible names
    $countryId = null;
    if (isset($data['Country_sale_id'])) {
        $countryId = $data['Country_sale_id'];
    } elseif (isset($data['country_sale_id'])) {
        $countryId = $data['country_sale_id'];
    }
    
    if ($countryId) {
        // Handle MongoDB ObjectId format
        if (is_array($countryId) && isset($countryId['$oid'])) {
            $countryId = new MongoDB\BSON\ObjectId($countryId['$oid']);
        } elseif (is_string($countryId)) {
            $countryId = new MongoDB\BSON\ObjectId($countryId);
        }
        
        $country = Country::getCountryArrayByCondition($mongoDBConnection, ['_id' => $countryId]);
        $result['country'] = isset($country[0]) ? $country[0]['name']['AR'] : '-----';
    } else {
        $result['country'] = '-----';
    }

    $result['phone'] = $data['phone'];
    if (isset($data['isInfluencer']) && $data['isInfluencer'] == 1) {
        $result['is_influencer'] = 'نعم';
        if (isset($data['influencerCoupon'])) {
            $influencerCoupon = Coupon::getCouponArrayByCondition($mongoDBConnection, ['_id' => $data['influencerCoupon']]);
        }

        $result['coupon'] = isset($influencerCoupon[0]) ? $influencerCoupon[0]['code'] : '-----';
    } else {
        $result['is_influencer'] = 'لا';
        $result['coupon'] = '-----';
    }

    $result['status'] = $data['status'] == 1 ? 'فعال' : 'محظور';

    // Create buttons for delete, edit, and status update
    $delete_modal = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal_default' . $data['_id'] . '"><i class="icon-trash "></i>حذف</button>';
    $statusButton = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal_status' . $data['_id'] . '">' . ($data['status'] === 1 ? '<i class="icon-user-minus"></i> حظر' : '<i class="icon-user-check"></i> إلغاء الحظر') . '</button>';

    $result['actions'] = '
    <td class="text-center">
        <div class="list-icons">
            <div class="dropdown">
                <a href="#" class="list-icons-item" data-toggle="dropdown">
                    <i class="icon-menu9"></i>
                </a>

                <div class="dropdown-menu dropdown-menu-right">
                    ' . $delete_modal . $statusButton . '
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