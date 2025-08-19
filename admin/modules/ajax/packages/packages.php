<?php

require_once realpath(__DIR__ . '/../../../../models/Package.php');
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
    $searchQuery['$or'] = [
        ['products.name.AR' => ['$regex' => $searchValue, '$options' => 'i']],
        ['products.name.EN' => ['$regex' => $searchValue, '$options' => 'i']],
        ['name.AR' => ['$regex' => $searchValue, '$options' => 'i']],
        ['name.EN' => ['$regex' => $searchValue, '$options' => 'i']],
    ];
}
$sortColumn = isset($columnMapping[$columnName]) ? $columnMapping[$columnName] : '_id';
$columnSortOrder = isset($_POST['order'][0]['dir']) ? $_POST['order'][0]['dir'] : 'asc';

session_start();

$token = $_SESSION['token'];
$adminData = $mongoDBConnection->getAdminDataFromToken($token);
$admin = Admin::getAdminByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($adminData->id)]);

if (isset($admin->Country_sale_id)) {
    $level['country_sale_id'] = new MongoDB\BSON\ObjectId($admin->Country_sale_id);
}

// Combine any additional filters with the search query
$filterQuery = array_merge($level, $searchQuery);

$sortColumn = isset($columnMapping[$columnName]) ? $columnMapping[$columnName] : '_id';
$columnSortOrder = isset($_POST['order'][0]['dir']) ? $_POST['order'][0]['dir'] : 'asc';


$records = count(Package::getPackageByCondition($mongoDBConnection, $filterQuery));
$filteredCount = count(Package::getPackageByCondition($mongoDBConnection, $filterQuery));

## Fetch records
$col = Package::getPackageByCondition($mongoDBConnection, $filterQuery, $row, $rowperpage, $sortColumn, $columnSortOrder);
$dataForDatatable = array();
$result = array();
foreach ($col as $data) {
    $delete_modal = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal_default' . $data['_id']->__toString() . '"><i class="icon-trash "></i>حذف</button>';
    $productsButton = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal_products' . $data['_id'] . '"><i class="icon-location4"></i> المنتجات</button>';
    $detailsLink = '<a href="index.php?cmd=packageDetail&id=' . $data['_id']->__toString() . '" class="dropdown-item"><i class="icon-eye"></i> تفاصيل الباكج</a>';

    $result['actions'] = '
    <td class="text-center">
        <div class="list-icons">
            <div class="dropdown">
                <a href="#" class="list-icons-item" data-toggle="dropdown">
                    <i class="icon-menu9"></i>
                </a>

                <div class="dropdown-menu dropdown-menu-right">
                    ' . $delete_modal . $detailsLink . '
                </div>

                <div id="modal_default' . $data['_id']->__toString() . '" class="modal fade" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Deleting Confirmation</h5>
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

    $result['status'] = "
    <input type='checkbox' class='employee-status' data-id='" . $data['_id']->__toString() . "' " . ($data['status'] == 1 ? 'checked' : '') . ">";
    $result['name'] = $data['name'];
    $result['price'] = $data['price'];
    $result['start_date'] = $data['start_date'];
    $result['end_date'] = $data['end_date'];
    $result['created_at'] = $data['created_at'];
    $country = Country::getCountryByCondition($mongoDBConnection, ['_id' => $data['country_sale_id']]);
    $result['country_sale_image'] = "<img src='../images/" . $country[0]['image'] . "' width='100' />";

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