<?php

require_once realpath(__DIR__ . '/../../../models/Order.php');
// require_once realpath(__DIR__ . '/../../../models/Product.php');
// require_once realpath(__DIR__ . '/../../../models/User.php');
// require_once realpath(__DIR__ . '/../../../models/Country.php');
require_once realpath(__DIR__ . '/../../../models/PaymentMethod.php');
require_once realpath(__DIR__ . '/../../../models/ShippingMethod.php');

$orderData = Order::getOrderByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($_GET['id'])])[0];

$shippingMethod = ShippingMethod::getShippingMethodByCondition($mongoDBConnection, ['_id' => $orderData['shippingMethod']])[0];
$paymentMethod = PaymentMethod::getBPaymentMethodByCondition($mongoDBConnection, ['_id' => $orderData['paymentMethod']])[0];
$user = User::getUserByCondition($mongoDBConnection, ['_id' => $orderData['user']])[0];
// print_r($orderData); die;
// Sample order data (you would get this from your actual data source)


function getStatusBadgeClass($status) {
    switch ($status) {
        case 'pending':
            return 'badge-warning';
        case 'paid':
            return 'badge-success';
        case 'confirmed':
            return 'badge-primary';
        case 'cancelled':
            return 'badge-danger';
        default:
            return 'badge-secondary';
    }
}

function formatPrice($price, $currency) {
    return number_format($price, 2) . ' ' . $currency;
}

