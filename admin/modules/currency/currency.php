<?php
require realpath(__DIR__ . '/../../../models/Currency.php');

// معالجة الفلاتر
$filterDate = $_GET['filter_date'] ?? '';
$filterHour = $_GET['filter_hour'] ?? '';
$filterPeriod = $_GET['filter_period'] ?? 'latest'; // latest, today, yesterday, week, month

function getCurrencyDataByFilter($connection, $filterDate, $filterHour, $filterPeriod) {
    $collection = $connection->selectCollection('currencies');
    $condition = [];
    
    switch ($filterPeriod) {
        case 'today':
            $startOfDay = new MongoDB\BSON\UTCDateTime(strtotime('today') * 1000);
            $endOfDay = new MongoDB\BSON\UTCDateTime(strtotime('tomorrow') * 1000);
            $condition['last_updated'] = ['$gte' => $startOfDay, '$lt' => $endOfDay];
            break;
            
        case 'yesterday':
            $startOfDay = new MongoDB\BSON\UTCDateTime(strtotime('yesterday') * 1000);
            $endOfDay = new MongoDB\BSON\UTCDateTime(strtotime('today') * 1000);
            $condition['last_updated'] = ['$gte' => $startOfDay, '$lt' => $endOfDay];
            break;
            
        case 'week':
            $startOfWeek = new MongoDB\BSON\UTCDateTime(strtotime('-7 days') * 1000);
            $condition['last_updated'] = ['$gte' => $startOfWeek];
            break;
            
        case 'month':
            $startOfMonth = new MongoDB\BSON\UTCDateTime(strtotime('-30 days') * 1000);
            $condition['last_updated'] = ['$gte' => $startOfMonth];
            break;
            
        case 'custom':
            if (!empty($filterDate)) {
                $startOfDay = new MongoDB\BSON\UTCDateTime(strtotime($filterDate) * 1000);
                $endOfDay = new MongoDB\BSON\UTCDateTime(strtotime($filterDate . ' +1 day') * 1000);
                $condition['last_updated'] = ['$gte' => $startOfDay, '$lt' => $endOfDay];
            }
            break;
            
        default: // latest
            break;
    }
    
    $options = ['sort' => ['last_updated' => -1]];
    if ($filterPeriod === 'latest') {
        $options['limit'] = 1;
    } else {
        $options['limit'] = 50; 
    }
    
    $cursor = $collection->find($condition, $options);
    return $cursor->toArray();
}

$currencyData = getCurrencyDataByFilter($mongoDBConnection, $filterDate, $filterHour, $filterPeriod);
$latestCurrency = !empty($currencyData) ? $currencyData[0] : null;
$allCurrencyData = $currencyData;

$currentRates = [];
if ($latestCurrency && isset($latestCurrency['rates'])) {
    $currentRates = $latestCurrency['rates'];
    if ($currentRates instanceof MongoDB\Model\BSONDocument) {
        $currentRates = json_decode(json_encode($currentRates), true);
    }
}
?>

<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-price-tag3 mr-2"></i> <span class="font-weight-semibold">أسعار العملات الحالية</span></h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
        </div>
        
        <div class="header-elements d-none d-lg-flex">
            <div class="d-flex justify-content-center">
                <button type="button" class="btn btn-link btn-float text-body" onclick="location.reload();">
                    <i class="icon-rotate-cw2"></i><span>تحديث</span>
                </button>
            </div>
        </div>
    </div>
</div>

