<?php

require_once realpath(__DIR__ . '/../../../../models/Order.php');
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
    $searchQuery['$or'] = [
        ['orderNumber' => ['$regex' => $searchValue, '$options' => 'i']]
    ];
}

$sortColumn = isset($columnMapping[$columnName]) ? $columnMapping[$columnName] : '_id';
$columnSortOrder = isset($_POST['order'][0]['dir']) ? $_POST['order'][0]['dir'] : 'asc';

// Combine any additional filters with the search query
$filterQuery = array_merge($level, $searchQuery);

$sortColumn = isset($columnMapping[$columnName]) ? $columnMapping[$columnName] : '_id';


$records = count(OrderLog::getOrderLogByCondition($mongoDBConnection, $filterQuery));
$filteredCount = count(OrderLog::getOrderLogByCondition($mongoDBConnection, $filterQuery));

## Fetch records
$col = OrderLog::getOrderLogByCondition($mongoDBConnection, $filterQuery, $row, $rowperpage, $sortColumn, $columnSortOrder);
$dataForDatatable = array();
$result = array();
foreach ($col as $data) {
    $admin = Admin::getAdminArrayByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($data['updatedBy'])]);
    $result['updatedBy'] = isset($admin[0]) ? $admin[0]['name'] : "";
    $result['oldStatus'] = $data['oldStatus'];
    $result['newStatus'] = $data['newStatus'];
    $result['action'] = $data['action'];

    $result['orderId'] = isset($data['orderNumber']) ? $data['orderNumber'] : (string) $data['orderId'];
    $result['timestamp'] = $data['timestamp']->toDateTime()->format('Y-m-d H:i:s');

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