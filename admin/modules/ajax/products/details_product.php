<?php

require_once realpath(__DIR__ . '/../../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../../models/DetailProduct.php');
require_once realpath(__DIR__ . '/../../../../models/DetailProductValues.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');

$mongoDBConnection = new MongoDBConnection();

class AttributesAjaxHandler {
    private $mongoDBConnection;
    private $draw;
    private $start;
    private $length;
    private $searchValue;
    private $columnName;
    private $columnSortOrder;

    public function __construct($mongoDBConnection) {
        $this->mongoDBConnection = $mongoDBConnection;
        $this->initializeParameters();
    }

    private function initializeParameters() { 
        try {
            $requiredFields = ['draw', 'start', 'length', 'search', 'order', 'columns'];
            foreach ($requiredFields as $field) {
                if (!isset($_POST[$field])) {
                    throw new Exception("Missing required field: {$field}");
                }
            }

            $this->draw = filter_var($_POST['draw'], FILTER_VALIDATE_INT);
            $this->start = filter_var($_POST['start'], FILTER_VALIDATE_INT);
            $this->length = filter_var($_POST['length'], FILTER_VALIDATE_INT);
            $this->searchValue = filter_var($_POST['search']['value'], FILTER_SANITIZE_STRING);
            
            $columnIndex = filter_var($_POST['order'][0]['column'], FILTER_VALIDATE_INT);
            $this->columnName = $_POST['columns'][$columnIndex]['data'] ?? 'created_at';
            $this->columnSortOrder = in_array($_POST['order'][0]['dir'], ['asc', 'desc']) 
                ? $_POST['order'][0]['dir'] 
                : 'desc';
        } catch (Exception $e) {
            // معالجة الخطأ
            header('HTTP/1.1 400 Bad Request');
            echo json_encode(['error' => $e->getMessage()]);
            exit;
        }
    }

    public function handleRequest() {
        $filterQuery = $this->buildFilterQuery();
        $attributes = $this->getAttributes($filterQuery);
        $records = $this->getTotalRecords();
        $filteredCount = $this->getFilteredCount($filterQuery);
        
        return $this->prepareResponse($attributes, $records, $filteredCount);
    }

    private function buildFilterQuery() {
        try {
            $query = [];
            
            if ($this->searchValue) {
                $query['$or'] = [
                    ['name.AR' => ['$regex' => $this->searchValue, '$options' => 'i']],
                    ['name.EN' => ['$regex' => $this->searchValue, '$options' => 'i']]
                ];
            }

            if (!empty($_POST['category'])) {
                if (!preg_match('/^[0-9a-fA-F]{24}$/', $_POST['category'])) {
                    throw new Exception('Invalid category ID format');
                }
                $categoryId = new MongoDB\BSON\ObjectId($_POST['category']);
                $parentCategories = Category::getParentCategories($this->mongoDBConnection, $categoryId);
                $parentCategories[] = $categoryId;
                $query['category'] = ['$in' => $parentCategories];
            }

            return $query;
        } catch (Exception $e) {
            // معالجة الخطأ
            header('HTTP/1.1 400 Bad Request');
            echo json_encode(['error' => $e->getMessage()]);
            exit;
        }
    }

    private function getAttributes($filterQuery) {
        return DetailProduct::getDetailProductByCondition(
            $this->mongoDBConnection,
            $filterQuery,
            $this->start,
            $this->length,
            $this->columnName,
            $this->columnSortOrder
        );
    }

    private function getTotalRecords() {
        return count(DetailProduct::getDetailProductByCondition($this->mongoDBConnection, []));
    }

    private function getFilteredCount($filterQuery) {
        return count(DetailProduct::getDetailProductByCondition($this->mongoDBConnection, $filterQuery));
    }

    private function prepareResponse($detailProducts, $totalRecords, $filteredCount) {
        $dataForDatatable = [];
        
        foreach ($detailProducts as $detailProduct) {
            $dataForDatatable[] = $this->formatDetailProductForDisplay($detailProduct);
            
        }

        return [
            "draw" => intval($this->draw),
            "iTotalRecords" => $totalRecords,
            "iTotalDisplayRecords" => $filteredCount,
            "aaData" => $dataForDatatable
        ];
    }

