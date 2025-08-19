<?php

require_once realpath(__DIR__ . '/../../../models/Country.php');
require_once realpath(__DIR__ . '/../../../models/PaymentMethod.php');
require_once realpath(__DIR__ . '/../../../models/ShippingMethod.php');

require_once realpath(__DIR__ . '/../../../models/Localization.php');
$time = time();
$currentDateTime = date('Y-m-d H:i:s');

if (isset($_POST['add'])) {
    $localization = new Localization($_POST['nameAr'], $_POST['nameEn']);
    $localizationCurrency = new Localization($_POST['currencyAr'], $_POST['currencyEn']);
    try {
        $insert_arr = array(
            'name' => $localization->toArray(),
            'currency' => $localizationCurrency->toArray(),
            'default' => 0,
            'created_at' => $currentDateTime,
            'updated_at' => $currentDateTime
        );

        if (!empty($_FILES['image']['name'])) {
            $img = upload_images('image', '../images/countries/', $time . rand(0, 9) . '_main');
            $insert_arr['image'] = 'countries/' . $img;
        } else {
            $insert_arr['image'] = null;
        }

        // Add free delivery days if selected
        if (isset($_POST['free_delivery_days']) && !empty($_POST['free_delivery_days'])) {
            $insert_arr['free_delivery_days'] = array_map('intval', $_POST['free_delivery_days']);
        }

        $inserted_id = Country::insertCountry($mongoDBConnection, $insert_arr);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&details=' . $inserted_id . '&success=1" />';
        die;
    } catch (Exception $e) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }
}


if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    Country::deleteCountry($mongoDBConnection, $condition, $id);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&success=2" />';
    die;
}

if (isset($_POST['edit_country'])) {
    $id = $_POST['edit_country'];
    $localization = new Localization($_POST['nameAr'], $_POST['nameEn']);
    $localizationCurrency = new Localization($_POST['currencyAr'], $_POST['currencyEn']);

    $update_arr = array(
        'name' => $localization->toArray(),
        'currency' => $localizationCurrency->toArray(),
        'updated_at' => $currentDateTime
    );

    if (!empty($_FILES['image']['name'])) {
        $img = upload_images('image', '../images/countries/', $time . rand(0, 9) . '_main');
        $update_arr['image'] = 'countries/' . $img;
    }

    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    Country::updateData($mongoDBConnection, $condition, $update_arr);

    // Handle default country setting
    if (isset($_POST['is_default']) && $_POST['is_default'] == 1) {
        Country::setDefaultCountry($mongoDBConnection, $id);
    }

    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&details=' . $id . '&success=1" />';
    die;
}

// Handle setting default country directly
if (isset($_POST['set_default_country'])) {
    $countryId = $_POST['set_default_country'];
    Country::setDefaultCountry($mongoDBConnection, $countryId);
    echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&details=' . $countryId . '&success=1" />';
    die;
}

