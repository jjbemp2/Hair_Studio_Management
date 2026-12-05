@extends('layouts.main')

@section('css')
<style>
    :root {
        --salon-gold: #c6a34d;
        --salon-dark-gold: #aa8632;
        --salon-dark: #121212;
        --salon-gray: #1e1e1e;
        --salon-light: #f8f9fa;
        --accent-green: #2ecc71;
        --accent-blue: #3498db;
        --accent-orange: #e67e22;
        --accent-purple: #9b59b6;
    }

    .dashboard-wrap { padding: 0 0 2rem; }

    .dash-hero {
        background: linear-gradient(135deg, #1f1c18 0%, #3a3227 100%);
        border-radius: 16px;
        padding: 2.25rem 2.5rem;
        color: #fff;
        margin-bottom: 2rem;
        box-shadow: 0 12px 35px rgba(0, 0, 0, 0.15);
        position: relative;
        overflow: hidden;
        border-left: 5px solid var(--salon-gold);
    }

    .dash-hero::after {
        content: '';
        position: absolute;
        right: -30px;
        top: -30px;
        width: 200px;
        height: 200px;
        border-radius: 50%;
        background: rgba(198, 163, 77, 0.05);
    }

    .dash-hero h1 {
        font-weight: 800;
        font-size: 1.85rem;
        letter-spacing: 0.5px;
        margin-bottom: 0.35rem;
        color: #fff;
    }

    .dash-hero .subtitle {
        opacity: 0.9;
        font-size: 0.95rem;
        font-weight: 500;
        color: #e0d5c1;
    }

    .kpi-strip .kpi-card {
        background: #fff;
        border-radius: 14px;
        padding: 1.5rem;
        height: 100%;
        border: 1px solid #f1ece1;
        box-shadow: 0 4px 20px rgba(198, 163, 77, 0.05);
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }

    .kpi-strip .kpi-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 30px rgba(198, 163, 77, 0.12);
    }

    .kpi-card .kpi-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        margin-bottom: 1rem;
    }

    .kpi-card .kpi-value {
        font-size: 1.85rem;
        font-weight: 800;
        color: var(--salon-dark);
        line-height: 1.1;
    }

    .kpi-card .kpi-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #8c7e6c;
        margin-top: 0.35rem;
    }

    .panel-card {
        background: #fff;
        border-radius: 14px;
        padding: 1.5rem;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
        border: 1px solid #f1ece1;
        margin-bottom: 1.5rem;
    }

    .panel-card h5 {
        font-size: 0.85rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        color: var(--salon-dark-gold);
        margin-bottom: 1.25rem;
        padding-bottom: 0.75rem;
        border-bottom: 2px solid #faf8f5;
    }

    .stylist-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 0.75rem 0;
        border-bottom: 1px solid #faf8f5;
    }

    .stylist-item:last-child {
        border-bottom: none;
    }

    .stylist-avatar {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid var(--salon-gold);
    }

    .badge-status {
        font-size: 0.65rem;
        font-weight: 800;
        padding: 0.2rem 0.5rem;
        border-radius: 4px;
    }

    .badge-status.active {
        background: rgba(46, 204, 113, 0.15);
        color: var(--accent-green);
    }

    .badge-status.break {
        background: rgba(230, 126, 34, 0.15);
        color: var(--accent-orange);
    }

    .badge-appt {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 0.25rem 0.6rem;
        border-radius: 50px;
    }

    .badge-appt.completed {
        background: rgba(46, 204, 113, 0.12);
        color: var(--accent-green);
    }

    .badge-appt.progress {
        background: rgba(52, 152, 219, 0.12);
        color: var(--accent-blue);
    }

    .badge-appt.scheduled {
        background: rgba(155, 89, 182, 0.12);
        color: var(--accent-purple);
    }

    .table-responsive {
        border: none;
    }

    .table-appointments th {
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: #8c7e6c;
        border-bottom: 2px solid #faf8f5;
        background: #faf8f5;
        padding: 0.75rem 1rem;
    }

    .table-appointments td {
        font-size: 0.85rem;
        padding: 0.85rem 1rem;
        border-bottom: 1px solid #faf8f5;
        vertical-align: middle;
    }

    .table-appointments tr:hover td {
        background: #fffdf9;
    }

    .quick-action-btn {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 1rem;
        background: #faf8f5;
        border: 1px solid #f1ece1;
        border-radius: 8px;
        color: var(--salon-dark);
        font-weight: 600;
        font-size: 0.85rem;
        text-decoration: none;
        transition: all 0.2s;
        margin-bottom: 0.5rem;
        white-space: normal;
        word-break: break-word;
    }

    .quick-action-btn:hover {
        background: #800020;
        color: #fff;
        border-color: #800020;
        transform: translateX(3px);
    }

    .quick-action-btn i {
        font-size: 1.1rem;
    }

    .chart-box {
        position: relative;
        width: 100%;
        min-height: 320px;
    }
