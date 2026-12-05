@extends('layouts.main')

@section('css')
<style>
    .kpi-card {
        background: #fff;
        border-radius: 12px;
        padding: 1.5rem;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        border: 1px solid #eae2d5;
        transition: transform 0.2s ease;
    }
    .kpi-card:hover {
        transform: translateY(-3px);
    }
    .kpi-card .kpi-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin-bottom: 1rem;
    }
    .kpi-value {
        font-size: 2rem;
        font-weight: 700;
        color: #121212;
        margin-bottom: 0.25rem;
    }
    .kpi-label {
        font-size: 0.85rem;
        font-weight: 600;
        color: #8c7e6c;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    .kpi-card.is-active {
        border: 1.5px solid #121212;
        box-shadow: 0 8px 24px rgba(18, 18, 18, 0.08);
    }
    .kpi-sub {
        font-size: 0.78rem;
        color: #776b5d;
        margin-top: 0.35rem;
    }
    .date-mode-pills {
        display: inline-flex;
        background: #f5f1ea;
        padding: 4px;
        border-radius: 10px;
        border: 1px solid #eae2d5;
        gap: 4px;
    }
    .date-mode-pill {
        padding: 0.45rem 0.95rem;
        border-radius: 7px;
        font-size: 0.82rem;
        font-weight: 600;
        color: #5c5144;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .date-mode-pill:hover {
        color: #121212;
    }
    .date-mode-pill.active {
        background: #121212;
        color: #fff;
    }
</style>
@endsection

