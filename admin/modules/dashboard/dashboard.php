<?php
require_once realpath(__DIR__ . '/../../../models/User.php');
require_once realpath(__DIR__ . '/../../../models/Admin.php');
require_once realpath(__DIR__ . '/../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../models/Brand.php');
require_once realpath(__DIR__ . '/../../../models/Order.php');

$totalUser = User::getUserByCondition($mongoDBConnection, [], null, null, null, null, true);
$totalSeller = Admin::getAdminArrayByCondition($mongoDBConnection, ['is_basic' => 0], null, null, null, null, true);
$totalEmployee = Admin::getAdminArrayByCondition($mongoDBConnection, ['is_basic' => 1], null, null, null, null, true);
$totalBrand = Brand::getBrandByCondition($mongoDBConnection, [], null, null, null, null, true);
$totalOrders = Order::getOrderByCondition($mongoDBConnection, [], null, null, null, null, true);
$chartOrders = Order::getOrderChart($mongoDBConnection);
$jsonChartData = json_encode($chartOrders);

?>
<div class="page-content">
    <div class="content-wrapper">
        <div class="content-inner">
            <div class="page-header">
                <div class="page-header-content header-elements-lg-inline">
                    <div class="page-title d-flex">
                        <h4> <span class="font-weight-semibold">Dashboard</span>
                        </h4>
                        <a href="widgets_stats.html#" class="header-elements-toggle text-body d-lg-none"></a>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-sm-6 col-xl-3">
                    <a href="index.php?cmd=users">
                        <div class="card card-body">
                            <div class="media">
                                <div class="mr-3 align-self-center">
                                    <i class="icon-users icon-3x text-success"></i>
                                </div>
                                <div class="media-body text-right">
                                    <h3 class="font-weight-semibold mb-0"><?php print $totalUser ?></h3>
                                    <span class="text-uppercase font-size-sm text-muted">عدد المشتركين</span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <a href="index.php?cmd=seller">
                        <div class="card card-body">
                            <div class="media">
                                <div class="mr-3 align-self-center">
                                    <i class="icon-store2 icon-3x text-indigo"></i>
                                </div>
                                <div class="media-body text-right">
                                    <h3 class="font-weight-semibold mb-0"><?php print $totalSeller ?></h3>
                                    <span class="text-uppercase font-size-sm text-muted">عدد البائعين</span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <a href="index.php?cmd=employees">
                        <div class="card card-body">
                            <div class="media">
                                <div class="media-body">
                                    <h3 class="font-weight-semibold mb-0"><?php print $totalEmployee ?></h3>
                                    <span class="text-uppercase font-size-sm text-muted">عدد الموظفين</span>
                                </div>
                                <div class="ml-3 align-self-center">
                                    <i class="icon-briefcase icon-3x text-primary"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

               

                <div class="col-sm-6 col-xl-3">
                    <a href="index.php?cmd=brands">
                        <div class="card card-body">
                            <div class="media">
                                <div class="mr-3 align-self-center">
                                    <i class="icon-price-tags icon-3x opacity-75"></i>
                                </div>
                                <div class="media-body text-right">
                                    <h3 class="mb-0"><?php print count($totalBrand) ?></h3>
                                    <span class="text-uppercase font-size-xs">عدد العلامات التجارية</span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <a href="index.php?cmd=orders">
                        <div class="card card-body">
                            <div class="media">
                                <div class="mr-3 align-self-center">
                                    <i class="icon-cart-add icon-3x opacity-75"></i>
                                </div>
                                <div class="media-body text-right">
                                    <h3 class="mb-0"><?php print $totalOrders ?></h3>
                                    <span class="text-uppercase font-size-xs">عدد الطلبات الكلي</span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-12">
                    <a href="index.php?cmd=orderUsers">
                        <div class="card card-body">
                            <div class="media">
                                <div class="mr-3 align-self-center">
                                    <i class="icon-cart icon-3x text-primary"></i>
                                </div>
                                <div class="media-body text-right">
                                    <span class="text-uppercase font-size-sm text-muted">طلبات المستخدم</span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">طلبات اليوم</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <div class="chart has-fixed-height" id="pie_basic1"></div>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title">الطلبات</h6>
                </div>

                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="customers_chart1" class="chart has-fixed-height"></canvas>
                    </div>
                </div>




            </div>
        </div>

    </div>


</div>

<script>
    var chartData = <?php echo $jsonChartData; ?>;


    var labels = Object.keys(chartData);
    var datasetPending = labels.map(label => chartData[label]['pending']);
    var datasetConfirmed = labels.map(label => chartData[label]['confirmed']);
    var datasetShipped = labels.map(label => chartData[label]['shipped']);
    var datasetCancelled = labels.map(label => chartData[label]['cancelled']);
    var datasetDelivered = labels.map(label => chartData[label]['delivered']);

    var ctx = document.getElementById('customers_chart1').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Pending Orders',
                    data: datasetPending,
                    backgroundColor: 'rgba(255, 206, 86, 0.5)',
                },
                {
                    label: 'Confirmed Orders',
                    data: datasetConfirmed,
                    backgroundColor: 'rgba(75, 192, 192, 0.5)',
                },
                {
                    label: 'Shipped Orders',
                    data: datasetShipped,
                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                },
                {
                    label: 'Cancelled Orders',
                    data: datasetCancelled,
                    backgroundColor: 'rgba(255, 99, 132, 0.5)',
                },
                {
                    label: 'Delivered Orders',
                    data: datasetDelivered,
                    backgroundColor: 'rgba(153, 102, 255, 0.5)',
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                x: {
                    title: {
                        display: true,
                        text: 'Month'
                    }
                },
                y: {
                    title: {
                        display: true,
                        text: 'Order Count'
                    }
                }
            }
        }
    });
</script>

<script>
    var chartData = <?php echo $jsonChartData; ?>;
    var today = new Date();
    var yearMonth = today.getFullYear() + '-' + ('0' + (today.getMonth() + 1)).slice(-2);

    // Filter today's data by status
    var todayData = chartData[yearMonth] || {
        pending: 0,
        confirmed: 0,
        shipped: 0,
        cancelled: 0,
        delivered: 0
    };

    var myChart = echarts.init(document.getElementById('pie_basic1'));

    var option = {
        title: {
            text: 'Order Status for Today',
            subtext: 'Displaying the count of each order status',
            left: 'center'
        },
        tooltip: {
            trigger: 'item'
        },
        legend: {
            orient: 'vertical',
            left: 'left'
        },
        series: [
            {
                name: 'Order Status',
                type: 'pie',
                radius: '50%',
                data: [
                    { value: todayData.pending, name: 'Pending' },
                    { value: todayData.confirmed, name: 'Confirmed' },
                    { value: todayData.shipped, name: 'Shipped' },
                    { value: todayData.cancelled, name: 'Cancelled' },
                    { value: todayData.delivered, name: 'Delivered' }
                ],
                emphasis: {
                    itemStyle: {
                        shadowBlur: 10,
                        shadowOffsetX: 0,
                        shadowColor: 'rgba(0, 0, 0, 0.5)'
                    }
                }
            }
        ]
    };

    myChart.setOption(option);
</script>