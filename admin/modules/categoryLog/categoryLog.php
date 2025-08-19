<?php
require_once realpath(__DIR__ . '/../../../models/CategoryLog.php');
require_once realpath(__DIR__ . '/../../../includes/MongoDBConnection.php');

$mongoDBConnection = new MongoDBConnection();

// Get activity summary for the dashboard cards
$adminId = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : null;
$summary = CategoryLog::getAdminActivitySummary($mongoDBConnection, $adminId);
?>

<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-history mr-2"></i> <span class="font-weight-semibold">سجل التصنيفات</span></h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
        </div>
    </div>
</div>

<div class="content pt-0">
    <!-- Activity Summary Cards -->
    <div class="row">
        <div class="col-sm-6 col-xl-4">
            <div class="card card-body bg-blue-400 has-bg-image">
                <div class="media">
                    <div class="mr-3 align-self-center">
                        <i class="icon-plus3 icon-3x opacity-75"></i>
                    </div>
                    <div class="media-body text-right">
                        <h3 class="mb-0"><?php echo isset($summary['create']) ? $summary['create']['count'] : 0; ?></h3>
                        <span class="text-uppercase font-size-xs">إضافة تصنيفات</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="card card-body bg-success-400 has-bg-image">
                <div class="media">
                    <div class="mr-3 align-self-center">
                        <i class="icon-pencil icon-3x opacity-75"></i>
                    </div>
                    <div class="media-body text-right">
                        <h3 class="mb-0"><?php echo isset($summary['update']) ? $summary['update']['count'] : 0; ?></h3>
                        <span class="text-uppercase font-size-xs">تعديل تصنيفات</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="card card-body bg-danger-400 has-bg-image">
                <div class="media">
                    <div class="mr-3 align-self-center">
                        <i class="icon-trash icon-3x opacity-75"></i>
                    </div>
                    <div class="media-body text-right">
                        <h3 class="mb-0"><?php echo isset($summary['delete']) ? $summary['delete']['count'] : 0; ?></h3>
                        <span class="text-uppercase font-size-xs">حذف تصنيفات</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card">
        <div class="card-header">
            <h6 class="card-title">تصفية السجلات</h6>
        </div>
        <div class="card-body">
            <form id="log-filters" class="form-horizontal">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>نوع العملية</label>
                            <select class="form-control" name="action" id="action-filter">
                                <option value="">الكل</option>
                                <option value="create">إضافة</option>
                                <option value="update">تعديل</option>
                                <option value="delete">حذف</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>من تاريخ</label>
                            <input type="date" class="form-control" name="start_date" id="start-date-filter">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>إلى تاريخ</label>
                            <input type="date" class="form-control" name="end_date" id="end-date-filter">
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Logs Table -->
    <div class="card">
        <div class="card-body">
            <table id="logs-table" class="table datatable-basic table-bordered table-striped table-hover">
                <thead>
                    <tr>
                        <th>التاريخ</th>
                        <th>نوع العملية</th>
                        <th>المستخدم</th>
                        <th>تفاصيل التصنيف</th>
                        <th>التفاصيل</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- Log Details Modal -->
<div id="log-details-modal" class="modal fade" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">تفاصيل السجل</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <!-- Content will be loaded dynamically -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize DataTable
    var logsTable = $('#logs-table').DataTable({
        autoWidth: false,
        dom: '<"datatable-header"fl><"datatable-scroll"t><"datatable-footer"ip>',
        language: {
            url: 'assets/js/main/ar.json'
        },
        processing: true,
        serverSide: true,
        ajax: {
            url: 'modules/ajax/categoryLog/get_logs.php',
            type: 'POST',
            data: function(d) {
                d.action = $('#action-filter').val();
                d.start_date = $('#start-date-filter').val();
                d.end_date = $('#end-date-filter').val();
            }
        },
        columns: [
            { 
                data: 'timestamp',
                render: function(data) {
                    var date = new Date(data.$date);
                    return date.toLocaleString('ar-SA');
                }
            },
            { 
                data: 'action',
                render: function(data) {
                    var classes = {
                        'create': 'badge-success',
                        'update': 'badge-info',
                        'delete': 'badge-danger'
                    };
                    var labels = {
                        'create': 'إضافة',
                        'update': 'تعديل',
                        'delete': 'حذف'
                    };
                    return '<span class="badge ' + classes[data] + '">' + labels[data] + '</span>';
                }
            },
            { data: 'admin_name' },
            { 
                data: 'details',
                render: function(data) {
                    if (data.category_data && data.category_data.name) {
                        return data.category_data.name.AR || data.category_data.name.EN || 'غير محدد';
                    } else if (data.deleted_category && data.deleted_category.name) {
                        return data.deleted_category.name.AR || data.deleted_category.name.EN || 'غير محدد';
                    } else if (data.old_data && data.old_data.name) {
                        return data.old_data.name.AR || data.old_data.name.EN || 'غير محدد';
                    }
                    return 'غير محدد';
                }
            },
            {
                data: null,
                render: function(data) {
                    return '<button type="button" class="btn btn-link view-details" data-log=\'' + 
                           JSON.stringify(data) + '\'><i class="icon-eye"></i> عرض</button>';
                }
            }
        ],
        order: [[0, 'desc']]
    });

    // Apply filters
    $('#log-filters').on('change', 'select, input', function() {
        logsTable.ajax.reload();
    });

    // Handle view details
    $('#logs-table').on('click', '.view-details', function() {
        var logData = $(this).data('log');
        var modalBody = $('#log-details-modal .modal-body');
        
        var detailsHtml = '<div class="table-responsive">' +
                         '<table class="table table-bordered">';
        
        // Add timestamp
        var date = new Date(logData.timestamp.$date);
        detailsHtml += '<tr><th width="30%">التاريخ</th><td>' + date.toLocaleString('ar-SA') + '</td></tr>';
        
        // Add action type
        var actionLabels = {
            'create': 'إضافة',
            'update': 'تعديل',
            'delete': 'حذف'
        };
        detailsHtml += '<tr><th>نوع العملية</th><td>' + actionLabels[logData.action] + '</td></tr>';
        
        // Add admin info
        detailsHtml += '<tr><th>المستخدم</th><td>' + logData.admin_name + '</td></tr>';
        
        // Add category details based on action type
        if (logData.action === 'create') {
            detailsHtml += '<tr><th>تفاصيل التصنيف</th><td><pre>' + 
                          JSON.stringify(logData.details.category_data, null, 2) + '</pre></td></tr>';
        } else if (logData.action === 'update') {
            detailsHtml += '<tr><th>البيانات القديمة</th><td><pre>' + 
                          JSON.stringify(logData.details.old_data, null, 2) + '</pre></td></tr>';
            detailsHtml += '<tr><th>البيانات المحدثة</th><td><pre>' + 
                          JSON.stringify(logData.details.updated_fields, null, 2) + '</pre></td></tr>';
        } else if (logData.action === 'delete') {
            detailsHtml += '<tr><th>التصنيف المحذوف</th><td><pre>' + 
                          JSON.stringify(logData.details.deleted_category, null, 2) + '</pre></td></tr>';
        }
        
        detailsHtml += '</table></div>';
        
        modalBody.html(detailsHtml);
        $('#log-details-modal').modal('show');
    });
});
</script> 