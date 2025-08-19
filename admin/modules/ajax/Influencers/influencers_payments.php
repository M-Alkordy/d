<?php

require_once realpath(__DIR__ . '/../../../../models/InfluencersPayment.php');
require_once realpath(__DIR__ . '/../../../../models/User.php');
require_once realpath(__DIR__ . '/../../../../models/Country.php');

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


$level = [];
$searchQuery = [];
if (!empty($_POST['status'])) {
    $status = $_POST['status'];
    $searchQuery['status'] = $status;
}

if (!empty($searchValue)) {
    $searchQuery['$or'] = [
        ['name.AR' => ['$regex' => $searchValue, '$options' => 'i']],
        ['name.EN' => ['$regex' => $searchValue, '$options' => 'i']],
    ];
}

$filterQuery = array_merge($level, $searchQuery);
$sortColumn = isset($columnMapping[$columnName]) ? $columnMapping[$columnName] : '_id';
$columnSortOrder = isset($_POST['order'][0]['dir']) ? $_POST['order'][0]['dir'] : 'asc';
$records = count(InfluencersPayment::getInfluencersPaymentArrayByCondition($mongoDBConnection, $filterQuery));
$filteredCount = count(InfluencersPayment::getInfluencersPaymentArrayByCondition($mongoDBConnection, $filterQuery));

## Fetch records
$col = InfluencersPayment::getInfluencersPaymentArrayByCondition($mongoDBConnection, $filterQuery, $row, $rowperpage, $sortColumn, $columnSortOrder);
$dataForDatatable = array();
$result = array();
foreach ($col as $data) {

    $user = User::getUserByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($data['user_id'])]);
    $country = Country::getCountryByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($data['Country_sale_id'])]);
    $countryName = isset($country[0]['currency']['AR']) ? $country[0]['currency']['AR'] : '';

    $result['name'] = $user[0]['name'];
    $result['status'] = $data['status'];
    $result['created_at'] = $data['created_at'];
    $result['amount'] = $data['amount'] . ' ' . $countryName;

    $statusClass = '';
    switch ($data['status']) {
        case 'pending':
            $statusClass = 'btn-warning';
            break;
        case 'accepted':
            $statusClass = 'btn-info';
            break;
        case 'rejected':
            $statusClass = 'btn-danger';
            break;
        default:
            $statusClass = 'btn-secondary';
            break;
    }
    $result['status'] = '
        <button class="btn ' . $statusClass . '" onclick="openStatusModal(\'' . $data['_id'] . '\', \'' . $data['status'] . '\')">
            ' . $data['status'] . '
        </button>';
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