<?php
session_start();
require_once '../includes/MongoDBConnection.php';
require_once '../models/Product.php';
require_once '../models/Category.php';

// تحقق من جلسة الأدمن (تحقق بسيط)
if (!isset($_SESSION['admin_id'])) {
    die('غير مصرح');
}

$mongoDBConnection = new MongoDBConnection();
$products = Product::getProductByCondition($mongoDBConnection, []);
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>تحديث المنتجات الناقصة</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body dir="rtl">
<div class="container mt-5">
    <h3 class="mb-4">تحديث المنتجات الناقصة (category أو Country_sale_id)</h3>
    <table class="table table-bordered table-striped">
        <thead>
        <tr>
            <th>#</th>
            <th>اسم المنتج</th>
            <th>category</th>
            <th>parentsCategory</th>
            <th>Country_sale_id</th>
            <th>إجراء</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($products as $i => $product):
            $needsCategory = empty($product['category']) && !empty($product['parentsCategory']);
            $needsCountry = empty($product['Country_sale_id']);
            $needsUpdate = $needsCategory || $needsCountry;
            ?>
            <tr id="row-<?php echo $product['_id']; ?>">
                <td><?php echo $i + 1; ?></td>
                <td><?php echo htmlspecialchars($product['name']['AR'] ?? $product['name']['EN'] ?? ''); ?></td>
                <td><?php echo isset($product['category']) ? (string)$product['category'] : '<span class="text-danger">لا يوجد</span>'; ?></td>
                <td>
                    <?php
                    if (!empty($product['parentsCategory'])) {
                        foreach ($product['parentsCategory'] as $catId) {
                            echo '<span class="badge badge-info">' . (string)$catId . '</span> ';
                        }
                    } else {
                        echo '<span class="text-danger">لا يوجد</span>';
                    }
                    ?>
                </td>
                <td><?php echo isset($product['Country_sale_id']) ? (string)$product['Country_sale_id'] : '<span class="text-danger">لا يوجد</span>'; ?></td>
                <td>
                    <?php if ($needsUpdate): ?>
                        <button class="btn btn-sm btn-warning update-btn" data-id="<?php echo $product['_id']; ?>">تحديث</button>
                    <?php else: ?>
                        <span class="text-success">مكتمل</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<script>
$(document).on('click', '.update-btn', function() {
    var btn = $(this);
    var id = btn.data('id');
    btn.prop('disabled', true).text('...');
    $.post('fix_products_fields_update.php', {id: id}, function(res) {
        if (res.success) {
            $('#row-' + id + ' td:last').html('<span class="text-success">تم التحديث</span>');
        } else {
            btn.prop('disabled', false).text('تحديث');
            alert(res.message || 'حدث خطأ');
        }
    }, 'json').fail(function() {
        btn.prop('disabled', false).text('تحديث');
        alert('فشل الاتصال');
    });
});
</script>
</body>
</html> 