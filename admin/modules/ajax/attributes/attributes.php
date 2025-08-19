<?php

require_once realpath(__DIR__ . '/../../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../../models/AttributeClass.php');
require_once realpath(__DIR__ . '/../../../../models/AttributeValue.php');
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
        return AttributeClass::getAttributeArrayByCondition(
            $this->mongoDBConnection,
            $filterQuery,
            $this->start,
            $this->length,
            $this->columnName,
            $this->columnSortOrder
        );
    }

    private function getTotalRecords() {
        return count(AttributeClass::getAttributeArrayByCondition($this->mongoDBConnection, []));
    }

    private function getFilteredCount($filterQuery) {
        return count(AttributeClass::getAttributeArrayByCondition($this->mongoDBConnection, $filterQuery));
    }

    private function prepareResponse($attributes, $totalRecords, $filteredCount) {
        $dataForDatatable = [];
        
        foreach ($attributes as $attribute) {
            $dataForDatatable[] = $this->formatAttributeForDisplay($attribute);
        }

        return [
            "draw" => intval($this->draw),
            "iTotalRecords" => $totalRecords,
            "iTotalDisplayRecords" => $filteredCount,
            "aaData" => $dataForDatatable
        ];
    }

    private function formatAttributeForDisplay($attribute) {
        $categoryId = $attribute['category'];
        $category = Category::getCategoryByCondition($this->mongoDBConnection, ['_id' => $categoryId], true);
        
        // Add category name validation
        $categoryName = !empty($category[0]['name']['AR']) ? $category[0]['name']['AR'] : 'غير موجود';

        // Prepare action buttons
        $edit = '<a href="index.php?cmd=attribute&id=' . $attribute['_id']->__toString() . '" class="dropdown-item"><i class="icon-pencil7"></i> تعديل</a>';
        $delete_modal = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#modal_default' . $attribute['_id']->__toString() . '"><i class="icon-trash"></i> حذف</button>';
        $attribute_details_modal = '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#attribute_details' . $attribute['_id']->__toString() . '"><i class="icon-info22"></i> تفاصيل</button>';

        // Prepare image HTML
        $image_html = '';
        if (!empty($attribute['image'])) {
            $image_html = '<div class="card-img-top text-center p-3">
                <img src="../images/' . htmlspecialchars($attribute['image']) . '" 
                     class="rounded-circle" 
                     style="width: 150px; height: 150px; object-fit: cover;" 
                     alt="Attribute image">
            </div>';
        }

        $result['actions'] = '
    <td class="text-center">
        <div class="list-icons">
            <div class="dropdown">
                <a href="#" class="list-icons-item" data-toggle="dropdown">
                    <i class="icon-menu9"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-right">
                    ' . $attribute_details_modal . $edit . $delete_modal . '
                </div>

                <!-- Delete Modal -->
                <div id="modal_default' . htmlspecialchars($attribute['_id']->__toString()) . '" class="modal fade" tabindex="-1">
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
                                <a href="index.php?cmd=' . htmlspecialchars($_POST["cmd"]) . '&del=' . htmlspecialchars($attribute['_id']->__toString()) . '" 
                                   class="btn btn-danger">تأكيد الحذف</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Attribute Details Modal -->
                <div id="attribute_details' . htmlspecialchars($attribute['_id']->__toString()) . '" class="modal fade" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header bg-primary">
                                <h5 class="modal-title text-white">تفاصيل الخاصية</h5>
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                            </div>
                            <div class="modal-body">
                                <div class="card">
                                    ' . $image_html . '
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-striped">
                                                <tbody>
                                                    <tr>
                                                        <th style="width: 40%;">اسم الصنف:</th>
                                                        <td>' . htmlspecialchars($categoryName) . '</td>
                                                    </tr>
                                                    <tr>
                                                        <th>الاسم بالعربي:</th>
                                                        <td>' . htmlspecialchars($attribute['name']['AR']) . '</td>
                                                    </tr>
                                                    <tr>
                                                        <th>الاسم بالانجليزي:</th>
                                                        <td>' . htmlspecialchars($attribute['name']['EN']) . '</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                        <div class="text-center my-3">
                                            <h6 class="font-weight-bold border-bottom pb-2">القيم المتاحة</h6>
                                        </div>
                                        <div class="table-responsive">
                                            ' . $this->generateValuesHtml($attribute['values'], $this->mongoDBConnection) . '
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

        $result['created_at'] = isset($attribute['created_at']) ? $attribute['created_at'] : null;
        $result['category'] = $categoryName;
        $result['name'] = $attribute['name'];
        return $result;
    }

    private function generateValuesHtml($values_ids, $mongoDBConnection) {
        $values = [];
        foreach ($values_ids as $value_id) {
            $attributeValue = AttributeValue::getAttributeValuesArrayByCondition($mongoDBConnection, ['_id' => $value_id]);
            if (is_array($attributeValue)) {
                $values = array_merge($values, $attributeValue);
            }
        }

        $html = '<table class="table table-striped">
                    <thead>
                        <tr>
                            <th>القيمة بالعربي</th>
                            <th>القيمة بالإنجليزي</th>
                            <th>الصورة</th>
                        </tr>
                    </thead>
                    <tbody>';

        foreach ($values as $document) {
            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($document['name']['AR']) . '</td>';
            $html .= '<td>' . htmlspecialchars($document['name']['EN']) . '</td>';
            $html .= '<td>';
            if (!empty($document['image'])) {
                $html .= '<img src="../images/' . htmlspecialchars($document['image']) . '" 
                              alt="Value image" 
                              class="img-thumbnail" 
                              style="width: 80px; height: 80px; object-fit: cover;">';
            } else {
                $html .= '<span class="text-muted">لا توجد صورة</span>';
            }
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