    private function formatDetailProductForDisplay($detailProduct) {
        $categoryId = $detailProduct['category'];
        $category = Category::getCategoryByCondition($this->mongoDBConnection, ['_id' => $categoryId], true);

        // Add error handling for missing category
        if (empty($category)) {
            $categoryName = 'غير متوفر'; // Default value if category not found
        } else {
            $categoryName = htmlspecialchars($category[0]['name']['AR']);
        }

        // Prepare action buttons
        $edit = '<a href="index.php?cmd=detail_product&id=' . $detailProduct['_id']->__toString() . '" class="dropdown-item"><i class="icon-pencil7"></i> تعديل</a>';
        $delete_modal = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal_default' . $detailProduct['_id']->__toString() . '"><i class="icon-trash"></i> حذف</button>';
        $detailProduct_details_modal = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#detailProduct_details' . $detailProduct['_id']->__toString() . '"><i class="icon-info22"></i> تفاصيل</button>';

        $result['actions'] = '
<td class="text-center">
    <div class="list-icons">
        <div class="dropdown">
            <a href="#" class="list-icons-item" data-toggle="dropdown">
                <i class="icon-menu9"></i>
            </a>
            <div class="dropdown-menu dropdown-menu-right">
                ' . $detailProduct_details_modal . $edit . $delete_modal . '
            </div>

            <!-- Delete Modal -->
            <div id="modal_default' . htmlspecialchars($detailProduct['_id']->__toString()) . '" class="modal fade" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header bg-danger">
                            <h5 class="modal-title text-white">تأكيد عملية الحذف</h5>
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body">
                            <h6 class="font-weight-semibold">هل انت متأكد من عملية الحذف؟</h6>
                            <p>لا يمكن التراجع عن هذا الإجراء بعد التنفيذ.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-link" data-dismiss="modal">إلغاء</button>
                            <a href="index.php?cmd=' . htmlspecialchars($_POST["cmd"]) . '&del=' . htmlspecialchars($detailProduct['_id']->__toString()) . '" 
                               class="btn btn-danger">تأكيد الحذف</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- DetailProduct Details Modal -->
            <div id="detailProduct_details' . htmlspecialchars($detailProduct['_id']->__toString()) . '" class="modal fade" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header bg-primary">
                            <h5 class="modal-title text-white">تفاصيل الخاصية</h5>
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body">
                            <div class="card">
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <tbody>
                                                <tr>
                                                    <th style="width: 40%;">اسم الصنف:</th>
                                                    <td>' . $categoryName . '</td>
                                                </tr>
                                                <tr>
                                                    <th>الاسم بالعربي:</th>
                                                    <td>' . htmlspecialchars($detailProduct['name']['AR']) . '</td>
                                                </tr>
                                                <tr>
                                                    <th>الاسم بالانجليزي:</th>
                                                    <td>' . htmlspecialchars($detailProduct['name']['EN']) . '</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <div class="text-center my-3">
                                        <h6 class="font-weight-bold border-bottom pb-2">القيم المتاحة</h6>
                                    </div>
                                    <div class="table-responsive">
                                        ' . (!empty($detailProduct['values']) 
                                            ? $this->generateValuesHtml($detailProduct['values'], $this->mongoDBConnection) 
                                            : '') . '
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-dismiss="modal">إغلاق</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</td>';

        $result['created_at'] = isset($detailProduct['created_at']) ? $detailProduct['created_at'] : null;
        $result['category'] = $categoryName;
        $result['name'] = $detailProduct['name'];
        return $result;
    }

    private function generateValuesHtml($values_ids, $mongoDBConnection) {

        $values = [];
        foreach ($values_ids as $value_id) {
            $detailProductValue = DetailProductValues::getDetailProductValuesByCondition($mongoDBConnection, ['_id' => $value_id]);
            if (is_array($detailProductValue)) {
                $values = array_merge($values, $detailProductValue);
            }
        }

        $html = '<table class="table table-striped">
                    <thead>
                        <tr>
                            <th>القيمة بالعربي</th>
                            <th>القيمة بالإنجليزي</th>
                        </tr>
                    </thead>
                    <tbody>';

        foreach ($values as $document) {
            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($document['name']['AR']) . '</td>';
            $html .= '<td>' . htmlspecialchars($document['name']['EN']) . '</td>';
            $html .= '</td></tr>';
        }
        
        $html .= '</tbody></table>';
        return $html;
    }
}

// Initialize and handle request
$handler = new AttributesAjaxHandler($mongoDBConnection);
$response = $handler->handleRequest();
echo json_encode($response);

?>