// Add country details page handling
if (isset($_GET['details'])) {
    $id = $_GET['details'];
    $condition = ['_id' => new MongoDB\BSON\ObjectId($id)];
    $country = Country::getCountryByCondition($mongoDBConnection, $condition)[0];
    
    if (!$country) {
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&error=1" />';
        die;
    }

    // Handle payment method updates
    if (isset($_POST['update_payment_methods'])) {
        $payment_methods = isset($_POST['payment_methods']) ? $_POST['payment_methods'] : [];
        // Convert string IDs to MongoDB ObjectIds
        $payment_methods = array_map(function($id) {
            return new MongoDB\BSON\ObjectId($id);
        }, $payment_methods);
        $update_arr = ['payment_methods' => $payment_methods];
        Country::updateData($mongoDBConnection, $condition, $update_arr, $id);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&details=' . $id . '&success=1" />';
        die;
    }
    // print_r($_POST);die;
    // Handle shipping method updates
    if (isset($_POST['update_shipping_methods'])) {
        $shipping_methods = [];
        if (isset($_POST['shipping_methods']) && !empty($_POST['shipping_methods'])) {
            $methods = json_decode($_POST['shipping_methods'], true);
            if (is_array($methods)) {
                foreach ($methods as $method) {
                    $shipping_methods[] = [
                        'method_id' => new MongoDB\BSON\ObjectId($method['id']),
                        'price' => (float)$method['price'],
                        'delivery_time_min' => (int)$method['delivery_time_min'],
                        'delivery_time_max' => (int)$method['delivery_time_max']
                    ];
                }
            }
        }
        $update_arr = ['shipping_methods' => $shipping_methods];
        Country::updateData($mongoDBConnection, $condition, $update_arr, $id);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&details=' . $id . '&success=1" />';
        die;
    }

    // Handle free delivery days updates
    if (isset($_POST['update_free_delivery_days'])) {
        $free_delivery_days = isset($_POST['free_delivery_days']) ? $_POST['free_delivery_days'] : [];
        // Convert to integers
        $free_delivery_days = array_map('intval', $free_delivery_days);
        Country::updateFreeDeliveryDays($mongoDBConnection, $id, $free_delivery_days);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&details=' . $id . '&success=1" />';
        die;
    }

    // Handle add free delivery period
    if (isset($_POST['add_free_delivery_period'])) {
        $startDate = $_POST['start_date'];
        $endDate = $_POST['end_date'];
        $description = $_POST['description'] ?? '';
        
        if (!empty($startDate) && !empty($endDate)) {
            Country::addFreeDeliveryPeriod($mongoDBConnection, $id, $startDate, $endDate, $description);
        }
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&details=' . $id . '&success=1" />';
        die;
    }

    // Handle remove free delivery period
    if (isset($_POST['remove_free_delivery_period'])) {
        $periodIndex = (int)$_POST['remove_free_delivery_period'];
        Country::removeFreeDeliveryPeriod($mongoDBConnection, $id, $periodIndex);
        echo '<meta http-equiv="refresh" content="0;URL=index.php?cmd=' . $_GET["cmd"] . '&details=' . $id . '&success=1" />';
        die;
    }
    
    // Get all available payment methods
    $all_payment_methods = PaymentMethod::getBPaymentMethodByCondition($mongoDBConnection, []);
    $country_payment_methods = isset($country['payment_methods']) ? $country['payment_methods'] : [];
    
    // Get all available shipping methods
    $all_shipping_methods = ShippingMethod::getShippingMethodByCondition($mongoDBConnection, []);
    $country_shipping_methods = isset($country['shipping_methods']) ? $country['shipping_methods'] : [];
    
    // Convert BSONArray to regular PHP array of ObjectIds
    $country_payment_methods_array = [];
    if ($country_payment_methods instanceof MongoDB\Model\BSONArray) {
        foreach ($country_payment_methods as $method) {
            $country_payment_methods_array[] = $method;
        }
    } else {
        $country_payment_methods_array = $country_payment_methods;
    }
    
    // Display country details page
    ?>
    <div class="page-header">
        <div class="page-header-content header-elements-lg-inline">
            <div class="page-title d-flex">
                <h4><i class="icon-earth mr-2"></i> <span class="font-weight-semibold">تفاصيل البلد</span> - <?php echo $country['name']['AR']; ?></h4>
                <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
            </div>
            <div class="header-elements d-none mb-3 mb-lg-0">
                <div class="d-flex justify-content-center">
                    <button type="button" class="btn btn-outline-primary btn-float mr-2" data-toggle="modal" data-target="#edit_country_modal">
                        <i class="icon-pencil"></i> <span>تعديل البلد</span>
                    </button>
                    <a href="index.php?cmd=<?php echo $_GET['cmd']; ?>" class="btn btn-outline-primary btn-float text-primary">
                        <i class="icon-arrow-right8"></i> <span>عودة للقائمة</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="content pt-0">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 text-center">
                        <?php if ($country['image'] != null): ?>
                            <img src="../images/<?php echo $country['image']; ?>" alt="<?php echo $country['name']['AR']; ?>" 
                                class="img-fluid rounded mb-3" style="max-height: 200px;">
                        <?php else: ?>
                            <div class="bg-light p-3 rounded text-muted mb-3">
                                <i class="icon-image2 icon-3x opacity-75"></i>
                                <div>لا توجد صورة</div>
                            </div>
                        <?php endif; ?>
                        <h4 class="font-weight-semibold mt-1"><?php echo $country['name']['AR']; ?></h4>
                        <h6 class="text-muted mb-3"><?php echo $country['name']['EN']; ?></h6>
                        
                        <?php if (isset($country['default']) && $country['default'] == 1): ?>
                            <span class="badge badge-success badge-pill">البلد الافتراضي</span>
                        <?php else: ?>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="set_default_country" value="<?php echo $country['_id']; ?>">
                                <button type="submit" class="btn btn-outline-success btn-sm">
                                    تعيين كبلد افتراضي
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-md-8">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card card-body border-top-primary mb-3">
                                    <div class="d-sm-flex align-item-sm-center flex-sm-nowrap">
                                        <div>
                                            <h6 class="font-weight-semibold">معلومات العملة</h6>
                                            <ul class="list list-unstyled mb-0">
                                                <li>العملة بالعربي: <span class="font-weight-semibold"><?php echo $country['currency']['AR']; ?></span></li>
                                                <li>العملة بالإنجليزي: <span class="font-weight-semibold"><?php echo $country['currency']['EN']; ?></span></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="card card-body border-top-success mb-3">
                                    <div class="d-sm-flex align-item-sm-center flex-sm-nowrap">
                                        <div>
                                            <h6 class="font-weight-semibold">بيانات إضافية</h6>
                                            <ul class="list list-unstyled mb-0">
                                                <li>تاريخ الإنشاء: <span class="font-weight-semibold"><?php echo isset($country['created_at']) ? $country['created_at'] : 'غير محدد'; ?></span></li>
                                                <li>آخر تحديث: <span class="font-weight-semibold"><?php echo isset($country['updated_at']) ? $country['updated_at'] : 'غير محدد'; ?></span></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card card-body border-top-info mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="font-weight-semibold mb-0">وسائل الدفع</h6>
                                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#payment_methods_modal">
                                    <i class="icon-plus3 mr-1"></i> إدارة وسائل الدفع
                                </button>
                            </div>
                            <div class="row">
                                <?php
                                if (!empty($country_payment_methods)):
                                    $methods = PaymentMethod::getBPaymentMethodByCondition($mongoDBConnection, ['_id' => ['$in' => $country_payment_methods]]);
                                    foreach ($methods as $method): ?>
                                        <div class="col-md-6 col-lg-4">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="icon-credit-card text-primary mr-2"></i>
                                                <span><?php echo $method['name']['AR']; ?></span>
                                            </div>
                                        </div>
                                    <?php endforeach;
                                else: ?>
                                    <div class="col-12">
                                        <div class="alert alert-info mb-0">
                                            <i class="icon-info22 mr-2"></i> لم يتم تحديد وسائل دفع لهذا البلد
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="card card-body border-top-info mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="font-weight-semibold mb-0">وسائل الشحن</h6>
                                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#shipping_methods_modal">
                                    <i class="icon-plus3 mr-1"></i> إدارة وسائل الشحن
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>وسيلة الشحن</th>
                                            <th>نوع السعر</th>
                                            <th>السعر</th>
                                            <th>وقت التوصيل</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($country_shipping_methods)): 
                                            foreach ($country_shipping_methods as $shipping): 
                                                $shippingMethod = ShippingMethod::getShippingMethodByCondition($mongoDBConnection, ['_id' => $shipping['method_id']]);
                                                if (!empty($shippingMethod)):
                                                    $typeText = $shippingMethod[0]['type'] == 'fixed' ? 'ثابت' : 'لكل كيلو';
                                        ?>
                                            <tr>
                                                <td><?php echo $shippingMethod[0]['name']['AR']; ?></td>
                                                <td><?php echo $typeText; ?></td>
                                                <td><?php echo $shipping['price'] . ($shippingMethod[0]['type'] == 'per_kilo' ? ' / كجم' : ''); ?></td>
                                                <td>
                                                    <?php if (isset($shipping['delivery_time_min']) && isset($shipping['delivery_time_max'])): ?>
                                                        من <?php echo $shipping['delivery_time_min']; ?> إلى <?php echo $shipping['delivery_time_max']; ?> ساعة
                                                    <?php else: ?>
                                                        غير محدد
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endif; endforeach; endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Free Delivery Settings -->
                        <div class="card card-body border-top-warning mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="font-weight-semibold mb-0">إعدادات التوصيل المجاني</h6>
                                <div>
                                    <button type="button" class="btn btn-primary btn-sm mr-2" data-toggle="modal" data-target="#free_delivery_days_modal">
                                        <i class="icon-calendar3 mr-1"></i> إدارة أيام التوصيل المجاني
                                    </button>
                                    <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#free_delivery_periods_modal">
                                        <i class="icon-calendar22 mr-1"></i> إدارة فترات التوصيل المجاني
                                    </button>
                    </div>
                </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="font-weight-semibold text-primary mb-2">الأيام الأسبوعية للتوصيل المجاني</h6>
                                    <?php 
                                    $country_free_delivery_days = isset($country['free_delivery_days']) ? $country['free_delivery_days'] : [];
                                    $days_names = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
                                    
                                    if (!empty($country_free_delivery_days)):
                                        $country_free_delivery_days_array = [];
                                        if ($country_free_delivery_days instanceof MongoDB\Model\BSONArray) {
                                            foreach ($country_free_delivery_days as $day) {
                                                $country_free_delivery_days_array[] = $day;
                                            }
                                        } else {
                                            $country_free_delivery_days_array = $country_free_delivery_days;
                                        }
                                        
                                        foreach ($country_free_delivery_days_array as $day): ?>
                                            <span class="badge badge-success mr-1 mb-1"><?php echo $days_names[$day]; ?></span>
                                        <?php endforeach;
                                    else: ?>
                                        <div class="alert alert-light mb-0">
                                            <i class="icon-info22 mr-2"></i> لم يتم تحديد أيام للتوصيل المجاني
            </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-6">
                                    <h6 class="font-weight-semibold text-success mb-2">فترات التوصيل المجاني</h6>
                                    <?php 
                                    $country_free_delivery_periods = isset($country['free_delivery_periods']) ? $country['free_delivery_periods'] : [];
                                    
                                    if (!empty($country_free_delivery_periods)):
                                        foreach ($country_free_delivery_periods as $index => $period): ?>
                                            <div class="card border-success mb-2">
                                                <div class="card-body p-2">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div>
                                                            <small class="text-muted">من:</small> <strong><?php echo $period['start_date']; ?></strong><br>
                                                            <small class="text-muted">إلى:</small> <strong><?php echo $period['end_date']; ?></strong>
                                                            <?php if (!empty($period['description'])): ?>
                                                                <br><small class="text-info"><?php echo $period['description']; ?></small>
                                                            <?php endif; ?>
                                                        </div>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="remove_free_delivery_period" value="<?php echo $index; ?>">
                                                            <button type="submit" class="btn btn-outline-danger btn-sm" 
                                                                onclick="return confirm('هل أنت متأكد من حذف هذه الفترة؟')">
                                                                <i class="icon-cross2"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach;
                                    else: ?>
                                        <div class="alert alert-light mb-0">
                                            <i class="icon-info22 mr-2"></i> لم يتم تحديد فترات للتوصيل المجاني
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Methods Modal -->
    <div id="payment_methods_modal" class="modal fade" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إدارة وسائل الدفع</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="font-weight-semibold">وسائل الدفع المتاحة</label>
                            <div class="border rounded p-3" style="max-height: 300px; overflow-y: auto;">
                                <?php foreach ($all_payment_methods as $method): ?>
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" class="custom-control-input" name="payment_methods[]" 
                                            id="payment_method_<?php echo $method['_id']->__toString(); ?>" 
                                            value="<?php echo $method['_id']->__toString(); ?>"
                                            <?php 
                                            $isChecked = false;
                                            foreach ($country_payment_methods_array as $countryMethod) {
                                                if ($countryMethod->__toString() === $method['_id']->__toString()) {
                                                    $isChecked = true;
                                                    break;
                                                }
                                            }
                                            echo $isChecked ? 'checked' : '';
                                            ?>>
                                        <label class="custom-control-label" for="payment_method_<?php echo $method['_id']->__toString(); ?>">
                                            <?php echo $method['name']['AR']; ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                        <button type="submit" name="update_payment_methods" class="btn btn-primary">حفظ التغييرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Shipping Methods Modal -->
    <div id="shipping_methods_modal" class="modal fade" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إدارة وسائل الشحن</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="font-weight-semibold">وسائل الشحن المتاحة</label>
                            <div class="border rounded p-3" style="max-height: 300px; overflow-y: auto;">
                                <?php foreach ($all_shipping_methods as $method): 
                                    $existingMethod = null;
                                    foreach ($country_shipping_methods as $shipping) {
                                        if ($shipping['method_id']->__toString() === $method['_id']->__toString()) {
                                            $existingMethod = $shipping;
                                            break;
                                        }
                                    }
                                ?>
                                    <div class="card mb-3">
                                        <div class="card-body">
                                            <div class="custom-control custom-checkbox mb-2">
                                                <input type="checkbox" class="custom-control-input shipping-method-checkbox" 
                                                    id="shipping_method_<?php echo $method['_id']->__toString(); ?>" 
                                                    data-id="<?php echo $method['_id']->__toString(); ?>"
                                                    data-type="<?php echo $method['type']; ?>"
                                                    <?php echo $existingMethod ? 'checked' : ''; ?>>
                                                <label class="custom-control-label" for="shipping_method_<?php echo $method['_id']->__toString(); ?>">
                                                    <?php echo $method['name']['AR']; ?>
                                                    <small class="text-muted">(<?php echo $method['type'] == 'fixed' ? 'ثابت' : 'لكل كيلو'; ?>)</small>
                                                </label>
                                            </div>
                                            <div class="shipping-method-details" style="display: <?php echo $existingMethod ? 'block' : 'none'; ?>">
                                                <div class="form-group row">
                                                        <div class="col-sm-12 mb-2">
                                                        <div class="custom-control custom-checkbox">
                                                            <input type="checkbox" class="custom-control-input is-free-shipping" 
                                                                id="is_free_<?php echo $method['_id']->__toString(); ?>"
                                                                <?php echo ($existingMethod && $existingMethod['price'] == 0) ? 'checked' : ''; ?>>
                                                            <label class="custom-control-label" for="is_free_<?php echo $method['_id']->__toString(); ?>">
                                                                شحن مجاني
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <label class="col-form-label col-sm-4">السعر <?php echo $method['type'] == 'per_kilo' ? '/ كجم' : ''; ?></label>
                                                    <div class="col-sm-8">
                                                        <input type="number" step="0.01" class="form-control shipping-price" 
                                                            value="<?php echo $existingMethod ? $existingMethod['price'] : ''; ?>"
                                                            <?php echo ($existingMethod && $existingMethod['price'] == 0) ? 'disabled' : ''; ?>
                                                            placeholder="السعر">
                                                    </div>
                                                </div>
                                                <div class="form-group row">
                                                    <label class="col-form-label col-sm-4">الحد الأدنى للوقت (ساعة)</label>
                                                    <div class="col-sm-8">
                                                        <input type="number" class="form-control shipping-time-min" 
                                                            value="<?php echo $existingMethod ? $existingMethod['delivery_time_min'] : ''; ?>"
                                                            placeholder="الحد الأدنى للوقت">
                                                    </div>
                                                </div>
                                                <div class="form-group row">
                                                    <label class="col-form-label col-sm-4">الحد الأقصى للوقت (ساعة)</label>
                                                    <div class="col-sm-8">
                                                        <input type="number" class="form-control shipping-time-max" 
                                                            value="<?php echo $existingMethod ? $existingMethod['delivery_time_max'] : ''; ?>"
                                                            placeholder="الحد الأقصى للوقت">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                        <button type="submit" name="update_shipping_methods" class="btn btn-primary">حفظ التغييرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Free Delivery Days Modal -->
    <div id="free_delivery_days_modal" class="modal fade" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إدارة أيام التوصيل المجاني</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="font-weight-semibold">اختر الأيام التي سيكون فيها التوصيل مجاني</label>
                            <div class="border rounded p-3">
                                <?php 
                                $days = [
                                    0 => 'الأحد',
                                    1 => 'الإثنين', 
                                    2 => 'الثلاثاء',
                                    3 => 'الأربعاء',
                                    4 => 'الخميس',
                                    5 => 'الجمعة',
                                    6 => 'السبت'
                                ];
                                
                                foreach ($days as $dayIndex => $dayName): 
                                    $isChecked = false;
                                    if (!empty($country_free_delivery_days)) {
                                        $country_free_delivery_days_array = [];
                                        if ($country_free_delivery_days instanceof MongoDB\Model\BSONArray) {
                                            foreach ($country_free_delivery_days as $day) {
                                                $country_free_delivery_days_array[] = $day;
                                            }
                                        } else {
                                            $country_free_delivery_days_array = $country_free_delivery_days;
                                        }
                                        $isChecked = in_array($dayIndex, $country_free_delivery_days_array);
                                    }
                                ?>
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" class="custom-control-input" name="free_delivery_days[]" 
                                            id="free_day_<?php echo $dayIndex; ?>" 
                                            value="<?php echo $dayIndex; ?>"
                                            <?php echo $isChecked ? 'checked' : ''; ?>>
                                        <label class="custom-control-label" for="free_day_<?php echo $dayIndex; ?>">
                                            <?php echo $dayName; ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                        <button type="submit" name="update_free_delivery_days" class="btn btn-primary">حفظ التغييرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Free Delivery Periods Modal -->
    <div id="free_delivery_periods_modal" class="modal fade" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">إدارة فترات التوصيل المجاني</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="font-weight-semibold mb-0">إضافة فترة جديدة للتوصيل المجاني</h6>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="form-group row">
                                    <label class="col-form-label col-sm-3">تاريخ البداية</label>
                                    <div class="col-sm-9">
                                        <input type="date" name="start_date" required class="form-control"
                                            placeholder="تاريخ البداية">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-form-label col-sm-3">تاريخ النهاية</label>
                                    <div class="col-sm-9">
                                        <input type="date" name="end_date" required class="form-control"
                                            placeholder="تاريخ النهاية">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <label class="col-form-label col-sm-3">الوصف (اختياري)</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="description" class="form-control"
                                            placeholder="مثال: عرض رمضان، عرض الصيف...">
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <div class="col-sm-9 offset-sm-3">
                                        <button type="submit" name="add_free_delivery_period" class="btn btn-success">
                                            <i class="icon-plus3 mr-1"></i> إضافة الفترة
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php if (!empty($country_free_delivery_periods)): ?>
                        <div class="card mt-3">
                            <div class="card-header">
                                <h6 class="font-weight-semibold mb-0">الفترات الحالية</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>تاريخ البداية</th>
                                                <th>تاريخ النهاية</th>
                                                <th>الوصف</th>
                                                <th>تاريخ الإضافة</th>
                                                <th>العمليات</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($country_free_delivery_periods as $index => $period): ?>
                                                <tr>
                                                    <td><?php echo $period['start_date']; ?></td>
                                                    <td><?php echo $period['end_date']; ?></td>
                                                    <td><?php echo $period['description'] ?? '-'; ?></td>
                                                    <td><?php echo isset($period['created_at']) ? date('Y-m-d', strtotime($period['created_at'])) : '-'; ?></td>
                                                    <td>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="remove_free_delivery_period" value="<?php echo $index; ?>">
                                                            <button type="submit" class="btn btn-outline-danger btn-sm" 
                                                                onclick="return confirm('هل أنت متأكد من حذف هذه الفترة؟')">
                                                                <i class="icon-trash"></i> حذف
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Country Modal -->
    <div id="edit_country_modal" class="modal fade" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">تعديل معلومات البلد</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="edit_country" value="<?php echo $id; ?>">
                    <div class="modal-body">
                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">الاسم بالعربي</label>
                            <div class="col-sm-9">
                                <input type="text" name="nameAr" value="<?php echo $country['name']['AR']; ?>" required class="form-control"
                                    placeholder="الاسم بالعربي">
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">الاسم بالانجليزي</label>
                            <div class="col-sm-9">
                                <input type="text" name="nameEn" value="<?php echo $country['name']['EN']; ?>" required class="form-control"
                                    placeholder="الاسم بالانجليزي">
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">العملة بالعربي</label>
                            <div class="col-sm-9">
                                <input type="text" name="currencyAr" value="<?php echo $country['currency']['AR']; ?>" required class="form-control"
                                    placeholder="العملة بالعربي">
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">العملة بالانجليزي</label>
                            <div class="col-sm-9">
                                <input type="text" name="currencyEn" value="<?php echo $country['currency']['EN']; ?>" required class="form-control"
                                    placeholder="العملة بالانجليزي">
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-form-label col-sm-3">علم البلد</label>
                            <div class="col-sm-9">
                                <?php if ($country['image'] != null): ?>
                                    <div class="mb-3">
                                        <img src="../images/<?php echo $country['image']; ?>" alt="<?php echo $country['name']['AR']; ?>" 
                                            class="img-fluid rounded" style="max-height: 100px;">
                                    </div>
                                <?php endif; ?>
                                <label class="custom-file">
                                    <input type="file" name="image" class="custom-file-input" accept="image/*" onchange="handleFileChange(this)">
                                    <span class="custom-file-label">اختر صورة جديدة</span>
                                </label>
                                <img id="previewImage" src="#" alt="Preview Image" style="display: none; max-width: 100%; height: auto;">
                            </div>
                        </div>

                        <div class="form-group row">
                            <div class="col-sm-9 offset-sm-3">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="is_default" name="is_default" value="1"
                                        <?php echo (isset($country['default']) && $country['default'] == 1) ? 'checked' : ''; ?>>
                                    <label class="custom-control-label" for="is_default">تعيين كبلد افتراضي</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                        <button type="submit" class="btn btn-primary">حفظ التغييرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            // Handle shipping method selection - only one can be selected
            $('.shipping-method-checkbox').change(function() {
                if ($(this).is(':checked')) {
                    // Uncheck all other shipping methods
                    $('.shipping-method-checkbox').not(this).prop('checked', false);
                    $('.shipping-method-checkbox').not(this).closest('.card-body').find('.shipping-method-details').hide();
                }
                
                var detailsDiv = $(this).closest('.card-body').find('.shipping-method-details');
                if ($(this).is(':checked')) {
                    detailsDiv.show();
                } else {
                    detailsDiv.hide();
                }
            });

            // Add handler for free shipping checkbox
            $('.is-free-shipping').change(function() {
                var priceInput = $(this).closest('.shipping-method-details').find('.shipping-price');
                if ($(this).is(':checked')) {
                    priceInput.val(0);
                    priceInput.prop('disabled', true);
                } else {
                    priceInput.prop('disabled', false);
                }
            });

            $('form').submit(function(e) {
                // Enable disabled inputs before submit to include their values
                $('.shipping-price:disabled').prop('disabled', false);
                
                var shippingMethods = [];
                var selectedMethod = $('.shipping-method-checkbox:checked');
                
                if (selectedMethod.length > 0) {
                    var cardBody = selectedMethod.closest('.card-body');
                    shippingMethods.push({
                        id: selectedMethod.data('id'),
                        price: cardBody.find('.shipping-price').val(),
                        delivery_time_min: cardBody.find('.shipping-time-min').val(),
                        delivery_time_max: cardBody.find('.shipping-time-max').val()
                    });
                }
                
                // Add hidden input with shipping methods data
                $('<input>').attr({
                    type: 'hidden',
                    name: 'shipping_methods',
                    value: JSON.stringify(shippingMethods)
                }).appendTo(this);
            });

            // Add validation for date ranges in free delivery periods
            $('input[name="start_date"], input[name="end_date"]').change(function() {
                var startDate = $('input[name="start_date"]').val();
                var endDate = $('input[name="end_date"]').val();
                
                if (startDate && endDate) {
                    if (new Date(startDate) > new Date(endDate)) {
                        alert('تاريخ البداية يجب أن يكون قبل تاريخ النهاية');
                        $(this).val('');
                    }
                }
            });
        });
    </script>
    
    <style>
        .border-top-warning {
            border-top: 3px solid #ff9800 !important;
        }
        
        .free-delivery-period-card {
            transition: all 0.3s ease;
        }
        
        .free-delivery-period-card:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .badge-success {
            background-color: #28a745;
        }
        
        .alert-light {
            background-color: #f8f9fa;
            border-color: #dee2e6;
            color: #6c757d;
        }
        
        .free-delivery-settings .card {
            margin-bottom: 0.5rem;
        }
        
        .free-delivery-days-display .badge {
            font-size: 0.875rem;
            padding: 0.375rem 0.75rem;
        }
    </style>
    <?php
    die;
}
?>

