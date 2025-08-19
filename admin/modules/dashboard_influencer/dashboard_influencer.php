<?php
require_once '../models/Coupon.php';
require_once '../models/Order.php';
require_once '../models/InfluencersPayment.php';
require_once '../models/Country.php';


$id = new MongoDB\BSON\ObjectID($_SESSION['user_id']);
$coupon = Coupon::getCouponArrayByCondition($mongoDBConnection, ['userId' => $id]);
$couponData = $coupon[0];
$couponCode = $couponData['code'];
$orders = Order::getOrderByCondition($mongoDBConnection, ['coupons' => $couponData['_id']]);
$withdrawRequests = InfluencersPayment::getInfluencersPaymentArrayByCondition($mongoDBConnection, ['user_id' => (string) $id]);

$totalDiscountByCountry = [];
foreach ($orders as $order) {
    if (isset($order['completedAt'], $order['Country_sale_id']) && $order['completedAt'] instanceof MongoDB\BSON\UTCDateTime) {
        $countrySaleId = (string) $order['Country_sale_id'];
        $completedAt = $order['completedAt']->toDateTime();
        $currentDate = new DateTime();
        $completedAt->modify('+15 days');

        if ($currentDate > $completedAt) {
            $totalDiscountByCountry[$countrySaleId] = ($totalDiscountByCountry[$countrySaleId] ?? 0) + ($order['totalCouponDiscount'] ?? 0);
        }
    }
}

$totalWithdrawByCountry = [];
foreach ($withdrawRequests as $request) {
    if (isset($request['Country_sale_id'], $request['amount'])) {
        $countrySaleId = (string) $request['Country_sale_id']; // تحويل إلى سلسلة
        $totalWithdrawByCountry[$countrySaleId] = ($totalWithdrawByCountry[$countrySaleId] ?? 0) + $request['amount'];
    }
}


$availableRewardsByCountry = [];

foreach ($totalDiscountByCountry as $countrySaleId => $totalDiscount) {
    $totalWithdraw = $totalWithdrawByCountry[$countrySaleId] ?? 0;
    $availableRewardsByCountry[$countrySaleId] = $totalDiscount - $totalWithdraw;
}
$countryIds = array_keys($availableRewardsByCountry);

$objectIds = array_map(function ($id) {
    return new MongoDB\BSON\ObjectId($id);
}, $countryIds);

$countryCondition = ['_id' => ['$in' => $objectIds]];

$countries = Country::getCountryByCondition($mongoDBConnection, $countryCondition);
$countryNames = [];
foreach ($countries as $country) {
    $countryNames[(string) $country['_id']] = $country['name'];
}

if (isset($_POST['add'])) {
    $amount = $_POST['amount'];
    $userId = $_SESSION['user_id'];
    $countrySaleId = $_POST['countrySaleId'];
    $currentDateTime = date('Y-m-d H:i:s');

    if ($amount <= ($availableRewardsByCountry[$countrySaleId] ?? 0)) {
        $data = [
            'user_id' => $userId,
            'Country_sale_id' => $countrySaleId,
            'amount' => (float) $amount,
            'status' => 'pending',
            'created_at' => $currentDateTime,
        ];
        InfluencersPayment::insertInfluencersPayment($mongoDBConnection, $data);
        echo '<meta http-equiv="refresh" content="0;URL=indexMarketer.php?success=1" />';
    } else {
        echo json_encode(['success' => false, 'message' => 'المبلغ المدخل أكبر من المكافآت المتاحة لهذا البلد.']);
    }
    exit;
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
            processing: true,
            serverSide: true,
            serverMethod: 'post',
            ajax: {
                url: 'modules/ajax/Influencers/Influencer.php',
                data: {
                    cmd: '<?php echo $_GET['cmd']; ?>'
                }
            },
            columns: [
                { data: 'name_country' },
                { data: 'amount' },
                { data: 'created_at' },
                { data: 'status' },
            ],
            order: [[2, 'desc']],
            searching: false,

            columnDefs: [
                {
                    targets: [3],
                    searchable: false,
                    orderable: false,
                    className: 'dt-body-center'
                },
                {
                    targets: [2],
                    searchable: false,
                    orderable: true,
                    className: 'dt-body-center'
                }
            ]
        });
    });