<div class="content">
    <!-- فلاتر البحث -->
    <div class="card">
        <div class="card-header">
            <h6 class="card-title">فلترة أسعار العملات</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="">
                <input type="hidden" name="cmd" value="<?= $_GET['cmd'] ?? '' ?>">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>الفترة الزمنية:</label>
                            <select name="filter_period" class="form-control" onchange="toggleCustomDate()">
                                <option value="latest" <?= $filterPeriod === 'latest' ? 'selected' : '' ?>>آخر البيانات</option>
                                <option value="today" <?= $filterPeriod === 'today' ? 'selected' : '' ?>>اليوم</option>
                                <option value="yesterday" <?= $filterPeriod === 'yesterday' ? 'selected' : '' ?>>أمس</option>
                                <option value="week" <?= $filterPeriod === 'week' ? 'selected' : '' ?>>آخر أسبوع</option>
                                <option value="month" <?= $filterPeriod === 'month' ? 'selected' : '' ?>>آخر شهر</option>
                                <option value="custom" <?= $filterPeriod === 'custom' ? 'selected' : '' ?>>تاريخ محدد</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3" id="custom-date-field" style="display: <?= $filterPeriod === 'custom' ? 'block' : 'none' ?>;">
                        <div class="form-group">
                            <label>التاريخ المحدد:</label>
                            <input type="date" name="filter_date" class="form-control" value="<?= htmlspecialchars($filterDate) ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>الساعة (اختياري):</label>
                            <select name="filter_hour" class="form-control">
                                <option value="">جميع الساعات</option>
                                <?php for ($i = 0; $i < 24; $i++): ?>
                                    <option value="<?= $i ?>" <?= $filterHour == $i ? 'selected' : '' ?>>
                                        <?= sprintf('%02d:00', $i) ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="icon-search4"></i> تطبيق الفلتر
                                </button>
                                <a href="?cmd=<?= $_GET['cmd'] ?? '' ?>" class="btn btn-light">
                                    <i class="icon-reload-alt"></i> إعادة تعيين
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- معلومات آخر تحديث -->
    <?php if ($latestCurrency): ?>
    <div class="card">
        <div class="card-header">
            <h6 class="card-title">معلومات التحديث المحدد</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <div class="media">
                        <div class="media-object rounded-circle bg-primary-300 mr-3">
                            <i class="icon-calendar text-white"></i>
                        </div>
                        <div class="media-body">
                            <h6 class="media-title font-weight-semibold">تاريخ التحديث</h6>
                            <span class="text-muted"><?= $latestCurrency['created_at'] ?? 'غير محدد' ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="media">
                        <div class="media-object rounded-circle bg-info-300 mr-3">
                            <i class="icon-database text-white"></i>
                        </div>
                        <div class="media-body">
                            <h6 class="media-title font-weight-semibold">المصدر</h6>
                            <span class="text-muted"><?= $latestCurrency['source'] ?? 'غير محدد' ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="media">
                        <div class="media-object rounded-circle bg-success-300 mr-3">
                            <i class="icon-cog text-white"></i>
                        </div>
                        <div class="media-body">
                            <h6 class="media-title font-weight-semibold">طريقة التحديث</h6>
                            <span class="text-muted">
                                <?php 
                                $method = $latestCurrency['method'] ?? 'غير محدد';
                                switch ($method) {
                                    case 'manual':
                                        echo 'يدوي';
                                        break;
                                    case 'cron_hourly':
                                        echo 'تلقائي كل ساعة';
                                        break;
                                    case 'cron_daily':
                                        echo 'تلقائي يومي';
                                        break;
                                    case 'api':
                                        echo 'API';
                                        break;
                                    default:
                                        echo $method;
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="media">
                        <div class="media-object rounded-circle bg-warning-300 mr-3">
                            <i class="icon-statistics text-white"></i>
                        </div>
                        <div class="media-body">
                            <h6 class="media-title font-weight-semibold">عدد السجلات</h6>
                            <span class="text-muted"><?= count($allCurrencyData) ?> سجل</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- جدول أسعار العملات -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title">أسعار العملات</h5>
            <?php if ($filterPeriod !== 'latest' && count($allCurrencyData) > 1): ?>
                <div class="header-elements">
                    <span class="badge badge-info"><?= count($allCurrencyData) ?> سجل وجد</span>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($currentRates)): ?>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr class="table-border-double">
                        <th class="text-center" width="60">الأيقونة</th>
                        <th>رمز العملة</th>
                        <th>اسم العملة</th>
                        <th class="text-center">سعر الشراء</th>
                        <th class="text-center">سعر البيع</th>
                        <th class="text-center">آخر تحديث</th>
                        <?php if ($filterPeriod !== 'latest'): ?>
                        <th class="text-center">الوقت المحدد</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($currentRates as $code => $rate): ?>
                    <?php
                    $rateArray = is_array($rate) ? $rate : json_decode(json_encode($rate), true);
                    ?>
                    <tr>
                        <td class="text-center" style="font-size: 20px;">
                            <?= htmlspecialchars($rateArray['icon'] ?? '💰') ?>
                        </td>
                        <td>
                            <span class="font-weight-semibold text-primary"><?= htmlspecialchars($code) ?></span>
                        </td>
                        <td><?= htmlspecialchars($rateArray['name'] ?? '') ?></td>
                        <td class="text-center">
                            <span class="badge badge-success badge-pill">
                                <?= number_format($rateArray['buy_rate'] ?? 0, 2) ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="badge badge-info badge-pill">
                                <?= number_format($rateArray['sell_rate'] ?? 0, 2) ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="text-muted">
                                <small><?= date('Y-m-d H:i:s', $rateArray['timestamp'] ?? time()) ?></small>
                            </span>
                        </td>
                        <?php if ($filterPeriod !== 'latest'): ?>
                        <td class="text-center">
                            <span class="badge badge-secondary badge-pill">
                                <?php 
                                if (isset($latestCurrency['last_updated'])) {
                                    $updateTime = $latestCurrency['last_updated'];
                                    if ($updateTime instanceof MongoDB\BSON\UTCDateTime) {
                                        echo date('H:i', $updateTime->toDateTime()->getTimestamp());
                                    }
                                }
                                ?>
                            </span>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- عرض السجلات المتعددة -->
        <?php if ($filterPeriod !== 'latest' && count($allCurrencyData) > 1): ?>
        <div class="card-footer">
            <h6 class="card-title">سجلات إضافية (<?= count($allCurrencyData) - 1 ?>)</h6>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>الوقت</th>
                            <th>المصدر</th>
                            <th>عدد العملات</th>
                            <th>العمليات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($allCurrencyData, 1) as $record): ?>
                        <tr>
                            <td>
                                <?php 
                                if (isset($record['last_updated'])) {
                                    $updateTime = $record['last_updated'];
                                    if ($updateTime instanceof MongoDB\BSON\UTCDateTime) {
                                        echo date('Y-m-d H:i:s', $updateTime->toDateTime()->getTimestamp());
                                    }
                                }
                                ?>
                            </td>
                            <td><?= htmlspecialchars($record['source'] ?? 'غير محدد') ?></td>
                            <td>
                                <span class="badge badge-light">
                                    <?= isset($record['rates']) ? count($record['rates']) : 0 ?> عملة
                                </span>
                            </td>
                            <td>
                                <a href="?cmd=<?= $_GET['cmd'] ?? '' ?>&view_record=<?= $record['_id'] ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="icon-eye"></i> عرض
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="card-body">
            <div class="text-center py-4">
                <i class="icon-warning text-warning" style="font-size: 48px;"></i>
                <h4 class="mt-2">لا توجد بيانات عملات</h4>
                <p class="text-muted">
                    <?php if ($filterPeriod !== 'latest'): ?>
                        لم يتم العثور على أي أسعار عملات للفترة المحددة.
                    <?php else: ?>
                        لم يتم العثور على أي أسعار عملات في النظام.
                    <?php endif; ?>
                </p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.statistic-item {
    padding: 15px;
}

