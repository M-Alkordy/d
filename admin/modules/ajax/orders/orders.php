<?php

require_once realpath(__DIR__ . '/../../../../models/Order.php');
require_once realpath(__DIR__ . '/../../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../../models/User.php');
require_once realpath(__DIR__ . '/../../../../models/DeliveryMan.php');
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
if (!empty($_POST['orderStatus'])) {
    $orderStatus = $_POST['orderStatus'];
    $searchQuery['orderStatus'] = $orderStatus;
}

if (!empty($_POST['paymentStatus'])) {
    $paymentStatus = $_POST['paymentStatus'];
    $searchQuery['paymentStatus'] = $paymentStatus;
}

if (!empty($searchValue)) {
    $searchQuery['$or'] = [
        ['products.name.AR' => ['$regex' => $searchValue, '$options' => 'i']],
        ['products.name.EN' => ['$regex' => $searchValue, '$options' => 'i']],
        ['name.AR' => ['$regex' => $searchValue, '$options' => 'i']],
        ['name.EN' => ['$regex' => $searchValue, '$options' => 'i']],
        ['orderNumber' => ['$regex' => $searchValue, '$options' => 'i']],
    ];
}

$startDate = $_POST['startDate'] ?? null;
$endDate = $_POST['endDate'] ?? null;

if (!empty($startDate) && !empty($endDate)) {
    $searchQuery['createdAt'] = [
        '$gte' => new MongoDB\BSON\UTCDateTime((new DateTime($startDate))->getTimestamp() * 1000),
        '$lte' => new MongoDB\BSON\UTCDateTime((new DateTime($endDate))->getTimestamp() * 1000)
    ];
} elseif (!empty($startDate)) {
    $searchQuery['createdAt'] = [
        '$gte' => new MongoDB\BSON\UTCDateTime((new DateTime($startDate))->getTimestamp() * 1000)
    ];
} elseif (!empty($endDate)) {
    $searchQuery['createdAt'] = [
        '$lte' => new MongoDB\BSON\UTCDateTime((new DateTime($endDate))->getTimestamp() * 1000)
    ];
}
$sortColumn = isset($columnMapping[$columnName]) ? $columnMapping[$columnName] : '_id';
$columnSortOrder = isset($_POST['order'][0]['dir']) ? $_POST['order'][0]['dir'] : 'asc';

// Combine any additional filters with the search query
$filterQuery = array_merge($level, $searchQuery);

$sortColumn = isset($columnMapping[$columnName]) ? $columnMapping[$columnName] : '_id';
$columnSortOrder = isset($_POST['order'][0]['dir']) ? $_POST['order'][0]['dir'] : 'asc';


$records = count(Order::getOrderByCondition($mongoDBConnection, $filterQuery));
$filteredCount = count(Order::getOrderByCondition($mongoDBConnection, $filterQuery));

## Fetch records
$col = Order::getOrderByCondition($mongoDBConnection, $filterQuery, $row, $rowperpage, $sortColumn, $columnSortOrder);
$dataForDatatable = array();

