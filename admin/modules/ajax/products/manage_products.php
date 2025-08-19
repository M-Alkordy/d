<?php
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
require_once realpath(__DIR__ . '/../../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../enum/ProductStatusEnum.php');
require_once realpath(__DIR__ . '/../../../../models/Admin.php');

$mongoDBConnection = new MongoDBConnection();

$draw = $_POST['draw'];
$row = $_POST['start'];
$rowperpage = $_POST['length'];
$columnIndex = $_POST['order'][0]['column'];
$columnName = $_POST['columns'][$columnIndex]['data'];
$columnSortOrder = $_POST['order'][0]['dir'];
$searchValue = ($_POST['search']['value']);

$sortColumn = 'updated_at';
$columnSortOrder = 'asc';
$sortColumn = isset($columnMapping[$columnName]) ? $columnMapping[$columnName] : '_id';
$columnSortOrder = isset($_POST['order'][0]['dir']) ? $_POST['order'][0]['dir'] : 'asc';

$filterQuery = ['status' => ['$nin' => [ProductStatusEnum::ACTIVE->value, ProductStatusEnum::INACTIVE->value]]];

// Check admin type for filtering
$is_basic = isset($_POST['is_basic']) ? (int)$_POST['is_basic'] : 1;
$admin_id = isset($_POST['admin_id']) ? $_POST['admin_id'] : '';

// For basic admin (is_basic = 0), show only their own products
if ($is_basic == 0 && !empty($admin_id)) {
    // Check if owner is direct ObjectId or nested object
    $filterQuery['$or'] = [
        ['owner._id' => new MongoDB\BSON\ObjectId($admin_id)],
        ['owner' => new MongoDB\BSON\ObjectId($admin_id)]
    ];
}

if (!empty($_POST['category']) && $_POST['category'] !== '') {
    $categoryId = new MongoDB\BSON\ObjectId($_POST['category']);
    $filterQuery['category.categoryId'] = $categoryId;
}

if (isset($_POST['status']) && $_POST['status'] !== '') {
    $filterQuery['status'] = (int) $_POST['status'];
}

// Seller filter only for non-basic admins
if ($is_basic != 0 && isset($_POST['seller']) && !empty($_POST['seller'])) {
    $filterQuery['owner._id'] = new MongoDB\BSON\ObjectId($_POST['seller']);
}


$searchQuery = [];
if (!empty($searchValue)) {
    $searchQuery['$or'] = [
        ['name.AR' => ['$regex' => $searchValue, '$options' => 'i']],
        ['name.EN' => ['$regex' => $searchValue, '$options' => 'i']],
        ['product_number' => ['$regex' => $searchValue, '$options' => 'i']]
    ];
}

if (!empty($searchQuery)) {
    $filterQuery['$and'][] = $searchQuery;
}

$records = count(Product::getProductByCondition($mongoDBConnection, $filterQuery));
$filteredCount = count(Product::getProductByCondition($mongoDBConnection, $filterQuery));
$col = Product::getProductByCondition($mongoDBConnection, $filterQuery, $row, $rowperpage, $columnName, $columnSortOrder);