<script>
   $(document).ready(function () {
        $('#empTable').DataTable({
                autoWidth: false,
                dom: '<"datatable-header"fl><"datatable-scroll"t><"datatable-footer"ip>',
                language: {
                    url: 'assets/js/main/ar.json'
            },
            'processing': true,
            'serverSide': true,
            'serverMethod': 'post',
            'ajax': {
                'url': 'modules/ajax/countries/countries.php',
                'data': {
                    'cmd': '<?php echo $_GET['cmd']; ?>'
                }
            },
            'columns': [
                { data: 'image' },
                { data: 'name.AR' },
                { data: 'name.EN' },
                { data: 'currency.AR' },
                { data: 'currency.EN' },
                { data: 'default' },
                { data: 'actions' }
            ],
            'columnDefs': [
                {
                    'targets': [6], // index of the actions column
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                },
                {
                    'targets': [0], // index of the actions column
                    'searchable': false,
                    'orderable': false,
                    'className': 'dt-body-center'
                }
            ]
        });
    });
</script>


<div class="page-header">
    <div class="page-header-content header-elements-lg-inline">
        <div class="page-title d-flex">
            <h4><i class="icon-price-tags mr-2"></i> <span class="font-weight-semibold">بلاد المبيع</h4>
            <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
        </div>

        <div class="header-elements d-none mb-3 mb-lg-0">
            <div class="d-flex justify-content-center">
                <a href="#" data-toggle="modal" data-target="#add_popup" class="btn btn-link btn-float text-body"><i
                        class="icon-add"></i> <span>إضافة</span></a>
            </div>
        </div>
    </div>