.statistic-content {
    display: flex;
    align-items: center;
    justify-content: center;
}

.statistic-content > div:first-child {
    font-size: 24px;
    margin-left: 15px;
}

.statistic-title {
    text-align: center;
}

.media-object {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.badge-pill {
    font-size: 11px;
    padding: 6px 12px;
}

.card-footer {
    background-color: #f5f7fa;
    border-top: 1px solid #e5e8ec;
}

.animated-change {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.8; }
    100% { opacity: 1; }
}

.table-border-double {
    border-bottom: 3px double #dee2e6;
}

.table th {
    font-weight: 600;
    color: #333;
    background-color: #f8f9fa;
}

.table-striped tbody tr:nth-of-type(odd) {
    background-color: rgba(0,0,0,.02);
}

.table-striped tbody tr:hover {
    background-color: rgba(0,0,0,.05);
}

.header-elements {
    margin-left: auto;
}
</style>

<script>
function toggleCustomDate() {
    const periodSelect = document.querySelector('select[name="filter_period"]');
    const customDateField = document.getElementById('custom-date-field');
    
    if (periodSelect.value === 'custom') {
        customDateField.style.display = 'block';
    } else {
        customDateField.style.display = 'none';
    }
}

$(document).ready(function () {
    // تحديث تلقائي كل 5 دقائق
    setInterval(function () {
        console.log('تحقق من التحديثات...');
    }, 300000); // 5 دقائق

    // إضافة تأثير للعملات المتغيرة
    $('.badge-success, .badge-danger').each(function () {
        if ($(this).text().includes('▲') || $(this).text().includes('▼')) {
            $(this).addClass('animated-change');
        }
    });

    // تأثير hover للجدول
    $('table tbody tr').hover(
        function() {
            $(this).addClass('table-active');
        },
        function() {
            $(this).removeClass('table-active');
        }
    );
});
</script>