?>
    <!-- Add Bootstrap Icons CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Add custom CSS for product images and other elements -->
    <style>
        .product-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
        }
        
        .package-product-img {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 4px;
        }
        
        .product-details {
            display: none;
            padding: 1rem;
            background-color: #f8f9fa;
            border-top: 1px solid #dee2e6;
        }
        
        .package-card {
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
        }
        
        .package-card:last-child {
            border-bottom: none;
        }
        
        .package-product {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .package-product img {
            margin-right: 0.75rem;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .summary-total {
            font-weight: 600;
            border-top: 1px solid #dee2e6;
            padding-top: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .discount-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            background-color: #fef2f2;
            color: #ef4444;
            border-radius: 0.25rem;
        }
        
        .original-price {
            text-decoration: line-through;
            color: #6c757d;
            font-size: 0.875rem;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 0.25rem;
            font-weight: 500;
        }
        
        .status-pending {
            background-color: #fff8e1;
            color: #f57c00;
        }
        
        .status-paid, .status-confirmed, .status-delivered {
            background-color: #e8f5e9;
            color: #2e7d32;
        }
        
        .status-cancelled, .status-failed {
            background-color: #ffebee;
            color: #c62828;
        }
        
        .status-processing, .status-shipped {
            background-color: #e3f2fd;
            color: #1565c0;
        }
        
        .map-container {
            height: 150px;
            background-color: #e9ecef;
            border-radius: 4px;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .map-pin {
            color: #dc3545;
            font-size: 1.5rem;
        }
        
        .avatar {
            width: 40px;
            height: 40px;
            background-color: #6c757d;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            margin-right: 0.75rem;
        }
        
        .customer-details {
            padding-left: 0.5rem;
        }
        
        .sku-info {
            font-family: 'Courier New', monospace;
            font-size: 0.8rem;
            background-color: rgba(13, 110, 253, 0.1);
            padding: 2px 6px;
            border-radius: 3px;
            border: 1px solid rgba(13, 110, 253, 0.2);
        }
        
        .sku-badge {
            font-family: 'Courier New', monospace;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }
    </style>
    
    <div class="container-fluid">
        <div class="row">       
            <!-- Main Content -->
            <div class="col-lg-10 main-content">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="d-flex align-items-center">
                        <h4 class="mb-0">تفاصيل الطلب</h4>
                        <i class="bi bi-chevron-right mx-2 text-muted"></i>
                        <span class="text-muted">#<?php echo isset($orderData['orderNumber']) ? $orderData['orderNumber'] : (string)$orderData['_id']; ?></span>
                </div>
            </div>

                <!-- Status Cards -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="bi bi-clock text-muted me-2"></i>
                                    <small class="text-muted">تاريخ الطلب</small>
                    </div>
                                <h5 class="card-title"><?php 
                                    // Handle MongoDB\BSON\UTCDateTime object properly
                                    if ($orderData['createdAt'] instanceof MongoDB\BSON\UTCDateTime) {
                                        echo date('F j, Y, g:i A', $orderData['createdAt']->toDateTime()->getTimestamp());
                                    } else {
                                        echo 'التاريخ غير متوفر';
                                    }
                                ?></h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="bi bi-exclamation-circle text-muted me-2"></i>
                                    <small class="text-muted">حالة الطلب</small>
                            </div>
                                <span class="status-badge status-<?php echo $orderData['orderStatus']; ?>">
                                    <?php 
                                    $statusArabic = [
                                        'pending' => 'قيد الانتظار',
                                        'paid' => 'مدفوع',
                                        'confirmed' => 'مؤكد',
                                        'cancelled' => 'ملغي',
                                        'processing' => 'قيد المعالجة',
                                        'shipped' => 'تم الشحن',
                                        'delivered' => 'تم التوصيل'
                                    ];
                                    echo isset($statusArabic[$orderData['orderStatus']]) ? 
                                        $statusArabic[$orderData['orderStatus']] : ucfirst($orderData['orderStatus']);
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="bi bi-credit-card text-muted me-2"></i>
                                    <small class="text-muted">حالة الدفع</small>
                                </div>
                                <span class="status-badge status-<?php echo $orderData['paymentStatus']; ?>">
                                    <?php 
                                    $paymentStatusArabic = [
                                        'pending' => 'قيد الانتظار',
                                        'paid' => 'مدفوع',
                                        'failed' => 'فشل',
                                        'refunded' => 'مسترجع'
                                    ];
                                    echo isset($paymentStatusArabic[$orderData['paymentStatus']]) ? 
                                        $paymentStatusArabic[$orderData['paymentStatus']] : ucfirst($orderData['paymentStatus']);
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Left Column -->
                    <div class="col-lg-8">
                        <!-- Products -->
                        <div class="card">
                            <div class="card-header d-flex align-items-center">
                                <i class="bi bi-cart3 me-2"></i>
                                المنتجات
                                <span class="ms-2 badge bg-secondary"><?php echo count($orderData['products']); ?></span>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th style="width: 80px">الصورة</th>
                                                <th>المنتج</th>
                                                <th class="text-end">سعر الوحدة</th>
                                                <th class="text-end">الكمية</th>
                                                <th class="text-end">الإجمالي</th>
                                                <th style="width: 50px"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($orderData['products'] as $index => $product): ?>
                                                <?php 
                                                               
                                                                $productDetails = Product::getProductByCondition($mongoDBConnection, ['_id' => $product['productId']]);
                                                                
                                                                if (!empty($productDetails)) {
                                                                    $productDetails = $productDetails[0];
                                                                }
                                                                ?>
                                            <tr>
                                                <td>
                                                    <img src="../images/<?php echo $product['productDetails']['image']; ?>" 
                                                         alt="المنتج" class="product-img">
                                                </td>
                                                <td>
                                                    <div>
                                                        <p class="mb-1 fw-medium"><?php echo $product['productDetails']['name']['AR']; ?></p>
                                                        <?php if (isset($product['variantDetails']['sku']) && !empty($product['variantDetails']['sku'])): ?>
                                                        <div class="sku-info d-inline-block mb-1">
                                                            <i class="bi bi-upc-scan me-1"></i>
                                                            <?php echo htmlspecialchars($product['variantDetails']['sku']); ?>
                                                        </div>
                                                        <?php endif; ?>
                                                        <?php if (isset($product['discountInfo'])): ?>
                                                        <span class="discount-badge">
                                                            <?php echo $product['discountInfo']['value'] . 
                                                                ($product['discountInfo']['type'] === 'percent' ? '% خصم' : ' خصم'); ?>
                                                        </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td class="text-end">
                                                    <div>
                                                        <p class="mb-0 fw-medium"><?php echo formatPrice($product['pricePerUnit'], $orderData['country']['currency']['AR']); ?></p>
                                                        <?php if (isset($product['originalPricePerUnit'])): ?>
                                                        <p class="mb-0 original-price"><?php echo formatPrice($product['originalPricePerUnit'], $orderData['country']['currency']['AR']); ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>

                                                <td class="text-end fw-medium"><?php echo $product['quantity']; ?></td>
                                                <td class="text-end fw-medium"><?php echo formatPrice($product['price'], $orderData['country']['currency']['AR']); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-secondary toggle-details" data-product="product<?php echo $index; ?>">
                                                        <i class="bi bi-chevron-down"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td colspan="6" class="p-0">
                                                    <div id="product<?php echo $index; ?>-details" class="product-details">
                                                        <div class="row">
                                                            <div class="col-md-8">
                                                               

                                                                
                                                                <p class="small mb-0">
                                                                    <span class="fw-medium">رقم المنتج:</span> <?php echo isset($productDetails['product_number']) ? $productDetails['product_number'] : (string)$product['productId']; ?>
                                                                </p>
                                                                
                                                                <?php if (isset($product['variantDetails']['sku']) && !empty($product['variantDetails']['sku'])): ?>
                                                                <p class="small mb-0">
                                                                    <span class="fw-medium">رمز المتغير (SKU):</span> 
                                                                    <span class="badge bg-info text-dark sku-badge"><?php echo htmlspecialchars($product['variantDetails']['sku']); ?></span>
                                                                </p>
                                                                <?php endif; ?>
                                                                
                                                                <?php if (!empty($product['variantDetails']['attributes'])): ?>
                                                                <p class="small mb-0">
                                                                    <span class="fw-medium">الخصائص:</span>
                                                                    <?php 
                                                                    // Convert MongoDB\Model\BSONArray to PHP array before using array_map
                                                                    $attributesArray = $product['variantDetails']['attributes'] instanceof MongoDB\Model\BSONArray 
                                                                        ? $product['variantDetails']['attributes']->getArrayCopy() 
                                                                        : $product['variantDetails']['attributes'];
                                                                    
                                                                    $attributes = array_map(function($attr) {
                                                                        return (isset($attr['name']['AR']) ? $attr['name']['AR'] : $attr['name']['EN']) . ': ' . 
                                                                               (isset($attr['value']['AR']) ? $attr['value']['AR'] : $attr['value']['EN']);
                                                                    }, $attributesArray);
                                                                    echo implode('، ', $attributes);
                                                                    ?>
                                                                </p>
                                                                <?php endif; ?>
                                                            </div>
                                                            <?php if (isset($product['discountInfo'])): ?>
                                                            <div class="col-md-4">
                                                                <div class="p-3 rounded" style="background-color: #f0fff4;">
                                                                    <h6 class="text-success mb-1">تم تطبيق الخصم</h6>
                                                                    <p class="small text-success mb-1">
                                                                        <?php echo $product['discountInfo']['value'] . 
                                                                            ($product['discountInfo']['type'] === 'percent' ? '% خصم للوحدة' : '  خصم للوحدة'); ?>
                                                                    </p>
                                                                    <p class="small text-success mb-0">وفرت: <?php echo formatPrice($product['discountInfo']['savedAmount'], $orderData['country']['currency']['AR']); ?></p>
                                                                </div>
                                                            </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Packages -->
                        <?php if (!empty($orderData['packages'])): ?>
                        <div class="card mt-4">
                            <div class="card-header d-flex align-items-center">
                                <i class="bi bi-box me-2"></i>
                                الباقات
                                <span class="ms-2 badge bg-secondary"><?php echo count($orderData['packages']); ?></span>
                            </div>
                            <div class="card-body">
                                <?php foreach ($orderData['packages'] as $package): ?>
                                <div class="package-card">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-box me-2"></i>
                                            <h6 class="mb-0"><?php echo isset($package['name']['AR']) ? $package['name']['AR'] : $package['name']['EN']; ?></h6>
                                        </div>
                                        <span class="badge bg-light text-dark">
                                            <?php echo $package['quantity']; ?> × <?php echo formatPrice($package['price'], $orderData['country']['currency']['AR']); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-7">
                                            <h6 class="small fw-medium mb-2">محتويات الباقة</h6>
                                            <?php foreach ($package['products'] as $product): ?>
                                            <div class="package-product">
                                                <img src="../images/<?php echo $product['image']; ?>" 
                                                     alt="المنتج" class="package-product-img">
                                                <div>
                                                    <p class="small fw-medium mb-0"><?php echo isset($product['name']['AR']) ? $product['name']['AR'] : $product['name']['EN']; ?></p>
                                                    <small class="text-muted">الكمية: <?php echo $product['quantity']; ?></small>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="p-3 bg-light rounded">
                                                <h6 class="small fw-medium mb-2">ملخص الباقة</h6>
                                                <div class="summary-item">
                                                    <small>سعر الباقة:</small>
                                                    <small><?php echo formatPrice($package['price'], $orderData['country']['currency']['AR']); ?></small>
                                                </div>
                                                <div class="summary-item">
                                                    <small>الكمية:</small>
                                                    <small><?php echo $package['quantity']; ?></small>
                                                </div>
                                                <div class="summary-item summary-total">
                                                    <span>الإجمالي:</span>
                                                    <span><?php echo formatPrice($package['totalPrice'], $orderData['country']['currency']['AR']); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Shipping Address -->
                        <div class="card mt-4">
                            <div class="card-header d-flex align-items-center">
                                <i class="bi bi-geo-alt me-2"></i>
                                عنوان الشحن
                            </div>
                            <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                        <h6 class="fw-medium mb-2"><?php echo htmlspecialchars($orderData['shippingAddress']['name']); ?></h6>
                                        <p class="text-muted mb-1"><?php echo htmlspecialchars($orderData['shippingAddress']['address']); ?></p>
                                        <p class="text-muted mb-1">
                                            <?php echo htmlspecialchars($orderData['shippingAddress']['city']); ?>, 
                                            <?php echo htmlspecialchars($orderData['shippingAddress']['state']); ?>
                                        </p>
                                        <p class="text-muted"><?php echo htmlspecialchars($orderData['shippingAddress']['country']); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                        <div id="map" class="map-container">
                                            <div class="map-loading">
                                                <i class="bi bi-geo-alt-fill"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Right Column -->
                    <div class="col-lg-4">
                        <!-- Order Summary -->
                        <div class="card">
                            <div class="card-header d-flex align-items-center">
                                <i class="bi bi-receipt me-2"></i>
                                ملخص الطلب
                            </div>
                            <div class="card-body">
                                <?php
                                // حساب مجموع المنتجات
                                $productsTotal = 0;
                                if (isset($orderData['products'])) {
                                    foreach ($orderData['products'] as $product) {
                                        $productsTotal += $product['price'];
                                    }
                                }

                                // حساب مجموع الباقات
                                $packagesTotal = 0;
                                if (isset($orderData['packages'])) {
                                    foreach ($orderData['packages'] as $package) {
                                        $packagesTotal += $package['totalPrice'];
                                    }
                                }

                                // المجموع الكلي
                                $totalAmount = $productsTotal + $packagesTotal;
                                ?>

                                <!-- مجموع المنتجات -->
                                <?php if ($productsTotal > 0): ?>
                                <div class="summary-item">
                                    <span class="text-muted">مجموع المنتجات</span>
                                    <span><?php echo formatPrice($productsTotal, $orderData['country']['currency']['AR']); ?></span>
                                </div>
                                <?php endif; ?>

                                <!-- مجموع الباقات -->
                                <?php if ($packagesTotal > 0): ?>
                                <div class="summary-item">
                                    <span class="text-muted">مجموع الباقات</span>
                                    <span><?php echo formatPrice($packagesTotal, $orderData['country']['currency']['AR']); ?></span>
                                </div>
                                <?php endif; ?>

                                <!-- المجموع الفرعي -->
                                <div class="summary-item">
                                    <span class="text-muted">المجموع الفرعي</span>
                                    <span><?php echo formatPrice($totalAmount, $orderData['country']['currency']['AR']); ?></span>
                                </div>

                                <?php if (isset($orderData['totalWeight'])): ?>
                                <div class="summary-item">
                                    <span class="text-muted">الوزن الكلي</span>
                                    <span><?php echo $orderData['totalWeight']; ?> كجم</span>
                                </div>
                                <?php endif; ?>

                                <?php if (isset($orderData['shippingCost'])): ?>
                                <div class="summary-item">
                                    <span class="text-muted">تكلفة الشحن</span>
                                    <span><?php echo formatPrice($orderData['shippingCost'], $orderData['country']['currency']['AR']); ?></span>
                                </div>
                                <?php endif; ?>
                                    
                                <?php if (isset($orderData['couponDetails'])): ?>
                                <div class="summary-item">
                                    <div class="d-flex align-items-center">
                                        <span class="text-muted">كوبون الخصم</span>
                                        <span class="badge bg-success ms-2"><?php echo $orderData['couponDetails']['code']; ?></span>
                                    </div>
                                    <span><?php echo $orderData['couponDetails']['discountPercentage']; ?>%</span>
                                </div>
                                <div class="summary-item text-success">
                                    <span>قيمة الخصم</span>
                                    <span>- <?php echo formatPrice($orderData['totalCouponDiscount'], $orderData['country']['currency']['AR']); ?></span>
                                </div>
                                <?php endif; ?>

                                <!-- الإجمالي النهائي -->
                                <div class="summary-item summary-total">
                                    <span class="fw-bold">الإجمالي النهائي</span>
                                    <span class="fw-bold">
                                        <?php 
                                        $finalTotal = $orderData['totalAmount'];
                                        // if (isset($orderData['shippingCost'])) {
                                        //     $finalTotal += $orderData['shippingCost'];
                                        // }
                                        // if (isset($orderData['totalCouponDiscount'])) {
                                        //     $finalTotal -= $orderData['totalCouponDiscount'];
                                        // }
                                        echo formatPrice($finalTotal, $orderData['country']['currency']['AR']);
                                        ?>
                                    </span>
                                </div>

                                <div class="payment-info mt-3">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="bi bi-credit-card me-2 text-muted"></i>
                                        <h6 class="small fw-medium mb-0">معلومات الدفع</h6>
                                    </div>
                                    <div class="summary-item">
                                        <span class="text-muted">طريقة الدفع</span>
                                        <span>
                                            <?php 
                                            if (isset($paymentMethod) && !empty($paymentMethod)) {
                                                if (isset($paymentMethod['name'])) {
                                                    if ($paymentMethod['name'] instanceof MongoDB\Model\BSONDocument) {
                                                        echo htmlspecialchars($paymentMethod['name']['AR']);
                                                    } else {
                                                        echo htmlspecialchars(is_array($paymentMethod['name']) ? 
                                                            implode(' / ', $paymentMethod['name']) : $paymentMethod['name']);
                                                    }
                                                } else {
                                                    echo 'غير محدد';
                                                }
                                            } else {
                                                echo 'غير محدد';
                                            }
                                            ?>
                                        </span>
                                    </div>
                                    <div class="summary-item">
                                        <span class="text-muted">الحالة</span>
                                        <span class="text-capitalize">
                                            <?php 
                                            $paymentStatusArabic = [
                                                'pending' => 'قيد الانتظار',
                                                'paid' => 'مدفوع',
                                                'failed' => 'فشل',
                                                'refunded' => 'مسترجع'
                                            ];
                                            echo isset($paymentStatusArabic[$orderData['paymentStatus']]) ? 
                                                $paymentStatusArabic[$orderData['paymentStatus']] : $orderData['paymentStatus'];
                                            ?>
                                        </span>
                                    </div>
                                    <?php if (isset($paymentMethod) && !empty($paymentMethod) && isset($paymentMethod['status'])): ?>
                                    <div class="summary-item">
                                        <span class="text-muted">حالة طريقة الدفع</span>
                                        <span>
                                            <?php echo $paymentMethod['status'] == 1 ? 
                                                '<span class="badge bg-success">نشط</span>' : 
                                                '<span class="badge bg-secondary">غير نشط</span>'; ?>
                                        </span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Customer Information -->
                        <div class="card mt-4">
                            <div class="card-header d-flex align-items-center">
                                <i class="bi bi-person me-2"></i>
                                معلومات العميل
                            </div>
                            <div class="card-body">
                                <?php if (isset($user) && !empty($user)): ?>
                                <div class="d-flex align-items-center mb-3">
                                    <div class="avatar">
                                                        <?php
                                        // Display first letter of name as avatar
                                        echo isset($user['name']) ? strtoupper(substr($user['name'], 0, 1)) : 'م'; 
                                        ?>
                                    </div>
                                    <div class="ms-2">
                                        <p class="fw-medium mb-0"><?php echo isset($user['name']) ? htmlspecialchars($user['name']) : 'غير معروف'; ?></p>
                                        <small class="text-muted"><?php echo isset($user['email']) ? htmlspecialchars($user['email']) : ''; ?></small>
                                    </div>
                                </div>
                                
                                <div class="customer-details mb-3">
                                    <?php if (isset($user['phone'])): ?>
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="bi bi-telephone text-muted me-2"></i>
                                        <small><?php echo htmlspecialchars($user['phone']); ?></small>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($user['country'])): ?>
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="bi bi-geo text-muted me-2"></i>
                                        <small><?php echo htmlspecialchars($user['country']); ?></small>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($user['language'])): ?>
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="bi bi-translate text-muted me-2"></i>
                                        <small>اللغة: <?php echo $user['language'] == 'EN' ? 'الإنجليزية' : 'العربية'; ?></small>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($user['status'])): ?>
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-circle-fill <?php echo $user['status'] == 1 ? 'text-success' : 'text-secondary'; ?> me-2" style="font-size: 8px;"></i>
                                        <small><?php echo $user['status'] == 1 ? 'نشط' : 'غير نشط'; ?></small>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($user['isInfluencer']) && $user['isInfluencer'] == 1): ?>
                                    <div class="mt-2">
                                        <span class="badge bg-primary">مؤثر</span>
                                        <?php if (isset($user['isInfluencerStatus'])): ?>
                                        <span class="badge <?php echo $user['isInfluencerStatus'] == 1 ? 'bg-success' : 'bg-warning'; ?>">
                                            <?php echo $user['isInfluencerStatus'] == 1 ? 'معتمد' : 'قيد الانتظار'; ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- <a href="../user/user.php?id=<?php echo (string)$user['_id']; ?>" class="btn btn-outline-secondary w-100">عرض ملف العميل</a> -->
                                <?php else: ?>
                                <div class="text-center py-3">
                                    <i class="bi bi-person-x text-muted" style="font-size: 2rem;"></i>
                                    <p class="mt-2 mb-0">معلومات العميل غير متوفرة</p>
                                </div>
                                            <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Shipping Method -->
                        <div class="card mt-4">
                            <div class="card-header d-flex align-items-center">
                                <i class="bi bi-truck me-2"></i>
                                طريقة الشحن
                            </div>
                            <div class="card-body">
                                <?php if (isset($shippingMethod) && !empty($shippingMethod)): ?>
                                <p class="fw-medium mb-1">
                                    <?php 
                                    // Display shipping method name in Arabic
                                    if (isset($shippingMethod['name'])) {
                                        if ($shippingMethod['name'] instanceof MongoDB\Model\BSONDocument) {
                                            echo htmlspecialchars($shippingMethod['name']['AR']);
                                        } else {
                                            echo htmlspecialchars(is_array($shippingMethod['name']) ? 
                                                implode(' / ', $shippingMethod['name']) : $shippingMethod['name']);
                                        }
                                    }
                                    ?>
                                </p>
                                <p class="small text-muted mb-1">
                                    <?php 
                                    if (isset($shippingMethod['type'])) {
                                        $typeArabic = [
                                            'fixed' => 'ثابت',
                                            'variable' => 'متغير',
                                            'free' => 'مجاني',
                                            'per_kilo' => 'لكل كيلو'
                                        ];
                                        echo 'النوع: ' . (isset($typeArabic[$shippingMethod['type']]) ? 
                                            $typeArabic[$shippingMethod['type']] : $shippingMethod['type']);
                                    }
                                    ?>
                                </p>
                                <p class="small text-muted mb-0">
                                    <?php echo isset($shippingMethod['status']) && $shippingMethod['status'] == 1 ? 
                                        '<span class="badge bg-success">نشط</span>' : 
                                        '<span class="badge bg-secondary">غير نشط</span>'; ?>
                                </p>
                                <?php else: ?>
                                <p class="fw-medium mb-1">معلومات الشحن غير متوفرة</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Google Maps API -->
    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBXZtXZeyYHIcqTL0AV7XDKlcOzSuIVwx8"></script>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script>
        // Toggle product details
        document.querySelectorAll('.toggle-details').forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-product');
                const detailsElement = document.getElementById(`${productId}-details`);
                
                if (detailsElement.style.display === 'block') {
                    detailsElement.style.display = 'none';
                    this.querySelector('i').classList.remove('bi-chevron-up');
                    this.querySelector('i').classList.add('bi-chevron-down');
                } else {
                    detailsElement.style.display = 'block';
                    this.querySelector('i').classList.remove('bi-chevron-down');
                    this.querySelector('i').classList.add('bi-chevron-up');
                }
            });
        });
        
        // Initialize Google Map
        function initMap() {
            // Get coordinates from PHP
            const lat = <?php echo isset($orderData['shippingAddress']['coordinates']['lat']) ? $orderData['shippingAddress']['coordinates']['lat'] : 0; ?>;
            const lng = <?php echo isset($orderData['shippingAddress']['coordinates']['lng']) ? $orderData['shippingAddress']['coordinates']['lng'] : 0; ?>;
            
            // Create map
            const mapOptions = {
                center: { lat: lat, lng: lng },
                zoom: 15,
                mapTypeId: google.maps.MapTypeId.ROADMAP,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: false
            };
            
            const map = new google.maps.Map(document.getElementById('map'), mapOptions);
            
            // Add marker
            const marker = new google.maps.Marker({
                position: { lat: lat, lng: lng },
                map: map,
                title: '<?php echo isset($orderData['shippingAddress']['name']) ? addslashes(htmlspecialchars($orderData['shippingAddress']['name'])) : "Shipping Location"; ?>'
            });
            
            // Add info window
            const infoContent = `
                <div style="padding: 10px; max-width: 200px;">
                    <p style="font-weight: bold; margin-bottom: 5px;"><?php echo isset($orderData['shippingAddress']['name']) ? addslashes(htmlspecialchars($orderData['shippingAddress']['name'])) : ""; ?></p>
                    <p style="margin-bottom: 5px;"><?php echo isset($orderData['shippingAddress']['address']) ? addslashes(htmlspecialchars($orderData['shippingAddress']['address'])) : ""; ?></p>
                    <p style="margin-bottom: 0;"><?php echo isset($orderData['shippingAddress']['city']) ? addslashes(htmlspecialchars($orderData['shippingAddress']['city'])) : ""; ?>, 
                       <?php echo isset($orderData['shippingAddress']['state']) ? addslashes(htmlspecialchars($orderData['shippingAddress']['state'])) : ""; ?></p>
</div>
            `;
            
            const infoWindow = new google.maps.InfoWindow({
                content: infoContent
            });
            
            // Open info window when marker is clicked
            marker.addListener('click', function() {
                infoWindow.open(map, marker);
            });
            
            // Open info window by default
            infoWindow.open(map, marker);
        }
        
        // Initialize map when page loads
        window.onload = function() {
            initMap();
        };
    </script>