</div>

<div class="content pt-0">
    <div class="card" style="padding: 10px;">

        <table id='empTable' class='display dataTable table datatable-basic table-bordered table-striped table-hover '
            style="width: 100%;">
            <thead>
                <tr>
                    <th>علم البلد</th>
                    <th>الاسم (ar)</th>
                    <th>الاسم (en)</th>
                    <th>العملة (ar)</th>
                    <th>العملة (en)</th>
                    <th>الافتراضي</th>
                    <th>العمليات</th>
                </tr>
            </thead>

        </table>

                                            </div>
                                                </div>

<div id="add_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">إضافة بلد</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form name="CMS_FORM" method="POST" enctype="multipart/form-data" class="form-horizontal ">
                <div class="modal-body">

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الاسم بالعربي</label>
                        <div class="col-sm-9">
                            <input type="text" name="nameAr" value="" required="" class="form-control"
                                placeholder="الاسم بالعربي">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الاسم بالانجليزي</label>
                        <div class="col-sm-9">
                            <input type="text" name="nameEn" value="" required="" class="form-control"
                                placeholder="الاسم بالانجليزي">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">العملة</label>
                        <div class="col-sm-9">
                            <input type="text" name="currencyAr" value="" required="" class="form-control"
                                placeholder="العملة">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">العملة بالانجليزي</label>
                        <div class="col-sm-9">
                            <input type="text" name="currencyEn" value="" required="" class="form-control"
                                placeholder="العملة بالانجليزي">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الصورة</label>
                        <div class="col-sm-9">
                            <label class="custom-file">
                                <input type="file" name="image" class="custom-file-input" required
                                    onchange="handleFileChange(this)">
                                <span class="custom-file-label">اختر صورة</span>
                                                </label>
                            <img id="previewImage" src="#" alt="Preview Image"
                                style="display: none; max-width: 100%; height: auto;">
                        </div>
                                            </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الأيام المجانية (اختياري)</label>
                        <div class="col-sm-9">
                            <div class="border rounded p-3" style="max-height: 150px; overflow-y: auto;">
                                <?php 
                                $add_days = [
                                    0 => 'الأحد',
                                    1 => 'الإثنين', 
                                    2 => 'الثلاثاء',
                                    3 => 'الأربعاء',
                                    4 => 'الخميس',
                                    5 => 'الجمعة',
                                    6 => 'السبت'
                                ];
                                
                                foreach ($add_days as $dayIndex => $dayName): ?>
                                    <div class="custom-control custom-checkbox mb-1">
                                        <input type="checkbox" class="custom-control-input" name="free_delivery_days[]" 
                                            id="add_free_day_<?php echo $dayIndex; ?>" 
                                            value="<?php echo $dayIndex; ?>">
                                        <label class="custom-control-label" for="add_free_day_<?php echo $dayIndex; ?>">
                                            <?php echo $dayName; ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <small class="text-muted">يمكنك اختيار الأيام التي سيكون فيها التوصيل مجاني دائماً</small>
                        </div>
                    </div>
                                        </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                    <button type="submit" name="add" value="1" class="btn btn-primary">إضافة بلد</button>
                </div>
            </form>
        </div>
                                </div>
                                    </div>