@section('content')
<div class="main-content app-content mt-0">
    <div class="side-app">
        <!-- PAGE-HEADER -->
        <div class="page-header">
            <h1 class="page-title">Advanced Reporting</h1>
            <div>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Reports</li>
                </ol>
            </div>
        </div>
        <!-- PAGE-HEADER END -->

        <!-- FILTERS -->
        <div class="row mb-3">
            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('reports.index', ['filter' => 'daily', 'date_mode' => $dateMode]) }}" class="btn btn-sm {{ request('filter') == 'daily' ? 'btn-dark' : 'btn-outline-dark' }}">Daily</a>
                    <a href="{{ route('reports.index', ['filter' => 'weekly', 'date_mode' => $dateMode]) }}" class="btn btn-sm {{ request('filter') == 'weekly' ? 'btn-dark' : 'btn-outline-dark' }}">Weekly</a>
                    <a href="{{ route('reports.index', ['filter' => 'monthly', 'date_mode' => $dateMode]) }}" class="btn btn-sm {{ request('filter') == 'monthly' || (!request()->has('filter') && !request()->has('start_date')) ? 'btn-dark' : 'btn-outline-dark' }}">Monthly</a>
                    <a href="{{ route('reports.index', ['filter' => 'yearly', 'date_mode' => $dateMode]) }}" class="btn btn-sm {{ request('filter') == 'yearly' ? 'btn-dark' : 'btn-outline-dark' }}">Yearly</a>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="small fw-semibold text-uppercase" style="color:#8c7e6c; letter-spacing:0.6px;">View By:</span>
                    <div class="date-mode-pills">
                        <a href="{{ route('reports.index', ['date_mode' => 'usage', 'start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')]) }}"
                           class="date-mode-pill {{ $dateMode === 'usage' ? 'active' : '' }}">
                            Actual Usage Date
                        </a>
                        <a href="{{ route('reports.index', ['date_mode' => 'payment', 'start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')]) }}"
                           class="date-mode-pill {{ $dateMode === 'payment' ? 'active' : '' }}">
                            Payment Date
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="card" style="border-radius: 12px; border: 1px solid #eae2d5; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                    <div class="card-body">
                        <form method="GET" action="{{ route('reports.index') }}" class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:0.8rem; font-weight:600; color:#8c7e6c; text-transform:uppercase;">Date Basis</label>
                                <select name="date_mode" class="form-select">
                                    <option value="usage" {{ $dateMode === 'usage' ? 'selected' : '' }}>Actual Usage Date (Session Date)</option>
                                    <option value="payment" {{ $dateMode === 'payment' ? 'selected' : '' }}>Payment Date (Cash Received)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:0.8rem; font-weight:600; color:#8c7e6c; text-transform:uppercase;">From Date</label>
                                <input type="date" name="start_date" class="form-control" value="{{ request('start_date', $startDate->format('Y-m-d')) }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:0.8rem; font-weight:600; color:#8c7e6c; text-transform:uppercase;">To Date</label>
                                <input type="date" name="end_date" class="form-control" value="{{ request('end_date', $endDate->format('Y-m-d')) }}">
                            </div>
                            <div class="col-md-3 d-flex gap-2">
                                <button type="submit" class="btn flex-grow-1" style="background:#121212; color:#fff; font-weight:600; border-radius:8px; padding:0.6rem;">Generate Report</button>
                                <a href="{{ route('reports.index', ['date_mode' => $dateMode, 'start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d'), 'export' => 'csv']) }}"
                                   class="btn btn-outline-dark d-flex align-items-center" style="border-radius:8px; font-weight:600;" title="Export filtered bookings to CSV">
                                    <i class="fe fe-download"></i>
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- KPIs -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-4 mb-lg-0">
                <div class="kpi-card {{ $dateMode === 'payment' ? 'is-active' : '' }}">
                    <div class="kpi-icon" style="background: rgba(46, 204, 113, 0.12); color: #2ecc71;">
                        <i class="fe fe-credit-card"></i>
                    </div>
                    <div class="kpi-value">£{{ number_format($paymentDateRevenue, 2) }}</div>
                    <div class="kpi-label">Revenue (Payment Date)</div>
                    <div class="kpi-sub">{{ $paymentDateBookingsCount }} booking(s) paid in range</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4 mb-lg-0">
                <div class="kpi-card {{ $dateMode === 'usage' ? 'is-active' : '' }}">
                    <div class="kpi-icon" style="background: rgba(198, 163, 77, 0.14); color: #aa8632;">
                        <i class="fe fe-clock"></i>
                    </div>
                    <div class="kpi-value">£{{ number_format($usageDateRevenue, 2) }}</div>
                    <div class="kpi-label">Revenue (Usage Date)</div>
                    <div class="kpi-sub">{{ $usageDateBookingsCount }} session(s) scheduled in range</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4 mb-md-0">
                <div class="kpi-card">
                    <div class="kpi-icon" style="background: rgba(52, 152, 219, 0.1); color: #3498db;">
                        <i class="fe fe-calendar"></i>
                    </div>
                    <div class="kpi-value">{{ $totalBookings }}</div>
                    <div class="kpi-label">Bookings ({{ $dateMode === 'payment' ? 'Paid' : 'Used' }})</div>
                    <div class="kpi-sub">Filtered by {{ $dateMode === 'payment' ? 'Payment Date' : 'Actual Usage Date' }}</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="kpi-card">
                    <div class="kpi-icon" style="background: rgba(230, 126, 34, 0.1); color: #e67e22;">
                        <i class="fe fe-tag"></i>
                    </div>
                    <div class="kpi-value">£{{ number_format($totalDiscounts, 2) }}</div>
                    <div class="kpi-label">Discounts Given</div>
                    <div class="kpi-sub">{{ $startDate->format('d M') }} – {{ $endDate->format('d M Y') }}</div>
                </div>
            </div>
        </div>

        <!-- CHART -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card" style="border-radius: 12px; border: 1px solid #eae2d5; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                    <div class="card-header border-bottom-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h3 class="card-title mb-0">Revenue Trends: Payment Date vs Actual Usage Date</h3>
                            <small class="text-muted">Compare cash collected on payment date against chair revenue earned on the actual session date.</small>
                        </div>
                        <span class="badge bg-dark">Active Charts Filter: {{ $dateMode === 'payment' ? 'Payment Date' : 'Actual Usage Date' }}</span>
                    </div>
                    <div class="card-body">
                        <div id="revenue-chart"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- PREMIUM ANIMATED CHARTS -->
        <div class="row mb-4">
            <!-- Top Customers Column Chart -->
            <div class="col-lg-6 col-md-12 mb-4">
                <div class="card h-100" style="border-radius: 12px; border: 1px solid #eae2d5; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                    <div class="card-header border-bottom-0">
                        <h3 class="card-title">Top Customers by Revenue</h3>
                    </div>
                    <div class="card-body">
                        <div id="top-customers-chart"></div>
                    </div>
                </div>
            </div>
            
            <!-- Chair Utilization Bar Chart -->
            <div class="col-lg-6 col-md-12 mb-4">
                <div class="card h-100" style="border-radius: 12px; border: 1px solid #eae2d5; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                    <div class="card-header border-bottom-0">
                        <h3 class="card-title">Chair Utilization</h3>
                    </div>
                    <div class="card-body">
                        <div id="chair-utilization-chart"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Peak Booking Hours Bar Chart -->
            <div class="col-lg-6 col-md-12 mb-4">
                <div class="card h-100" style="border-radius: 12px; border: 1px solid #eae2d5; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                    <div class="card-header border-bottom-0">
                        <h3 class="card-title">Peak Booking Hours</h3>
                    </div>
                    <div class="card-body">
                        <div id="peak-hours-chart" style="width: 100%;"></div>
                    </div>
                </div>
            </div>

            <!-- Common Durations Donut/Bar Chart -->
            <div class="col-lg-6 col-md-12 mb-4">
                <div class="card h-100" style="border-radius: 12px; border: 1px solid #eae2d5; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                    <div class="card-header border-bottom-0">
                        <h3 class="card-title">Most Common Durations</h3>
                    </div>
                    <div class="card-body">
                        <div id="common-durations-chart" style="width: 100%;"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Booking Status Distribution Donut Chart -->
            <div class="col-lg-6 col-md-12 mb-4">
                <div class="card h-100" style="border-radius: 12px; border: 1px solid #eae2d5; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                    <div class="card-header border-bottom-0">
                        <h3 class="card-title">Booking Status Distribution</h3>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        <div id="status-distribution-chart" style="width: 100%;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BOOKINGS BREAKDOWN TABLE (PAYMENT DATE VS USAGE DATE) -->
        <div class="row mt-2">
            <div class="col-12">
                <div class="card" style="border-radius: 12px; border: 1px solid #eae2d5; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                    <div class="card-header border-bottom-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h3 class="card-title mb-0">
                                Chair Bookings Breakdown ({{ $dateMode === 'payment' ? 'Filtered by Payment Date' : 'Filtered by Actual Usage Date' }})
                            </h3>
                            <small class="text-muted">Showing {{ $bookings->count() }} booking(s) between {{ $startDate->format('d M Y') }} and {{ $endDate->format('d M Y') }}.</small>
                        </div>
                        <a href="{{ route('reports.index', ['date_mode' => $dateMode, 'start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d'), 'export' => 'csv']) }}"
                           class="btn btn-sm btn-outline-dark">
                            <i class="fe fe-download"></i> Export CSV
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Booking</th>
                                        <th>Customer / Account</th>
                                        <th>Chair(s)</th>
                                        <th>Payment Date</th>
                                        <th>Actual Usage Date</th>
                                        <th>Hours</th>
                                        <th>Status</th>
                                        <th class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($bookings as $booking)
                                        <tr>
                                            <td>
                                                <a href="{{ route('bookings.show', $booking->id) }}" class="fw-bold text-dark">
                                                    #{{ $booking->id }}
                                                </a>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">{{ $booking->user->name ?? ($booking->guest_name ?? 'Guest') }}</div>
                                                <small class="text-muted">{{ $booking->user->email ?? ($booking->guest_email ?? '—') }}</small>
                                                @if(!$booking->user_id)
                                                    <span class="badge bg-secondary ms-1" style="font-size:0.65rem;">Guest</span>
                                                @endif
                                            </td>
                                            <td>
                                                @forelse($booking->chairs as $chair)
                                                    <span class="badge bg-light text-dark border">{{ $chair->name }}</span>
                                                @empty
                                                    <span class="text-muted">—</span>
                                                @endforelse
                                            </td>
                                            <td>
                                                @if($booking->paid_at)
                                                    <span class="fw-semibold text-success">
                                                        {{ $booking->paid_at->copy()->timezone(config('app.timezone'))->format('d M Y') }}
                                                    </span>
                                                    <br>
                                                    <small class="text-muted">{{ $booking->paid_at->copy()->timezone(config('app.timezone'))->format('h:i A') }}</small>
                                                @else
                                                    <span class="badge bg-light text-muted border">Unpaid</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="fw-semibold">
                                                    {{ optional($booking->start_datetime)->format('d M Y') ?? '—' }}
                                                </span>
                                                <br>
                                                <small class="text-muted">
                                                    {{ optional($booking->start_datetime)->format('h:i A') }} – {{ optional($booking->end_datetime)->format('h:i A') }}
                                                </small>
                                            </td>
                                            <td>{{ $booking->duration_hours }} hrs</td>
                                            <td>
                                                <span class="badge {{ in_array($booking->status, ['confirmed', 'completed']) ? 'bg-success' : (str_starts_with($booking->status, 'cancelled') ? 'bg-danger' : 'bg-warning text-dark') }}">
                                                    {{ ucwords(str_replace('_', ' ', $booking->status)) }}
                                                </span>
                                            </td>
                                            <td class="text-end fw-bold">
                                                £{{ number_format((float) $booking->total_amount, 2) }}
                                                @if((float) $booking->package_hours_used > 0)
                                                    <br><small class="text-info fw-normal">{{ $booking->package_hours_used }}h package</small>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-4">
                                                No chair bookings matched this {{ $dateMode === 'payment' ? 'payment date' : 'actual usage date' }} range.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@section('JScript')
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.45.1"></script>
<script>
    $(document).ready(function() {

        // Revenue Chart (Payment Date vs Actual Usage Date)
        var trendPaymentRevenues = {!! json_encode($trendPaymentRevenues) !!}.map(Number);
        var trendUsageRevenues = {!! json_encode($trendUsageRevenues) !!}.map(Number);
        var optionsRevenue = {
            series: [{
                name: 'By Payment Date (Cashflow)',
                data: trendPaymentRevenues
            }, {
                name: 'By Actual Usage Date (Sessions)',
                data: trendUsageRevenues
            }],
            chart: {
                height: 350,
                type: 'area',
                toolbar: { show: false },
                fontFamily: 'Montserrat, sans-serif'
            },
            colors: ['#2ecc71', '#c6a34d'],
            stroke: {
                curve: 'smooth',
                width: 3
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right'
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.5,
                    opacityTo: 0.1,
                    stops: [0, 90, 100]
                }
            },
            dataLabels: { enabled: false },
            xaxis: {
                categories: {!! json_encode($trendDates) !!},
                axisBorder: { show: true, color: '#f1ece1' },
                axisTicks: { show: false },
                title: { text: 'Date', style: { color: '#8c7e6c', fontSize: '13px', fontWeight: 600 } }
            },
            yaxis: {
                labels: {
                    formatter: function (value) { return "£" + value; }
                },
                title: { text: 'Revenue Earned', style: { color: '#8c7e6c', fontSize: '13px', fontWeight: 600 } }
            },
            grid: {
                borderColor: '#f1ece1',
                strokeDashArray: 4,
                yaxis: { lines: { show: true } }
            },
            tooltip: {
                theme: 'light',
                y: { formatter: function (val) { return "£" + val; } }
            }
        };
        new ApexCharts(document.querySelector("#revenue-chart"), optionsRevenue).render();

        // Top Customers Chart
        var topCustomersNames = {!! json_encode($topCustomers->pluck('name')) !!};
        var topCustomersSpent = {!! json_encode($topCustomers->pluck('bookings_sum_total_amount')) !!}.map(Number);
        var optionsTopCustomers = {
            series: [{
                name: 'Total Spent',
                data: topCustomersSpent
            }],
            chart: {
                height: 300,
                type: 'bar',
                toolbar: { show: false },
                fontFamily: 'Montserrat, sans-serif'
            },
            colors: ['#121212'],
            plotOptions: {
                bar: {
                    borderRadius: 6,
                    columnWidth: '40%',
                    distributed: true
                }
            },
            dataLabels: { enabled: false },
            legend: { show: false },
            xaxis: {
                categories: topCustomersNames,
                labels: { style: { fontSize: '12px' } }
            },
            yaxis: {
                labels: {
                    formatter: function(val) { return "£" + val; }
                }
            },
            tooltip: {
                theme: 'dark'
            }
        };
        new ApexCharts(document.querySelector("#top-customers-chart"), optionsTopCustomers).render();

        // Chair Utilization Chart
        var chairNames = {!! json_encode($chairUtilization->pluck('name')) !!};
        var chairBookings = {!! json_encode($chairUtilization->pluck('bookings_count')) !!}.map(Number);
        var optionsChairs = {
            series: [{
                name: 'Times Booked',
                data: chairBookings
            }],
            chart: {
                height: 300,
                type: 'bar',
                toolbar: { show: false },
                fontFamily: 'Montserrat, sans-serif'
            },
            colors: ['#3498db', '#9b59b6', '#e74c3c', '#f1c40f', '#1abc9c', '#34495e'],
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    horizontal: true,
                    distributed: true
                }
            },
            dataLabels: { enabled: true },
            legend: { show: false },
            xaxis: {
                categories: chairNames,
            },
            tooltip: {
                theme: 'light'
            }
        };
        new ApexCharts(document.querySelector("#chair-utilization-chart"), optionsChairs).render();

        // Status Distribution Chart
        var statusKeys = {!! json_encode(array_keys($statusDistribution)) !!};
        var statusValues = {!! json_encode(array_values($statusDistribution)) !!}.map(Number);
        var optionsStatus = {
            series: statusValues,
            chart: {
                height: 300,
                type: 'donut',
                fontFamily: 'Montserrat, sans-serif'
            },
            labels: statusKeys.map(key => key.replace('_', ' ').toUpperCase()),
            colors: ['#2ecc71', '#e74c3c', '#f1c40f', '#3498db', '#95a5a6'],
            plotOptions: {
                pie: {
                    donut: {
                        size: '65%',
                        labels: {
                            show: true,
                            name: { show: true },
                            value: { show: true }
                        }
                    }
                }
            },
            dataLabels: { enabled: false },
            legend: {
                position: 'right',
                offsetY: 0,
                height: 230,
            },
            tooltip: {
                theme: 'light'
            }
        };
        new ApexCharts(document.querySelector("#status-distribution-chart"), optionsStatus).render();

        // Peak Hours Chart (Premium Glowing Line/Area)
        var peakHourKeys = {!! json_encode(array_keys($peakHours)) !!};
        var peakHourValues = {!! json_encode(array_values($peakHours)) !!}.map(Number);
        var optionsPeakHours = {
            series: [{
                name: 'Total Bookings',
                data: peakHourValues
            }],
            chart: {
                height: 340,
                type: 'area',
                toolbar: { show: false },
                fontFamily: 'Montserrat, sans-serif',
                dropShadow: {
                    enabled: true,
                    top: 8,
                    left: 0,
                    blur: 6,
                    color: '#e67e22',
                    opacity: 0.3
                }
            },
            colors: ['#e67e22'],
            stroke: {
                curve: 'smooth',
                width: 3
            },
            markers: {
                size: 6,
                colors: ['#fff'],
                strokeColors: '#e67e22',
                strokeWidth: 2,
                hover: { size: 8 }
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.6,
                    opacityTo: 0.1,
                    stops: [0, 90, 100]
                }
            },
            dataLabels: { 
                enabled: true,
                formatter: function (val, opts) {
                    if (val === 0) return ''; // Hide 0
                    return val + " Bookings";
                },
                offsetY: -10,
                style: {
                    fontSize: '11px',
                    fontWeight: 700,
                    colors: ['#e67e22']
                },
                background: {
                    enabled: true,
                    foreColor: '#fff',
                    padding: 4,
                    borderRadius: 4,
                    borderWidth: 1,
                    borderColor: '#f1ece1',
                    dropShadow: { enabled: true, top: 1, left: 1, blur: 1, color: '#000', opacity: 0.1 }
                }
            },
            legend: { show: false },
            xaxis: {
                categories: peakHourKeys,
                labels: { style: { fontSize: '13px', colors: '#8c7e6c', fontWeight: 600 } },
                axisBorder: { show: false },
                axisTicks: { show: false },
                title: { text: 'Time of Day', style: { color: '#8c7e6c', fontSize: '12px', fontWeight: 600 } }
            },
            yaxis: {
                labels: {
                    formatter: function (value) { return value.toFixed(0); },
                    style: { colors: '#8c7e6c', fontWeight: 500 }
                },
                title: { text: 'Number of Bookings', style: { color: '#8c7e6c', fontSize: '12px', fontWeight: 600 } }
            },
            grid: {
                borderColor: '#f1ece1',
                strokeDashArray: 4
            },
            tooltip: {
                theme: 'light',
                y: {
                    formatter: function(val) {
                        return val + " Bookings at this hour";
                    }
                }
            }
        };
        new ApexCharts(document.querySelector("#peak-hours-chart"), optionsPeakHours).render();

        // Common Durations Chart (Premium Polar Area)
        var durationKeysRaw = {!! json_encode(array_keys($commonDurations)) !!};
        var durationKeys = durationKeysRaw.map(function(k) { return k + " Hours"; });
        var durationValues = {!! json_encode(array_values($commonDurations)) !!}.map(Number);
        var optionsDurations = {
            series: durationValues,
            labels: durationKeys,
            chart: {
                height: 330,
                type: 'polarArea',
                toolbar: { show: false },
                fontFamily: 'Montserrat, sans-serif',
                dropShadow: {
                    enabled: true,
                    top: 5,
                    left: 0,
                    blur: 5,
                    color: '#000',
                    opacity: 0.1
                }
            },
            stroke: {
                colors: ['#fff'],
                width: 2
            },
            fill: {
                opacity: 0.85
            },
            colors: ['#3498db', '#9b59b6', '#e74c3c', '#f1c40f', '#1abc9c'],
            legend: { 
                position: 'right',
                offsetY: 20,
                fontSize: '13px',
                fontWeight: 600,
                markers: { radius: 12 }
            },
            yaxis: {
                show: false
            },
            tooltip: {
                theme: 'light',
                y: {
                    formatter: function(val) {
                        return val + " Bookings for this duration";
                    }
                }
            }
        };
        new ApexCharts(document.querySelector("#common-durations-chart"), optionsDurations).render();

    });
</script>
@endsection
