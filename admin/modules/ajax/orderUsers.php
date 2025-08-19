<?php
require_once realpath(__DIR__ . '/../../../models/User.php');
require_once realpath(__DIR__ . '/../../../models/Order.php');

require_once realpath(__DIR__ . '/../../../includes/MongoDBConnection.php');

$mongoDBConnection = new MongoDBConnection();

## Read value
$draw = $_POST['draw'];
$row = $_POST['start'];
$rowperpage = $_POST['length'];
$columnIndex = $_POST['order'][0]['column']; // Column index
$columnName = $_POST['columns'][$columnIndex]['data']; // Column name
$columnSortOrder = $_POST['order'][0]['dir']; // asc or desc
$searchValue = ($_POST['search']['value']); // Search value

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
$customers = User::getUserByCondition($mongoDBConnection, []);
$dataForDatatable = array();

foreach ($customers as $customer) {
    $userId = $customer['_id'];
    $orders = Order::getOrderByCondition($mongoDBConnection, ['user' => $userId]);

    // Initialize counters for different order statuses
    $orderCounts = [
        'Pending' => 0,
        'confirmed' => 0,
        'shipped' => 0,
        'cancelled' => 0,
        'delivered' => 0
    ];

    $totalAmount = 0;

    foreach ($orders as $order) {
        $totalAmount += $order['totalAmount'];
        $status = $order['orderStatus'];
        if (isset($orderCounts[$status])) {
            $orderCounts[$status]++;
        }
    }

    // Prepare data for DataTable
    $result = array(
        'name' => htmlspecialchars($customer['name']),
        'email' => htmlspecialchars($customer['email']),
        'country' => htmlspecialchars($customer['country']),
        'phone' => htmlspecialchars($customer['phone']),
        'orders' => '<ul class="list-unstyled mb-0">' . implode('', array_map(function ($status, $count) {
            return '<li><i class="icon-infinite font-size-base text-warning mr-2"></i>' . htmlspecialchars($status) . ': ' . htmlspecialchars($count) . ' orders</li>';
        }, array_keys($orderCounts), $orderCounts)) . '</ul>',
        'totalAmount' => number_format($totalAmount, 2)
    );

    $dataForDatatable[] = $result;
}

// Prepare the response
$response = array(
    "draw" => intval($draw),
    "iTotalRecords" => count($customers),
    "iTotalDisplayRecords" => count($dataForDatatable),
    "aaData" => $dataForDatatable
);



echo json_encode($response);

?>