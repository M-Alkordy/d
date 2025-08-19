<?php

require_once realpath(__DIR__ . '/../../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../../models/Country.php');
require_once realpath(__DIR__ . '/../../../../models/Admin.php');

require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
$mongoDBConnection = new MongoDBConnection();

## Read value
$draw = $_POST['draw'];
$row = $_POST['start'];
$rowperpage = $_POST['length'];
$columnIndex = $_POST['order'][0]['column']; // Column index
$columnName = $_POST['columns'][$columnIndex]['data']; // Column name
$columnSortOrder = $_POST['order'][0]['dir']; // asc or desc
$searchValue = ($_POST['search']['value']); // Search value

$sortColumn = 'created_at';
$columnSortOrder = 'asc';

$level = [];
$searchQuery = [];
if (!empty($searchValue)) {
    if (is_numeric($searchValue)) {
        $searchQuery['$or'] = [
            ['product_number' => (int)$searchValue], 
            ['name.AR' => ['$regex' => $searchValue, '$options' => 'i']],
            ['name.EN' => ['$regex' => $searchValue, '$options' => 'i']]
        ];
    } else {
        $searchQuery['$or'] = [
            ['name.AR' => ['$regex' => $searchValue, '$options' => 'i']],
            ['name.EN' => ['$regex' => $searchValue, '$options' => 'i']]
        ];
    }
}

// Add category filter
if (!empty($_POST['category'])) {
    $categoryId = new MongoDB\BSON\ObjectId($_POST['category']);
    $searchQuery['category'] = $categoryId;
}
// Add brand filter
if (!empty($_POST['brand'])) {
    $brandId = new MongoDB\BSON\ObjectId($_POST['brand']);
    $searchQuery['brand'] = $brandId;
}
// Add seller filter (only for non-basic admins)
if (!empty($_POST['seller']) && $admin->is_basic != 0) {
    $sellerId = new MongoDB\BSON\ObjectId($_POST['seller']);
    $searchQuery['owner'] = $sellerId;
}

$sortColumn = isset($columnMapping[$columnName]) ? $columnMapping[$columnName] : '_id';
$columnSortOrder = isset($_POST['order'][0]['dir']) ? $_POST['order'][0]['dir'] : 'asc';

session_start();

$token = $_SESSION['token'];
$adminData = $mongoDBConnection->getAdminDataFromToken($token);
$admin = Admin::getAdminByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($adminData->id)]);


if($admin->is_basic == 0 && isset($admin->is_basic)){
    $level['owner'] = new MongoDB\BSON\ObjectId($adminData->id);
}


// Combine filters
$filterQuery = array_merge($level, $searchQuery);

$records = count(Product::getProductByCondition($mongoDBConnection, $filterQuery));
$filteredCount = count(Product::getProductByCondition($mongoDBConnection, $filterQuery));

## Fetch records
$col = Product::getProductByCondition($mongoDBConnection, $filterQuery, $row, $rowperpage, $sortColumn, $columnSortOrder);
$dataForDatatable = array();
$result = array();
foreach ($col as $data) {
    // Check if admin is basic (limited permissions)
    $isBasicAdmin = ($admin->is_basic == 0 && isset($admin->is_basic));
    
    // Determine status text based on status value
    $statusText = '';
    switch ($data['status']) {
        case 0:
            $statusText = '<span class="badge badge-secondary">غير نشط</span>';
            break;
        case 1:
            $statusText = '<span class="badge badge-success">نشط</span>';
            break;
        case 2:
            $statusText = '<span class="badge badge-warning">قيد الانتظار</span>';
            break;
        case 3:
            $statusText = '<span class="badge badge-danger">مرفوض</span>';
            break;
        default:
            $statusText = '<span class="badge badge-secondary">غير محدد</span>';
    }

    $result['main_image'] = "
    <h3> 
        <a href='index.php?cmd=product&id=" . $data['_id']->__toString() . "'><img src='../images/" . $data['main_image'] . "' style='width: 100px; height: 100px; object-fit: contain;' /></a>
    </h3>";

    // For basic admin, show status as text only (no checkbox)
    if ($isBasicAdmin) {
        $result['status'] = $statusText;
    } else {
        // For regular admin, show checkbox for status editing
        $result['status'] = "
        <input type='checkbox' class='status' data-id='" . $data['_id']->__toString() . "' " . ($data['status'] == 1 ? 'checked' : '') . ">";
    }
    
    // Define action buttons based on admin type
    $edit = '<a href="index.php?cmd=product&id=' . $data['_id']->__toString() . '" class="dropdown-item"><i class="icon-pencil7"></i> تعديل</a>';
    $editCategory = '<button type="button" class="dropdown-item edit-category-btn" data-id="' . $data['_id']->__toString() . '"><i class="icon-list"></i> تعديل الفئة</button>';
    
    if ($isBasicAdmin) {
        // Basic admin can only view and edit, no status changes or delete
        $dropdownContent = $edit . $editCategory;
    } else {
        // Regular admin has full permissions
        $suspend = '<a href="index.php?cmd=' . $_POST["cmd"] . '&suspend=' . $data['_id']->__toString() . '" class="dropdown-item"><i class="icon-eye-blocked2"></i> غير نشط</a>';
        $activate = '<a href="index.php?cmd=' . $_POST["cmd"] . '&active=' . $data['_id']->__toString() . '" class="dropdown-item"><i class="icon-eye2"></i> نشط</a>';
        $delete_modal = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal_default' . $data['_id']->__toString() . '"><i class="icon-trash"></i> حذف</button>';
        $dropdownContent = $edit . $editCategory . $suspend . $activate . $delete_modal;
    }


    $result['actions'] = '
    <td class="text-center">
        <div class="list-icons">
            <div class="dropdown">
                <a href="#" class="list-icons-item" data-toggle="dropdown">
                    <i class="icon-menu9"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-right">
                    ' . $dropdownContent . '
                </div>
                <div id="modal_default' . $data['_id']->__toString() . '" class="modal fade" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">تأكيد الحذف</h5>
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                            </div>

                            <div class="modal-body">
                                <h6 class="font-weight-semibold">هل انت متأكد من عملية الحذف</h6>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                                <a href="index.php?cmd=' . $_POST["cmd"] . '&del=' . $data['_id']->__toString() . '" class="btn btn-primary">حذف</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </td>';

    $result['nameAr'] = $data['name']['AR'];
    $result['nameEn'] = $data['name']['EN'];
    $result['createdAt'] = isset($data['createdAt']) ? $data['createdAt'] : date('Y-m-d H:i:s');
    if (isset($data['variants'][0]['offerPrice'])) {
        $finalPrice = $data['variants'][0]['offerPrice'];
    } elseif (isset($data['discount'])) {
        $discount = $data['discount'];
        $originalPrice = $data['variants'][0]['price'];
        if ($discount['type'] === 'percent') {
            $discountedPrice = $originalPrice - ($originalPrice * ($discount['value'] / 100));
        } elseif ($discount['type'] === 'value') {
            $discountedPrice = $originalPrice - $discount['value'];
        } else {
            $discountedPrice = $originalPrice;
        }
        $finalPrice = $discountedPrice;
    } else {
        $finalPrice = $data['variants'][0]['price'];
    }
    
    $result['price'] = [
        'original' => $data['variants'][0]['price'],
        'final' => $finalPrice
    ];
    
    $result['product_number'] = isset($data['product_number']) ? $data['product_number'] : '--';
    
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