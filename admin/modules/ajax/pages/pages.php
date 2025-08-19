<?php

require_once realpath(__DIR__ . '/../../../../models/Page.php');
require_once realpath(__DIR__ . '/../../../../models/Country.php');
require_once realpath(__DIR__ . '/../../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../../models/Admin.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
use MongoDB\BSON\ObjectId;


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

if (isset($_POST['country_sale']) && $_POST['country_sale'] !== '') {
    $countrySaleId = new ObjectId($_POST['country_sale']);
    $level['Country_sale_id'] = $countrySaleId;
}

if (isset($_POST['pageType']) && $_POST['pageType'] !== '') {
    $level['type'] = $_POST['pageType'];
}

if (isset($_POST['location']) && $_POST['location'] !== '') {
    if ($_POST['location'] == 'isWeb') {
        $level['isWeb'] = 1;
    } else {
        $level['isWeb'] = 0;
    }
}
// Search 
$searchQuery = [];

if ($searchValue != "") {
    // Search for the page type or category name
    $searchQuery = [];
    if (!empty($searchValue)) {
        $searchQuery['$or'] = [
            ['products.name.AR' => ['$regex' => $searchValue, '$options' => 'i']],
            ['products.name.EN' => ['$regex' => $searchValue, '$options' => 'i']],
            ['name.AR' => ['$regex' => $searchValue, '$options' => 'i']],
            ['name.EN' => ['$regex' => $searchValue, '$options' => 'i']],
        ];
    }
    // Search for category name in the Category collection
    $categoryResults = Category::getCategoryByCondition($mongoDBConnection, $searchQuery);
    foreach ($categoryResults as $category) {
        $categoryIds[] = $category['_id']->__toString(); // Collect category IDs that match the search value
    }

    $searchQuery = [
        '$or' => [
            ['type' => ['$regex' => $searchValue, '$options' => 'i']], // Search by type
            ['typeId' => ['$in' => $categoryIds]] // Search by category ID
        ]
    ];
}
session_start();

$token = $_SESSION['token'];
$adminData = $mongoDBConnection->getAdminDataFromToken($token);
$admin = Admin::getAdminByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($adminData->id)]);
if (isset($admin->Country_sale_id)) {
    $searchQuery['Country_sale_id'] = $admin->Country_sale_id;
}

$filterQuery = array_merge($level, $searchQuery);
$records = count(Page::getPageArrayByCondition($mongoDBConnection, $filterQuery));

$filteredCount = count(Page::getPageArrayByCondition($mongoDBConnection, $filterQuery));

## Fetch records
$col = Page::getPageArrayByCondition($mongoDBConnection, $filterQuery, $row, $rowperpage, $columnName, $columnSortOrder);
$dataForDatatable = array();
$result = array();
foreach ($col as $data) {


    // Delete modal button
    $delete_modal = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal_default' . $data['_id']->__toString() . '"><i class="icon-trash "></i>حذف</button>';

    // Edit button
    $edit = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#edit_popup" data-id="' . $data['_id']->__toString() . '"><i class="icon-pencil7"></i>تعديل</button>';
    $go_button = '';
    $go_button = '
    <a href="index.php?cmd=homePage' . '&pageId=' . (string) $data['_id'] . '" class="btn btn-primary go-button">
        اذهب <i class="icon-play3 ml-2"></i>
    </a>';


    // Actions column
    $result['actions'] = '
    <td class="text-center">
        <div class="action-buttons">
            ' . $go_button . '
            <!-- زر الحذف -->
            <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#modal_default' . $data['_id']->__toString() . '">
                حذف <i class="icon-trash"></i>
            </button>
        </div>
    
        <!-- نافذة التأكيد -->
        <div id="modal_default' . $data['_id']->__toString() . '" class="modal fade" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">تأكيد الحذف</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
    
                    <div class="modal-body">
                        <h6 class="font-weight-semibold">هل أنت متأكد من عملية الحذف؟</h6>
                    </div>
    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                        <a href="index.php?cmd=' . $_POST["cmd"] . '&del=' . $data['_id']->__toString() . '" class="btn btn-primary">حذف</a>
                    </div>
                </div>
            </div>
        </div>
    </td>';

    $country = Country::getCountryByCondition($mongoDBConnection, ['_id' => $data['Country_sale_id']]);

    if (!empty($country) && isset($country[0]['name']['AR'])) {
        $result['country'] = $country[0]['name']['AR'];
        $result['image_country'] = "<img src='../images/" . $country[0]['image'] . "' width='100' /></h3>";
    } else {
        $result['country'] = '---------';
        $result['image_country'] = '--------';
    }


    $result['name'] = $data['type'];
    $result['id'] = $data['_id']->__toString();
    if ($data['typeId'] != '') {
        $category = Category::getCategoryByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($data['typeId'])])[0];
        $result['category_name'] = $category['name']['AR'];
    } else {
        $result['category_name'] = '_________';
    }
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