</script>



<div class="content-wrapper">
    <div class="content-inner">
        <div class="page-header">
            <div class="page-header-content header-elements-lg-inline">
                <div class="page-title d-flex">
                    <h4><span class="font-weight-semibold">حسابي</span></h4>
                </div>
            </div>
        </div>
        <div class="content pt-0">
            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-success text-white text-center">
                    <h5 class="card-title mb-0">حسابي</h5>
                </div>
                <div class="card-body text-center">
                    <div class="mb-3">
                        <p class="text-muted mb-1">كود المكافآت:</p>
                        <strong class="text-primary fs-5"><?php print $couponCode; ?></strong>
                        <button class="btn btn-sm btn-link text-primary"
                            onclick="shareCoupon('<?php print $couponCode; ?>')">
                            <i class="icon-share3"></i> مشاركة
                        </button>
                    </div>
                    <div class="mb-4">
                        <h6 class="text-muted">المكافآت المتاحة حسب البلد:</h6>
                        <?php foreach ($availableRewardsByCountry as $countrySaleId => $availableReward) { ?>
                            <span class="badge bg-light text-dark px-4 py-2" style="font-size: 1.2rem;">
                                <?php echo $countryNames[$countrySaleId]['AR'] ?? "بلد غير معروف"; ?> - المكافآت المتاحة:
                                <?php echo $availableReward; ?>
                            </span><br>
                        <?php } ?>

                    </div>
                    <div class="mb-3">
                        <form name="CMS_FORM" method="POST">
                            <div class="form-group">
                                <label for="countrySaleId" class="form-label">اختر البلد:</label>
                                <select id="countrySaleId" name="countrySaleId" class="form-control" required>
                                    <?php foreach ($availableRewardsByCountry as $countrySaleId => $availableReward) { ?>
                                        <option value="<?php echo $countrySaleId; ?>">
                                            <?php echo $countryNames[$countrySaleId]['AR'] ?? "بلد غير معروف"; ?>
                                        </option>
                                    <?php } ?>
                                </select>

                            </div>
                            <div class="form-group">
                                <label for="withdrawAmount" class="form-label">أدخل مبلغ السحب:</label>
                                <input type="number" id="withdrawAmount" name="amount" class="form-control" min="1"
                                    required>
                            </div>
                            <button type="submit" name="add" value="1" class="btn btn-success mt-2">إضافة طلب
                                السحب</button>
                        </form>
                    </div>
                    <div>
                        <div class="content pt-0">

                            <div class="card" style="padding: 10px;">
                            <h6 class="text-muted">طلبات السحب:</h6>
                                <table id='empTable'
                                    class='display dataTable table datatable-basic table-bordered table-striped table-hover '
                                    style="width: 100%;">
                                    <thead>
                                        <tr>
                                            <th>بلد</th>
                                            <th>المبلغ</th>
                                            <th>التاريخ</th>
                                            <th>الحالة</th>
                                        </tr>
                                    </thead>

                                </table>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function shareCoupon(coupon) {
        const shareText = `استخدم كود المكافآت الخاص بي: ${coupon} للحصول على مكافآت رائعة!`;

        // Check if Web Share API is supported
        if (navigator.share) {
            navigator.share({
                title: 'كود المكافآت',
                text: shareText
            })
                .then(() => console.log('تمت المشاركة بنجاح'))
                .catch((error) => console.error('حدث خطأ أثناء المشاركة:', error));
        } else {
            // Fallback for unsupported browsers: Open social media share links
            const encodedText = encodeURIComponent(shareText);

            const socialMediaLinks = `
            <a href="https://www.facebook.com/sharer/sharer.php?u=${encodedText}" target="_blank">مشاركة على Facebook</a><br>
            <a href="https://twitter.com/intent/tweet?text=${encodedText}" target="_blank">مشاركة على Twitter</a><br>
            <a href="https://wa.me/?text=${encodedText}" target="_blank">مشاركة على WhatsApp</a>
        `;
            // Optional: Open a modal or alert
            const fallbackDiv = document.createElement('div');
            fallbackDiv.innerHTML = `<p>${socialMediaLinks}</p>`;
            document.body.appendChild(fallbackDiv); // Add to the body dynamically
        }
    }


</script>