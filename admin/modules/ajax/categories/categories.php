<?php
require_once realpath(__DIR__ . '/../../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');
$mongoDBConnection = new MongoDBConnection();

$draw = $_POST['draw'];
$row = intval($_POST['start']);
$rowperpage = intval($_POST['length']);
$columnIndex = $_POST['order'][0]['column'];
$columnName = $_POST['columns'][$columnIndex]['data'];
$columnSortOrder = $_POST['order'][0]['dir'];
$searchValue = isset($_POST['searchValue']) ? $_POST['searchValue'] : '';

$dataForDatatable = [];

$searchQuery = [];
if ($searchValue != "") {
    $searchQuery = [
        '$or' => [
            ['name.AR' => ['$regex' => $searchValue, '$options' => 'i']],
            ['name.EN' => ['$regex' => $searchValue, '$options' => 'i']]
        ]
    ];
    $records = count(Category::getCategoryByCondition($mongoDBConnection, $searchQuery));
    $filteredCount = $records;
    $col = Category::getCategoryByCondition($mongoDBConnection, $searchQuery, $row, $rowperpage, $columnName, $columnSortOrder);

    foreach ($col as $data) {
        $result = formatCategoryData($data);
        $dataForDatatable[] = $result;
    }
} else {
    if (isset($_POST['parent_id']) && !empty($_POST['parent_id'])) {
        try {
            $parent_id = new MongoDB\BSON\ObjectId($_POST['parent_id']);
            $parentCategory = Category::getCategoryByCondition($mongoDBConnection, ['_id' => $parent_id]);
            if (!empty($parentCategory)) {
                $childrenCategoryIds = $parentCategory[0]['children'];
                if (!empty($childrenCategoryIds)) {
                    $childrenCategories = Category::getCategoryByCondition($mongoDBConnection, [
                        '_id' => ['$in' => $childrenCategoryIds]
                    ], $row, $rowperpage, $columnName, $columnSortOrder);
                    foreach ($childrenCategories as $category) {
                        $result = formatCategoryData($category);
                        $dataForDatatable[] = $result;
                    }
                    $records = count($childrenCategoryIds);
                    $filteredCount = $records;
                } else {
                    $records = 0;
                    $filteredCount = 0;
                }
            }
        } catch (Exception $e) {
            $records = 0;
            $filteredCount = 0;
        }
    } else {
        $level = ['parent' => null];
        $records = count(Category::getCategoryByCondition($mongoDBConnection, $level));
        $filteredCount = $records;
        $col = Category::getCategoryByCondition($mongoDBConnection, $level, $row, $rowperpage, $columnName, $columnSortOrder);

        foreach ($col as $data) {
            $result = formatCategoryData($data);
            $dataForDatatable[] = $result;
        }
    }
}

$response = [
    "draw" => intval($draw),
    "iTotalRecords" => $records,
    "iTotalDisplayRecords" => $filteredCount,
    "aaData" => $dataForDatatable
];

header('Content-Type: application/json');
echo json_encode($response);

function formatCategoryData($data)
{
    $result = [];
    $result['_id'] = (string)$data['_id'];
    $imageSrc = isset($data['image']) ? $data['image'] : '';
    $result['image'] = !empty($imageSrc) ? "<img src='../images/" . $imageSrc . "' width='100' />" : "<span class='text-muted'>لا توجد صورة</span>";
    
    $result['actions'] = '
        <div class="list-icons">
            <div class="dropdown">
                <a href="#" class="list-icons-item" data-toggle="dropdown">
                    <i class="icon-menu9"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-right">
                    <a href="index.php?cmd=category&id=' . $result['_id'] . '" class="dropdown-item"><i class="icon-pencil7"></i> تعديل</a>
                    <button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal_default' . $result['_id'] . '"><i class="icon-trash"></i> حذف</button>
                </div>
                <div id="modal_default' . $result['_id'] . '" class="modal fade" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">تأكيد عملية الحذف</h5>
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                            </div>
                            <div class="modal-body">
                                <h6 class="font-weight-semibold">هل انت متأكد من عملية الحذف</h6>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                                <a href="index.php?cmd=categories&del=' . $result['_id'] . '" class="btn btn-primary">حذف</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>';

    $checked = isset($data['status']) && $data['status'] == 1 ? 'checked' : '';
    $result['status'] = '
        <div class="form-check form-switch">
            <input type="checkbox" class="form-check-input category-status" 
                   data-id="' . $result['_id'] . '" 
                   ' . $checked . '>
        </div>';

    $result['name'] = $data['name'];
    $result['sort_order'] = isset($data['sort_order']) ? $data['sort_order'] : "";
    $result['hasChildren'] = isset($data['children']) && !empty($data['children']);

    return $result;
}
?>