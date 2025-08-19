<?php

require_once realpath(__DIR__ . '/../../../../models/InfluencersPayment.php');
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


session_start(); // Start the session

$id = new MongoDB\BSON\ObjectID($_SESSION['user_id']);
$filterQuery = ['user_id' => (string) $id];

$records = count(InfluencersPayment::getInfluencersPaymentArrayByCondition($mongoDBConnection, $filterQuery));
$filteredCount = count(InfluencersPayment::getInfluencersPaymentArrayByCondition($mongoDBConnection, $filterQuery));

## Fetch records
$col = InfluencersPayment::getInfluencersPaymentArrayByCondition($mongoDBConnection, $filterQuery, $row, $rowperpage, $columnName, $columnSortOrder);
$dataForDatatable = array();
$result = array();
foreach ($col as $data) {
    $country = Country::getCountryArrayByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($data['Country_sale_id'])]);
    $result['name_country'] = $country[0]['name']['AR'];
    $result['amount'] = $data['amount'];
    $result['created_at'] = $data['created_at'];

    $statusClass = '';
    if ($data['status'] == 'accepted') {
        $statusClass = 'bg-success'; // Green
    } elseif ($data['status'] == 'pending') {
        $statusClass = 'bg-warning text-dark'; // Yellow with dark text
    } elseif ($data['status'] == 'rejected') {
        $statusClass = 'bg-danger'; // Red
    } else {
        $statusClass = 'bg-secondary'; // Gray (for unknown status)
    }

    // Generate the status badge HTML
    $result['status'] = '<span class="badge ' . $statusClass . '">' . $data['status'] . '</span>';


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