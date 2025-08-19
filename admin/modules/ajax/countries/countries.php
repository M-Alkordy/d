<?php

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
$searchValue = $_POST['search']['value']; // Search value

// Search 
$searchQuery = [];
if ($searchValue != "") {
    $searchQuery = [
        '$or' => [
            ['name.AR' => ['$regex' => $searchValue, '$options' => 'i']],
            ['name.EN' => ['$regex' => $searchValue, '$options' => 'i']]
        ]
    ];
}

$records = count(Country::getCountryArrayByCondition($mongoDBConnection, []));
$filteredCount = count(Country::getCountryArrayByCondition($mongoDBConnection, $searchQuery));

## Fetch records
$col = Country::getCountryArrayByCondition($mongoDBConnection, $searchQuery, $row, $rowperpage);
$dataForDatatable = array();
$result = array();
foreach ($col as $data) {

    if ($data['image'] != null) {
        $result['image'] = "
        <a href='index.php?cmd=" . $_POST['cmd'] . "&details=" . $data['_id'] . "' class='d-block'>
            <img src='../images/" . $data['image'] . "' width='100' class='img-fluid rounded' />
        </a>";
    } else {
        $result['image'] = "
        <a href='index.php?cmd=" . $_POST['cmd'] . "&details=" . $data['_id'] . "' class='d-block text-center'>
            <div class='bg-light rounded p-2'>
                <i class='icon-image2 icon-2x text-muted'></i>
            </div>
        </a>";
    }
    $delete_modal = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal_default' . $data['_id']->__toString() . '"><i class="icon-trash "></i>حذف</button>';
    $details = '<a href="index.php?cmd=' . $_POST["cmd"] . '&details=' . $data['_id']->__toString() . '" class="dropdown-item"><i class="icon-eye mr-1"></i>عرض التفاصيل</a>';
    $result['actions'] = '
    <td class="text-center">
        <div class="list-icons">
            <div class="dropdown">
                <a href="#" class="list-icons-item" data-toggle="dropdown">
                    <i class="icon-menu9"></i>
                </a>

                <div class="dropdown-menu dropdown-menu-right">
                    ' . $details .$delete_modal . '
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

    $result['name'] = $data['name'];
    $result['currency'] = $data['currency'];
    $result['default'] = isset($data['default']) && $data['default'] == 1 
        ? '<span class="badge badge-success">افتراضي</span>' 
        : '<span class="badge badge-secondary">غير افتراضي</span>';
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