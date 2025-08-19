<?php

require_once realpath(__DIR__ . '/../../../../models/Page.php');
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

if (!empty($_POST['pageId']) && $_POST['pageId'] !== '') {
    $pageId = new MongoDB\BSON\ObjectId($_POST['pageId']);
    $level['_id'] = $pageId;
}

$searchQuery = [];
$filterQuery = array_merge($level, $searchQuery);

// Fetch the page document
$page = Page::getPageArrayByCondition($mongoDBConnection, $filterQuery);

if (isset($page[0]['rows']) && !empty($page[0]['rows'])) {
    $col = $page[0]['rows']->getArrayCopy(); // Convert BSONArray to a PHP array
} else {
    // No rows found
    echo json_encode([
        "draw" => intval($draw),
        "iTotalRecords" => 0,
        "iTotalDisplayRecords" => 0,
        "aaData" => []
    ]);
    exit;
}

$records = count($col);
$filteredCount = $records;

## Paginate and Sort records
$col = array_slice($col, $row, $rowperpage);

$dataForDatatable = array();

foreach ($col as $data) {
    $result = [];
    $rowId = isset($data['_id']) ? $data['_id']->__toString() : null;

    if (!$rowId) {
        continue; // Skip if row ID is missing
    }

    // Array mapping types to page names
    $pageNames = [
        'main_slider' => 'السلايدر الرئيسي',
        'ads' => 'سلايدر الاعلانات',
        'offerSlider' => 'سلايدر العروض',
        'package' => 'سلايدر الباكج والاعلانات',
        'productSlider' => 'سلايدر المنتجات',
        'brandSlider' => 'سلايدر العلامات التجارية'
    ];

    // Check if the type exists in the array
    $pageName = isset($data['type'], $pageNames[$data['type']]) ? $pageNames[$data['type']] : 'نوع غير معروف';

    // Create the "Type" as a link
    $typeLink = '<a href="index.php?cmd=' . $data['type'] . '&pageId=' . $pageId . '&rowId=' . $rowId . '">' . htmlspecialchars($pageName) . '</a>';

    // Delete modal button
    $delete_modal = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal_default' . $rowId . '"><i class="icon-trash"></i> حذف</button>';

    // Edit button
    // $edit = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#edit_popup" data-id="' . $rowId . '"><i class="icon-pencil7"></i> تعديل</button>';

    // Actions column
    $actions = '
    <td class="text-center">
        <div class="list-icons">
            <div class="dropdown">
                <a href="#" class="list-icons-item" data-toggle="dropdown">
                    <i class="icon-menu9"></i>
                </a>
    
                <div class="dropdown-menu dropdown-menu-right">
                    ' . $delete_modal . '
                </div>
    
                <div id="modal_default' . $rowId . '" class="modal fade" tabindex="-1">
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
                                <a href="index.php?cmd=' . $_POST["cmd"] . '&pageId=' . $_POST['pageId'] . '&del=' . $rowId . '" class="btn btn-primary">حذف</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </td>';

    // Add processed data to the result array
    $result['_id'] = $rowId; // Ensure _id is included
    $result['type'] = $typeLink;

    // Add productSlider name in AR if the type is 'productSlider'
    if ($data['type'] == 'productSlider') {
        $nameAR = isset($data['name']['AR']) ? htmlspecialchars($data['name']['AR']) : '';
        $result['type'] .= ' - ' . $nameAR;
    }


    $result['index'] = $data['index'];
    $result['actions'] = $actions;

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