<!-- Edit Modal -->
<div id="edit_popup" class="modal fade" data-keyboard="false" data-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">تعديل بلد</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                            </div>
            <form id="edit_form" method="POST" enctype="multipart/form-data" class="form-horizontal">
                <input type="hidden" name="edit" id="edit_id">
                <div class="modal-body">
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الاسم بالعربي</label>
                        <div class="col-sm-9">
                            <input type="text" name="nameAr" id="edit_nameAr" required class="form-control"
                                placeholder="الاسم بالعربي">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الاسم بالانجليزي</label>
                        <div class="col-sm-9">
                            <input type="text" name="nameEn" id="edit_nameEn" required class="form-control"
                                placeholder="الاسم بالانجليزي">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">الصورة</label>
                        <div class="col-sm-9">
                            <label class="custom-file">
                                <input type="file" name="image" id="edit_image" class="custom-file-input"
                                    onchange="handleFileChange(this)">
                                <span class="custom-file-label">اختر صورة</span>
                            </label>
                            <img id="edit_previewImage" src="#" alt="Preview Image"
                                style="display: none; max-width: 100%; height: auto;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-dismiss="modal">إغلاق</button>
                    <button type="submit" class="btn btn-primary">تعديل</button>
                </div>
            </form>
        </div>
    </div>
</div>