$dataForDatatable = [];
foreach ($col as $data) {
    $result = [];
    $result['main_image'] = "
    <h3> 
        <a href='index.php?cmd=product&id=" . $data['_id']->__toString() . "'><img src='../images/" . $data['main_image'] . "' width='100' /></a>
    </h3>";

    // Handle price with discount logic
    $originalPrice = $data['variants'][0]['price'];
    
    if (isset($data['discount']) && !empty($data['discount'])) {
        $discount = $data['discount'];
        $discountedPrice = $originalPrice;
        $discountAmount = 0;
        
        if ($discount['type'] == 'percent') {
            $discountAmount = ($originalPrice * $discount['value']) / 100;
            $discountedPrice = $originalPrice - $discountAmount;
            $discountText = '-' . $discount['value'] . '%';
            $discountTooltip = 'خصم ' . $discount['value'] . '% - توفير ' . number_format($discountAmount, 0) . ' ل.س';
        } elseif ($discount['type'] == 'fixed') {
            $discountAmount = $discount['value'];
            $discountedPrice = $originalPrice - $discountAmount;
            $discountText = '-' . number_format($discount['value'], 0) . ' ل.س';
            $discountTooltip = 'خصم ثابت ' . number_format($discount['value'], 0) . ' ل.س';
        }
        
        // Make sure discounted price is not negative
        $discountedPrice = max(0, $discountedPrice);
        
        $result['price'] = '
            <div class="price-container">
                <div class="original-price text-muted" style="text-decoration: line-through; font-size: 0.9rem;">
                    ' . number_format($originalPrice, 0) . ' ل.س
                </div>
                <div class="discounted-price text-success fw-bold">
                    ' . number_format($discountedPrice, 0) . ' ل.س
                </div>
                <div class="discount-info mt-1">
                    <small class="text-muted">وفر ' . number_format($discountAmount, 0) . ' ل.س</small>
                </div>
                <div class="discount-badge">
                    <span class="badge bg-danger text-white" 
                          style="font-size: 0.7rem;" 
                          title="' . $discountTooltip . '"
                          data-bs-toggle="tooltip" 
                          data-bs-placement="top">
                        ' . $discountText . '
                    </span>
                </div>
            </div>
        ';
    } else {
        $result['price'] = '
            <div class="price-container">
                <div class="current-price fw-bold text-primary">
                    ' . number_format($originalPrice, 0) . ' ل.س
                </div>
                <div class="no-discount mt-1">
                    <small class="text-muted">السعر الأصلي</small>
                </div>
            </div>
        ';
    }

    $result['product_number'] = $data['product_number'];
    $owner = Admin::getAdminArrayByCondition($mongoDBConnection, ['_id' => $data['owner']]);
    if (count($owner) > 0) {
        $result['owner_name'] = $owner[0]['name'];
    } else {
        $result['owner_name'] = 'غير معروف';
    }

    $result['nameAr'] = $data['name']['AR'];
    $result['nameEn'] = $data['name']['EN'];

    // Status display
    if ($data['status'] == 2) { // PENDING
        $result['status'] = '<span class="badge badge-warning">قيد الانتظار</span>';
    } elseif ($data['status'] == 1) { // ACTIVE
        $result['status'] = '<span class="badge badge-success">مقبول</span>';
    } elseif ($data['status'] == 3) { // REJECTED
        $result['status'] = '<span class="badge badge-danger" title="' . htmlspecialchars($data['rejection_reason'] ?? '') . '">مرفوض</span>';
    } else {
        $result['status'] = '<span class="badge badge-secondary">غير محدد</span>';
    }

    if ($_POST['is_basic'] == 1) {
        // Only show approve/reject buttons for pending products
        if ($data['status'] == 2) { // PENDING
            $result['actions'] = '
            <div class="text-center">
                <div class="btn-group" role="group" aria-label="Product Actions">
                    <button type="button" class="btn btn-sm btn-success me-1" onclick="confirmApprove(\'' . $data['_id']->__toString() . '\')" title="قبول المنتج">
                        <i class="icon-check2"></i> قبول
                    </button>
                    
                    <button type="button" class="btn btn-sm btn-danger" onclick="confirmReject(\'' . $data['_id']->__toString() . '\')" title="رفض المنتج">
                        <i class="icon-cross2"></i> رفض
                    </button>
                </div>
            </div>
            ';
        } else {
            $result['actions'] = '<span class="text-muted">تم المعالجة</span>';
        }
    } else {
        if ($data['status'] == 2) { // PENDING
            $result['actions'] = '<span class="badge badge-warning">قيد الانتظار</span>';
        } elseif ($data['status'] == 3) { // REJECTED
            $result['actions'] = '<span class="badge badge-danger" title="' . htmlspecialchars($data['rejection_reason'] ?? '') . '">مرفوض</span>';
        } else {
            $result['actions'] = '<span class="badge badge-success">مقبول</span>';
        }
    }

    $dataForDatatable[] = $result;
}

$response = [
    "draw" => intval($draw),
    "iTotalRecords" => $records,
    "iTotalDisplayRecords" => $filteredCount,
    "aaData" => $dataForDatatable
];

echo json_encode($response);
?>