<?php
require_once '../vendor/autoload.php';
require_once '../models/Order.php';
require_once '../models/Country.php';
require_once '../includes/MongoDBConnection.php';

$mongoDBConnection = new MongoDBConnection();

// $orders = Order::getOrderByCondition($mongoDBConnection, []);
// $countries = Country::getCountryArrayByCondition($mongoDBConnection, []);


// echo "<script>
//     const countriesData = " . json_encode($countries) . ";
//     const ordersData = " . json_encode($orders) . ";
// </script>";
?>

<!DOCTYPE html>
<html lang="en" dir="rtl">

<head>
    <style>
        #line_chart {
            width: 100%;
            height: 400px;
        }

        .filters {
            margin-bottom: 20px;
        }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

</head>

<body>

    <div class="page-header">
        <div class="page-header-content header-elements-lg-inline">
            <div class="page-title d-flex">
                <h4><i class="icon-coins"></i> <span class="font-weight-semibold">المحاسبة</span></h4>
                <a href="#" class="header-elements-toggle text-body d-lg-none"><i class="icon-more"></i></a>
            </div>
        </div>
    </div>

    <div class="content pt-0">
        <div class="filters mb-3">
            <label for="filterDate">اختر التاريخ أو الفترة:</label>
            <input type="text" id="filterDate" class="form-control" placeholder="اختر التاريخ أو الفترة">
        </div>

        <div class="card" style="padding: 10px;">
            <table id="empTable"
                class="display dataTable table datatable-basic table-bordered table-striped table-hover"
                style="width: 100%;">
                <thead>
                    <tr>
                        <th>رقم الطلب</th>
                        <th>الاسم</th>
                        <th>السعر الكلي</th>
                        <th>حالة الدفع</th>
                        <th>حالة الطلب</th>
                        <th>تاريخ الطلب</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tfoot>
                    <tr>
                        <th colspan="2">الإجمالي</th>
                        <th></th>
                        <th colspan="4"></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <script>
        $(document).ready(function () {
            flatpickr("#filterDate", {
                mode: "range", 
                dateFormat: "Y-m-d",
                onChange: function (selectedDates, dateStr, instance) {
                    table.ajax.reload(); 
                }
            });

            var table = $('#empTable').DataTable({
                autoWidth: false,
                dom: '<"datatable-header"fl><"datatable-scroll"t><"datatable-footer"ip>',
                language: {
                    url: 'assets/js/main/ar.json'
                },
                'processing': true,
                'serverSide': true,
                'serverMethod': 'post',
                'ajax': {
                    'url': 'modules/ajax/orders/orders.php',
                    'data': function (data) {
                        var selectedDates = $('#filterDate').val().split(" to ");
                        data.startDate = selectedDates[0] || "";
                        data.endDate = selectedDates[1] || "";
                        data.orderStatus = 'delivered';
                    }
                },
                'columns': [
                    { data: 'orderId' },
                    { data: 'name' },
                    { data: 'totalAmount' },
                    { data: 'paymentStatus' },
                    { data: 'orderStatus' },
                    { data: 'createdAt' },
                    { data: 'actions' }
                ],
                'columnDefs': [
                    {
                        'targets': [6], // actions column index
                        'searchable': false,
                        'orderable': false,
                        'className': 'dt-body-center'
                    },
                    {
                        'targets': [0], // orderId column index
                        'searchable': false,
                        'orderable': false,
                        'className': 'dt-body-center'
                    }
                ],
                'footerCallback': function (row, data, start, end, display) {
                    var api = this.api();

                    var total = api
                        .column(2, { page: 'current' })
                        .data()
                        .reduce(function (a, b) {
                            return parseFloat(a) + parseFloat(b);
                        }, 0);

                    $(api.column(2).footer()).html('الإجمالي: ' + total.toFixed(2));
                }
            });
        });
    </script>
    <!-- <div class="page-content container mt-4">
        <div class="filters mb-4">
            <div class="mb-3">
                <label for="countryDropdown" class="form-label">اختر الدولة</label>
                <select id="countryDropdown" class="form-control form-control-select2" onchange="filterData()">
                    <option value="">اختر الدولة</option>
                </select>
            </div>
            <div class="mb-3">
                <label for="monthDropdown" class="form-label">اختر الشهر</label>
                <select id="monthDropdown" class="form-control form-control-select2" onchange="filterData()">
                    <option value="">اختر الشهر</option>
                    <option value="1">يناير</option>
                    <option value="2">فبراير</option>
                    <option value="3">مارس</option>
                    <option value="4">أبريل</option>
                    <option value="5">مايو</option>
                    <option value="6">يونيو</option>
                    <option value="7">يوليو</option>
                    <option value="8">أغسطس</option>
                    <option value="9">سبتمبر</option>
                    <option value="10">أكتوبر</option>
                    <option value="11">نوفمبر</option>
                    <option value="12">ديسمبر</option>
                </select>
            </div>
            <div class="mb-3">
                <label for="statusDropdown" class="form-label">اختر الحالة</label>
                <select id="statusDropdown" class="form-control form-control-select2" onchange="filterData()">
                    <option value="">اختر الحالة</option>
                    <option value="pending">قيد التجهيز</option>
                    <option value="confirmed">مؤكد</option>
                    <option value="shipped">تم الشحن</option>
                    <option value="cancelled">ملغي</option>
                    <option value="delivered">تم التسليم</option>
                    <option value="undelivered">غير مسلّم</option>
                    <option value="paid">مدفوع</option>
                    <option value="unpaid">غير مدفوع</option>
                </select>
            </div>
        </div>

        <div id="line_chart" class="chart-container mt-4" style="height: 400px;"></div>
    </div> -->



    <!-- <script>
        const countryDropdown = document.getElementById('countryDropdown');
        countriesData.forEach(country => {
            const option = document.createElement('option');
            option.value = country._id.$oid;
            option.textContent = country.name.AR;
            countryDropdown.appendChild(option);
        });

        const chart = echarts.init(document.getElementById('line_chart'));
        const initialOption = {
            title: {
                text: 'إجمالي المبلغ حسب الدولة والشهر',
                left: 'center'
            },
            tooltip: {
                trigger: 'axis',
                formatter: function (params) {
                    const data = params[0];
                    return `${data.axisValue}<br/>المبلغ: ${data.data}`;
                }
            },
            xAxis: {
                type: 'category',
                data: [],
                name: 'الشهر'
            },
            yAxis: {
                type: 'value',
                name: 'المبلغ'
            },
            series: [
                {
                    name: 'Total Amount',
                    type: 'line',
                    data: [],
                    smooth: true,
                    lineStyle: {
                        width: 3,
                        color: '#5470c6'
                    }
                }
            ]
        };
        chart.setOption(initialOption);
        function filterData() {
            const selectedCountry = document.getElementById('countryDropdown').value;
            const selectedMonth = document.getElementById('monthDropdown').value;
            const selectedStatus = document.getElementById('statusDropdown').value;
            const monthlySums = Array(12).fill(0);
            ordersData.forEach(order => {
                if (!order.createdAt || !order.createdAt.$date) return;

                const orderDate = new Date(parseInt(order.createdAt.$date.$numberLong, 10));
                if (isNaN(orderDate)) return;

                const orderMonth = orderDate.getMonth();
                const isValid = (!selectedCountry || order.Country_sale_id.$oid === selectedCountry) &&
                    (!selectedMonth || orderMonth + 1 == selectedMonth) &&
                    (!selectedStatus || order.orderStatus === selectedStatus);

                if (isValid) {
                    monthlySums[orderMonth] += order.totalAmount || 0;
                }
            });
            chart.setOption({
                xAxis: {
                    data: ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر']
                },
                series: [
                    {
                        data: monthlySums
                    }
                ]
            });
        }
    </script> -->
</body>

</html>