foreach ($col as $data) {
    $result = array();
    
    // 1. تصحيح معالجة معرف المستخدم
    $userId = $data['user'];
    if ($userId instanceof MongoDB\BSON\ObjectId) {
        $userId = $userId;
    } elseif (isset($userId['$oid'])) {
        $userId = new MongoDB\BSON\ObjectId($userId['$oid']);
    }
    
    $user = User::getUserByCondition($mongoDBConnection, ['_id' => $userId]);
    $result['name'] = isset($user[0]) ? htmlspecialchars($user[0]['name'], ENT_QUOTES, 'UTF-8') : 'Unknown';

    $result['orderId'] = isset($data['orderNumber']) ? htmlspecialchars($data['orderNumber']) : $data['_id']->__toString();

    $shippingHtml = '<h6>معلومات الشحن</h6>';
    if (isset($data['shippingAddress']) && is_array($data['shippingAddress'])) {
        $address = $data['shippingAddress'];
        $shippingHtml .= '<div class="shipping-details">';
        
        $fields = [
            'name' => 'الاسم',
            'address' => 'العنوان',
            'city' => 'المدينة',
            'state' => 'المنطقة',
            'country' => 'الدولة'
        ];
        
        foreach ($fields as $field => $label) {
            if (isset($address[$field]) && !$address[$field] instanceof MongoDB\BSON\ObjectId) {
                $shippingHtml .= '<p><strong>' . $label . ':</strong> ' . 
                                htmlspecialchars((string)$address[$field], ENT_QUOTES, 'UTF-8') . 
                                '</p>';
            }
        }

        if (isset($address['coordinates']) && is_array($address['coordinates'])) {
            if (isset($address['coordinates']['lat']) && isset($address['coordinates']['lng'])) {
                $shippingHtml .= '<p><strong>الموقع:</strong> <a href="https://maps.google.com/?q=' . 
                                htmlspecialchars($address['coordinates']['lat'], ENT_QUOTES, 'UTF-8') . ',' . 
                                htmlspecialchars($address['coordinates']['lng'], ENT_QUOTES, 'UTF-8') . 
                                '" target="_blank">عرض على الخريطة</a></p>';
            }
        }
        
        $shippingHtml .= '</div>';
    } else {
        $shippingHtml .= '<p>لا توجد معلومات شحن متاحة.</p>';
    }
    $result['shippingAddress'] = $shippingHtml;

    $productsHtml = '<div class="order-products">';
    if (!empty($data['products'])) {
        foreach ($data['products'] as $product) {
            $productId = $product['productId'];
            if ($productId instanceof MongoDB\BSON\ObjectId) {
                $productId = $productId;
            } elseif (isset($productId['$oid'])) {
                $productId = new MongoDB\BSON\ObjectId($productId['$oid']);
            }
            
            $productInfo = Product::getProductByCondition($mongoDBConnection, ['_id' => $productId]);
            if (!empty($productInfo)) {
                $productsHtml .= '<div class="product-item">';
                $productsHtml .= '<p><strong>المنتج:</strong> ' . htmlspecialchars($productInfo[0]['name']['AR'] ?? 'Unknown', ENT_QUOTES, 'UTF-8') . '</p>';
                $productsHtml .= '<p><strong>الكمية:</strong> ' . htmlspecialchars($product['quantity'], ENT_QUOTES, 'UTF-8') . '</p>';
                $productsHtml .= '<p><strong>السعر:</strong> ' . number_format($product['price'], 2) . '</p>';
                $productsHtml .= '</div>';
            }
        }
    }
    $productsHtml .= '</div>';
    $result['products'] = $productsHtml;

    $result['totalAmount'] = number_format($data['totalAmount'], 2);

    $paymentStatusClass = match($data['paymentStatus']) {
        'pending' => 'bg-warning text-dark',
        'paid' => 'bg-success text-white',
        'failed' => 'bg-danger text-white',
        default => 'bg-secondary text-white'
    };
    $paymentIcon = match($data['paymentStatus']) {
        'pending' => '<i class="fas fa-spinner fa-spin"></i>',
        'paid' => '<i class="fas fa-check-circle"></i>',
        'failed' => '<i class="fas fa-times-circle"></i>',
        default => '<i class="fas fa-question-circle"></i>'
    };
    $result['paymentStatus'] = sprintf(
        '<span class="badge %s d-flex align-items-center">%s <span class="ms-2">%s</span></span>',
        $paymentStatusClass,
        $paymentIcon,
        htmlspecialchars($data['paymentStatus'])
    );

    $orderStatusClass = match($data['orderStatus']) {
        'pending' => 'btn-warning',
        'confirmed' => 'btn-info',
        'shipped' => 'btn-primary',
        'cancelled' => 'btn-danger',
        'delivered' => 'btn-success',
        'undelivered' => 'btn-secondary',
        default => 'btn-secondary'
    };
    $result['orderStatus'] = sprintf(
        '<button class="btn %s" onclick="openStatusModal(\'%s\', \'%s\')">%s</button>',
        $orderStatusClass,
        $data['_id'],
        htmlspecialchars($data['orderStatus']),
        htmlspecialchars($data['orderStatus'])
    );

    $result['createdAt'] = isset($data['createdAt']) ? 
        $data['createdAt']->toDateTime()->format('Y-m-d H:i:s') : 
        'N/A';
    
    $result['paymentMethod'] = htmlspecialchars($data['paymentMethod'] ?? 'N/A');

    $result['actions'] = sprintf('
        <td class="text-center">
            <div class="list-icons">
                <div class="dropdown">
                    <a href="#" class="list-icons-item" data-toggle="dropdown">
                        <i class="icon-menu9"></i>
                    </a>
                    <div class="dropdown-menu dropdown-menu-right">
                        <a href="index.php?cmd=orderDetail&id=%s" class="dropdown-item">
                            <i class="icon-eye"></i> تفاصيل الطلب
                        </a>
                        %s
                    </div>
                </div>
            </div>
        </td>',
        $data['_id'],
        !isset($data['delivery_man']) ? '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#delivery_man_popup" data-id="' . $data['_id'] . '"><i class="icon-pencil7"></i>عامل التوصيل</button>' : ''
    );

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