</style>
@endsection

@section('content')
<div class="main-content app-content mt-0">
    <div class="side-app">
        <div class="main-container container-fluid dashboard-wrap">

            <!-- Hero Welcome Card -->
            <div class="dash-hero">
                <div class="row align-items-center position-relative" style="z-index: 1">
                    <div class="col-md-8">
                        <h1>Welcome to Elade Studio</h1>
                        <p class="subtitle mb-2">Manage appointments, stylists, services, and check real-time business performance.</p>
                        <span class="badge px-3 py-2" style="background: #ffffff; color: #800020; font-weight: 600; letter-spacing: 0.5px;">PREMIUM SALON PORTAL</span>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                        <p class="mb-1 small opacity-75">Today's Cash Received (Payment Date)</p>
                        <p class="mb-0 display-6 fw-bold" style="color: #fff;">£{{ number_format($stats['today_payment_revenue'] ?? $stats['today_revenue'], 2) }}</p>
                        <p class="small opacity-75 mb-0">
                            {{ $stats['today_paid_bookings'] ?? 0 }} chair booking(s) paid today
                            @if(($stats['today_package_revenue'] ?? 0) > 0)
                                · +£{{ number_format($stats['today_package_revenue'], 2) }} packages
                            @endif
                        </p>
                        <p class="small opacity-75 mb-0 mt-1">
                            Usage Date (Sessions Today): <strong>£{{ number_format($stats['today_usage_revenue'] ?? 0, 2) }}</strong> ({{ $stats['today_appointments'] }} bookings)
                        </p>
                    </div>
                </div>
            </div>

            <!-- Stats KPI Strip -->
            <div class="row g-3 kpi-strip mb-4">
                <div class="col-sm-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-icon" style="background: rgba(46,204,113,0.12); color: var(--accent-green);">
                            <i class="fe fe-trending-up"></i>
                        </div>
                        <div class="kpi-value">£{{ number_format($stats['month_revenue'] ?? 0, 2) }}</div>
                        <div class="kpi-label">This Month Revenue</div>
                        <div style="font-size: 0.7rem; color: #8c7e6c; margin-top: 4px;">{{ $stats['month_bookings'] ?? 0 }} bookings this month</div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-icon" style="background: rgba(198,163,77,0.12); color: var(--salon-gold);">
                            <i class="fe fe-clock"></i>
                        </div>
                        <div class="kpi-value">{{ $stats['month_utilisation'] ?? 0 }}%</div>
                        <div class="kpi-label">Chair Utilisation (12h)</div>
                        <div style="font-size: 0.7rem; color: #8c7e6c; margin-top: 4px;">{{ $stats['month_chair_hours'] ?? 0 }} hrs booked this month</div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-icon" style="background: rgba(52,152,219,0.12); color: var(--accent-blue);">
                            <i class="fe fe-calendar"></i>
                        </div>
                        <div class="kpi-value">{{ $stats['today_appointments'] }}</div>
                        <div class="kpi-label">Today's Appointments</div>
                        <div style="font-size: 0.7rem; color: #8c7e6c; margin-top: 4px;">{{ $stats['total_customers'] }} registered customers</div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="kpi-card" title="Customers who couldn't book this month because all chairs were occupied">
                        <div class="kpi-icon" style="background: rgba(231,76,60,0.1); color: #e74c3c;">
                            <i class="fe fe-alert-triangle"></i>
                        </div>
                        <div class="kpi-value">{{ $stats['missed_bookings_month'] ?? 0 }}</div>
                        <div class="kpi-label">Missed Bookings (No Capacity)</div>
                        <div style="font-size: 0.7rem; color: #8c7e6c; margin-top: 4px;">This Month</div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-3">
                    <a href="{{ route('bookings.calendar') }}" class="quick-action-btn mb-0">
                        <i class="fe fe-calendar"></i>
                        <span>Open Booking Calendar</span>
                    </a>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <a href="{{ route('bookings.index') }}" class="quick-action-btn mb-0">
                        <i class="fe fe-list"></i>
                        <span>Manage Bookings &amp; Studio Hire</span>
                    </a>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <a href="{{ route('reports.index') }}" class="quick-action-btn mb-0">
                        <i class="fe fe-pie-chart"></i>
                        <span>Advanced Analytics &amp; Reports</span>
                    </a>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <a href="{{ route('chairs.index') }}" class="quick-action-btn mb-0">
                        <i class="fe fe-grid"></i>
                        <span>Chairs &amp; Studio Inventory</span>
                    </a>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-xl-12">
                    <div class="panel-card">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <h5 class="mb-0 border-0 pb-0">Weekly Chair Revenue: Payment Date vs Actual Usage Date</h5>
                            <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-dark">Open Full Report →</a>
                        </div>
                        <div id="revenue-chart" class="chart-box"></div>
                    </div>
                </div>
            </div>

            <!-- Schedule and Sidebar Info -->
            <div class="row g-4">
                <!-- Appointment Schedule -->
                <div class="col-xl-8">
                    <div class="panel-card">
                        <h5>Upcoming Schedule (Next 7 Days)</h5>
                        <div class="table-responsive">
                            <table class="table table-appointments mb-0">
                                <thead>
                                    <tr>
                                        <th>Date &amp; Time</th>
                                        <th>Customer</th>
                                        <th>Space / Chair</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($stats['appointments'] as $appt)
                                        <tr>
                                            <td class="fw-bold" style="color: var(--salon-dark-gold);">{{ $appt['date'] }} · {{ $appt['time'] }}</td>
                                            <td class="fw-semibold">{{ $appt['customer'] }}</td>
                                            <td>
                                                @if(!empty($appt['is_studio']))
                                                    <span class="badge text-white" style="background:#461111;">{{ $appt['service'] }}</span>
                                                @else
                                                    {{ $appt['service'] }}
                                                @endif
                                            </td>
                                            <td class="fw-bold">£{{ number_format($appt['price'], 2) }}</td>
                                            <td>
                                                <span class="badge-appt scheduled">{{ $appt['status'] }}</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">No upcoming bookings in the next 7 days.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Right Sidebar Details -->
                <div class="col-xl-4">
                    <!-- Today's Bookings Sidebar -->
                    <div class="panel-card">
                        <h5>Today's Bookings</h5>
                        @if(count($stats['appointments']) > 0)
                            @foreach($stats['appointments'] as $appt)
                                <div class="stylist-item align-items-start">
                                    <div class="kpi-icon" style="width: 40px; height: 40px; background: rgba(198,163,77,0.1); color: var(--salon-gold); flex-shrink: 0; display:flex; align-items:center; justify-content:center; border-radius: 8px;">
                                        <i class="fe fe-calendar"></i>
                                    </div>
                                    <div class="ms-3">
                                        <h6 class="fw-bold mb-0 text-dark">{{ $appt['customer'] }}</h6>
                                        <small class="text-muted d-block">{{ $appt['service'] }}</small>
                                        <small class="text-muted d-block"><i class="fe fe-clock"></i> {{ $appt['time'] }}</small>
                                    </div>
                                    <div class="ms-auto text-end">
                                        <div class="fw-bold text-dark">£{{ number_format($appt['price']) }}</div>
                                        @if($appt['status'] == 'Completed')
                                            <span class="badge-status active mt-1 d-inline-block">{{ $appt['status'] }}</span>
                                        @elseif($appt['status'] == 'In Progress')
                                            <span class="badge-status mt-1 d-inline-block" style="background: rgba(52, 152, 219, 0.15); color: var(--accent-blue);">{{ $appt['status'] }}</span>
                                        @else
                                            <span class="badge-status break mt-1 d-inline-block">{{ $appt['status'] }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="text-center py-4 text-muted">
                                <i class="fe fe-calendar mb-2" style="font-size: 2rem; opacity: 0.5;"></i>
                                <p class="mb-0">No bookings for today.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

@section('JScript')
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.49.1/dist/apexcharts.min.js" crossorigin="anonymous"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof ApexCharts === 'undefined') {
        console.error('ApexCharts failed to load.');
        return;
    }

    var gold = '#c6a34d';
    var darkGold = '#aa8632';
    var dark = '#121212';

    // Revenue Spline Chart (Payment Date vs Actual Usage Date)
    var revenueOptions = {
        series: [{
            name: 'By Payment Date (Cash Received)',
            data: @json($stats['revenue_chart']['payment_data'])
        }, {
            name: 'By Actual Usage Date (Sessions)',
            data: @json($stats['revenue_chart']['usage_data'])
        }],
        chart: {
            type: 'area',
            height: 320,
            toolbar: { show: false },
            fontFamily: 'inherit'
        },
        colors: ['#2ecc71', gold],
        dataLabels: { enabled: false },
        stroke: { curve: 'smooth', width: 3 },
        legend: {
            position: 'top',
            horizontalAlign: 'right'
        },
        xaxis: {
            categories: @json($stats['revenue_chart']['categories']),
            labels: { style: { colors: '#8c7e6c', fontWeight: 600 } }
        },
        yaxis: {
            labels: {
                formatter: function (value) { return '£' + value.toLocaleString(); },
                style: { colors: '#8c7e6c', fontWeight: 600 }
            }
        },
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.45,
                opacityTo: 0.05,
                stops: [0, 90, 100]
            }
        },
        grid: { borderColor: '#f9f6f0' },
        tooltip: {
            y: { formatter: function (val) { return '£' + val.toLocaleString(); } }
        }
    };

    var revenueChart = new ApexCharts(document.querySelector("#revenue-chart"), revenueOptions);
    revenueChart.render();
});
</script>
@endsection
