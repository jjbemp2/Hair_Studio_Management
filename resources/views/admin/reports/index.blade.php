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
        border-color: #c6a34d;
        border-top: 3px solid #121212;
        box-shadow: 0 10px 28px rgba(18, 18, 18, 0.08);
    }
    .kpi-sub {
        font-size: 0.78rem;
        color: #776b5d;
        margin-top: 0.35rem;
    }
    .report-filter-card {
        background: #fff;
        border-radius: 14px;
        border: 1px solid #eae2d5;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
        padding: 1.15rem 1.25rem;
        margin-bottom: 1.5rem;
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
        padding: 0.42rem 0.9rem;
        border-radius: 7px;
        font-size: 0.8rem;
        font-weight: 600;
        color: #5c5144;
        text-decoration: none;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .date-mode-pill:hover {
        color: #121212;
    }
    .date-mode-pill.active {
        background: #121212;
        color: #fff;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
    }
    .report-card {
        background: #fff;
        border-radius: 14px;
        border: 1px solid #eae2d5;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
    }
    .report-card .card-header {
        background: transparent;
        padding: 1.15rem 1.35rem 0.35rem;
        display: block !important;
    }
    .report-card .card-title {
        font-size: 1rem;
        font-weight: 700;
        color: #121212;
        display: block;
    }
    .forecast-box {
        border-radius: 10px !important;
        padding: 0.95rem 1.1rem;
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

        <!-- UNIFIED FILTER BAR -->
        <div class="report-filter-card">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-3 border-bottom" style="border-color:#f1ece1 !important;">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="small fw-bold text-uppercase me-1" style="color:#8c7e6c; letter-spacing:0.6px;">Quick Range:</span>
                    <a href="{{ route('reports.index', ['filter' => 'daily', 'date_mode' => $dateMode]) }}" class="btn btn-sm {{ request('filter') == 'daily' ? 'btn-dark' : 'btn-outline-dark' }}">Daily</a>
                    <a href="{{ route('reports.index', ['filter' => 'weekly', 'date_mode' => $dateMode]) }}" class="btn btn-sm {{ request('filter') == 'weekly' ? 'btn-dark' : 'btn-outline-dark' }}">Weekly</a>
                    <a href="{{ route('reports.index', ['filter' => 'monthly', 'date_mode' => $dateMode]) }}" class="btn btn-sm {{ request('filter') == 'monthly' || (!request()->has('filter') && !request()->has('start_date')) ? 'btn-dark' : 'btn-outline-dark' }}">Monthly</a>
                    <a href="{{ route('reports.index', ['filter' => 'yearly', 'date_mode' => $dateMode]) }}" class="btn btn-sm {{ request('filter') == 'yearly' ? 'btn-dark' : 'btn-outline-dark' }}">Yearly</a>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="small fw-bold text-uppercase" style="color:#8c7e6c; letter-spacing:0.6px;">View By:</span>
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

            <form method="GET" action="{{ route('reports.index') }}" class="row g-3 align-items-end">
                <input type="hidden" name="date_mode" value="{{ $dateMode }}">
                <div class="col-md-2">
                    <label class="form-label mb-1" style="font-size:0.75rem; font-weight:700; color:#8c7e6c; text-transform:uppercase; letter-spacing:0.5px;">Booking Type</label>
                    <select name="booking_type" class="form-select">
                        <option value="all" {{ ($bookingType ?? 'all') === 'all' ? 'selected' : '' }}>All</option>
                        <option value="chair" {{ ($bookingType ?? 'all') === 'chair' ? 'selected' : '' }}>Chair Bookings</option>
                        <option value="studio_hire" {{ ($bookingType ?? 'all') === 'studio_hire' ? 'selected' : '' }}>Full Studio Hire</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1" style="font-size:0.75rem; font-weight:700; color:#8c7e6c; text-transform:uppercase; letter-spacing:0.5px;">Operating Day</label>
                    <select name="operating_hours" class="form-select">
                        <option value="12" {{ ($operatingHours ?? 12) === 12 ? 'selected' : '' }}>12 Hours / Day</option>
                        <option value="24" {{ ($operatingHours ?? 12) === 24 ? 'selected' : '' }}>24 Hours / Day</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1" style="font-size:0.75rem; font-weight:700; color:#8c7e6c; text-transform:uppercase; letter-spacing:0.5px;">From Date</label>
                    <input type="date" name="start_date" class="form-control" value="{{ request('start_date', $startDate->format('Y-m-d')) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1" style="font-size:0.75rem; font-weight:700; color:#8c7e6c; text-transform:uppercase; letter-spacing:0.5px;">To Date</label>
                    <input type="date" name="end_date" class="form-control" value="{{ request('end_date', $endDate->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4 d-flex flex-wrap gap-2 justify-content-md-end">
                    <button type="submit" class="btn px-4" style="background:#121212; color:#fff; font-weight:600; border-radius:8px; height:40px;">
                        Generate Report
                    </button>
                    <a href="{{ route('reports.index', ['date_mode' => $dateMode, 'booking_type' => $bookingType ?? 'all', 'start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d'), 'export' => 'csv']) }}"
                       class="btn btn-outline-dark d-inline-flex align-items-center gap-2 px-3" style="border-radius:8px; font-weight:600; height:40px;">
                        <i class="fe fe-download"></i> Export CSV
                    </a>
                </div>
            </form>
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
                    <div class="kpi-sub">
                        {{ $paymentDateBookingsCount }} booking(s)
                        @if(($packageSalesCount ?? 0) > 0)
                            + {{ $packageSalesCount }} package(s) (£{{ number_format($packageSalesRevenue, 2) }})
                        @endif
                    </div>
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

        <!-- SEPARATE REPORTING: CHAIR BOOKINGS VS FULL STUDIO HIRE -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="kpi-card d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Chair Bookings</div>
                        <div class="kpi-value" style="font-size:1.6rem;">£{{ number_format($chairRevenue, 2) }}</div>
                        <div class="kpi-sub">{{ $chairBookingsCount }} chair booking(s)</div>
                    </div>
                    <a href="{{ route('reports.index', ['date_mode' => $dateMode, 'booking_type' => 'chair', 'start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')]) }}" class="btn btn-sm btn-outline-dark">Filter Chairs</a>
                </div>
            </div>
            <div class="col-md-6">
                <div class="kpi-card d-flex justify-content-between align-items-center" style="border-left: 4px solid #461111;">
                    <div>
                        <div class="kpi-label">Full Studio Hire (Exclusive)</div>
                        <div class="kpi-value" style="font-size:1.6rem;">£{{ number_format($studioRevenue, 2) }}</div>
                        <div class="kpi-sub">{{ $studioBookingsCount }} exclusive studio booking(s)</div>
                    </div>
                    <a href="{{ route('reports.index', ['date_mode' => $dateMode, 'booking_type' => 'studio_hire', 'start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')]) }}" class="btn btn-sm btn-outline-dark">Filter Studio</a>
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

        <!-- WEEKLY & MONTHLY CHAIR HOURS + UTILISATION (12H / 24H) -->
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h4 class="fw-bold mb-0">Chair Hours &amp; Utilisation ({{ $operatingHours }}-Hour Operating Day)</h4>
                        <small class="text-muted">Total Chair Hours Booked: <strong>{{ $totalChairHoursBooked }} hrs</strong> · Overall Utilisation: <strong>{{ $overallUtilisationPct }}%</strong> ({{ $activeChairsCount ?? 7 }} active chairs)</small>
                    </div>
                    <div class="date-mode-pills">
                        <a href="{{ route('reports.index', array_merge(request()->query(), ['operating_hours' => 12, 'start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')])) }}"
                           class="date-mode-pill {{ ($operatingHours ?? 12) === 12 ? 'active' : '' }}">12-Hour Day</a>
                        <a href="{{ route('reports.index', array_merge(request()->query(), ['operating_hours' => 24, 'start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')])) }}"
                           class="date-mode-pill {{ ($operatingHours ?? 12) === 24 ? 'active' : '' }}">24-Hour Day</a>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 col-md-12">
                <div class="card report-card h-100">
                    <div class="card-header border-bottom-0">
                        <h3 class="card-title mb-0">Weekly Chair Hours &amp; Utilisation %</h3>
                        <small class="text-muted">Booked chair hours vs % of {{ $operatingHours }}h/day capacity.</small>
                    </div>
                    <div class="card-body">
                        <div id="weekly-utilisation-chart"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 col-md-12">
                <div class="card report-card h-100">
                    <div class="card-header border-bottom-0">
                        <h3 class="card-title mb-0">Monthly Chair Hours &amp; Utilisation %</h3>
                        <small class="text-muted">Monthly booked hours &amp; occupancy rate.</small>
                    </div>
                    <div class="card-body">
                        <div id="monthly-utilisation-chart"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BOOKING LEAD TIME & CASH FLOW FORECAST -->
        <div class="row g-4 mb-4">
            <div class="col-lg-8 col-md-12">
                <div class="card report-card h-100">
                    <div class="card-header border-bottom-0">
                        <h3 class="card-title mb-0">Booking Lead Time Distribution</h3>
                        <small class="text-muted">How far in advance customers book before their session date.</small>
                    </div>
                    <div class="card-body">
                        <div id="lead-time-chart"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-12">
                <div class="card report-card h-100">
                    <div class="card-header border-bottom-0">
                        <h3 class="card-title mb-0">Cash Flow Forecast</h3>
                        <small class="text-muted">Advance booking behaviour &amp; upcoming committed revenue.</small>
                    </div>
                    <div class="card-body d-flex flex-column justify-content-between gap-3">
                        <div class="forecast-box" style="background:#faf8f5; border:1px solid #eae2d5;">
                            <div class="small fw-bold text-uppercase" style="color:#8c7e6c; letter-spacing:0.6px;">Average Lead Time</div>
                            <div class="fs-3 fw-bold text-dark mt-1">{{ $avgLeadDays }} days</div>
                            <div class="small text-muted">{{ $avgLeadHours }} hours average advance notice</div>
                        </div>
                        <div class="forecast-box" style="background:rgba(46,204,113,0.08); border:1px solid rgba(46,204,113,0.25);">
                            <div class="small fw-bold text-uppercase" style="color:#27ae60; letter-spacing:0.6px;">Upcoming Committed Cash</div>
                            <div class="fs-3 fw-bold text-dark mt-1">£{{ number_format($upcomingCommittedRevenue, 2) }}</div>
                            <div class="small text-muted">{{ $upcomingCommittedCount }} confirmed future booking(s)</div>
                        </div>
                        <div class="forecast-box" style="background:rgba(230,126,34,0.08); border:1px solid rgba(230,126,34,0.25);">
                            <div class="small fw-bold text-uppercase" style="color:#d35400; letter-spacing:0.6px;">Upcoming Pipeline (Pending)</div>
                            <div class="fs-4 fw-bold text-dark mt-1">£{{ number_format($upcomingPendingRevenue, 2) }}</div>
                            <div class="small text-muted">{{ $upcomingPendingCount }} pending approval/payment</div>
                        </div>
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

        <div class="row g-4 mb-4">
            <!-- Peak Booking Hours Bar Chart -->
            <div class="col-lg-4 col-md-12">
                <div class="card report-card h-100">
                    <div class="card-header border-bottom-0">
                        <h3 class="card-title">Peak Booking Hours</h3>
                    </div>
                    <div class="card-body">
                        <div id="peak-hours-chart" style="width: 100%;"></div>
                    </div>
                </div>
            </div>

            <!-- Common Durations Donut/Bar Chart -->
            <div class="col-lg-4 col-md-12">
                <div class="card report-card h-100">
                    <div class="card-header border-bottom-0">
                        <h3 class="card-title">Most Common Durations</h3>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        <div id="common-durations-chart" style="width: 100%;"></div>
                    </div>
                </div>
            </div>

            <!-- Booking Status Distribution Donut Chart -->
            <div class="col-lg-4 col-md-12">
                <div class="card report-card h-100">
                    <div class="card-header border-bottom-0">
                        <h3 class="card-title">Booking Status Distribution</h3>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        <div id="status-distribution-chart" style="width: 100%;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- CUSTOMER / ACCOUNT REVENUE BREAKDOWN -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card report-card">
                    <div class="card-header border-bottom-0">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <h3 class="card-title mb-0">Revenue Breakdown per Customer / Account</h3>
                                <small class="text-muted">Registered stylists, guest accounts, package purchases, discounts, refunds &amp; net revenue ({{ $customerBreakdown->count() }} account(s)).</small>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <input type="text" id="customer-search-input" class="form-control form-control-sm" placeholder="Search customer or email..." style="width: 220px;">
                                <a href="{{ route('reports.index', ['date_mode' => $dateMode, 'start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d'), 'export' => 'customers_csv']) }}"
                                   class="btn btn-sm btn-outline-dark">
                                    <i class="fe fe-download"></i> Export CSV
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0" id="customer-breakdown-table">
                                <thead class="table-light">
                                    <tr>
                                        <th>Customer / Account</th>
                                        <th class="text-center">Bookings</th>
                                        <th class="text-center">Hours Booked</th>
                                        <th class="text-end">Packages</th>
                                        <th class="text-end">Discounts</th>
                                        <th class="text-end">Refunds</th>
                                        <th class="text-end">Net Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($customerBreakdown as $acc)
                                        <tr class="customer-row">
                                            <td>
                                                <div class="fw-semibold">
                                                    {{ $acc['name'] }}
                                                    @if(!$acc['is_registered'])
                                                        <span class="badge bg-secondary ms-1" style="font-size:0.65rem;">Guest</span>
                                                    @else
                                                        <span class="badge bg-light text-dark border ms-1" style="font-size:0.65rem;">Registered</span>
                                                    @endif
                                                </div>
                                                <small class="text-muted">{{ $acc['email'] }}</small>
                                            </td>
                                            <td class="text-center fw-semibold">{{ $acc['bookings_count'] }}</td>
                                            <td class="text-center">{{ $acc['hours_booked'] }} hrs</td>
                                            <td class="text-end">
                                                @if($acc['packages_count'] > 0)
                                                    <span class="fw-semibold">£{{ number_format($acc['package_revenue'], 2) }}</span>
                                                    <br><small class="text-muted">{{ $acc['packages_count'] }} bundle(s)</small>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-end {{ $acc['discounts'] > 0 ? 'text-warning fw-semibold' : 'text-muted' }}">
                                                {{ $acc['discounts'] > 0 ? '-£' . number_format($acc['discounts'], 2) : '£0.00' }}
                                            </td>
                                            <td class="text-end {{ $acc['refunds'] > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">
                                                {{ $acc['refunds'] > 0 ? '-£' . number_format($acc['refunds'], 2) : '£0.00' }}
                                            </td>
                                            <td class="text-end fw-bold text-success">
                                                £{{ number_format($acc['net_revenue'], 2) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">
                                                No customer activity found in this date range.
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
                                        <th>Lead Time</th>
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
                                                @if($booking->isStudioHire())
                                                    <span class="badge text-white" style="background:#461111;">Full Studio Hire</span>
                                                @else
                                                    @forelse($booking->chairs as $chair)
                                                        <span class="badge bg-light text-dark border">{{ $chair->name }}</span>
                                                    @empty
                                                        <span class="text-muted">—</span>
                                                    @endforelse
                                                @endif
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
                                                @if(isset($booking->lead_time_days))
                                                    <span class="fw-semibold">{{ $booking->lead_time_days == 0.0 ? 'Same day' : $booking->lead_time_days . ' days' }}</span>
                                                    <br><small class="text-muted">{{ $booking->lead_time_hours }} hrs</small>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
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
                                            <td colspan="9" class="text-center text-muted py-4">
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
        var isSinglePoint = trendPaymentRevenues.length <= 1;
        var optionsRevenue = {
            series: [{
                name: 'By Payment Date (Cashflow)',
                data: trendPaymentRevenues
            }, {
                name: 'By Actual Usage Date (Sessions)',
                data: trendUsageRevenues
            }],
            chart: {
                height: 340,
                type: isSinglePoint ? 'bar' : 'area',
                toolbar: { show: false },
                fontFamily: 'Montserrat, sans-serif'
            },
            colors: ['#2ecc71', '#c6a34d'],
            plotOptions: {
                bar: {
                    borderRadius: 6,
                    columnWidth: '28%'
                }
            },
            stroke: {
                curve: 'smooth',
                width: isSinglePoint ? 0 : 3
            },
            markers: {
                size: isSinglePoint ? 0 : 4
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
        var topCustomersSpent = {!! json_encode($topCustomers->pluck('net_revenue')) !!}.map(Number);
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
                        size: '72%',
                        labels: {
                            show: true,
                            name: { show: true, fontSize: '12px', offsetY: -4 },
                            value: { show: true, fontSize: '18px', fontWeight: 700, offsetY: 4 }
                        }
                    }
                }
            },
            dataLabels: { enabled: false },
            legend: {
                position: 'bottom',
                fontSize: '12px',
                fontWeight: 600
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
        var durationKeys = {!! json_encode(array_keys($commonDurations)) !!};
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
                position: 'bottom',
                fontSize: '12px',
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

        // Booking Lead Time Chart
        var leadLabels = {!! json_encode(array_keys($leadTimeBuckets)) !!};
        var leadCounts = {!! json_encode(array_column($leadTimeBuckets, 'count')) !!}.map(Number);
        var leadRevenues = {!! json_encode(array_column($leadTimeBuckets, 'revenue')) !!}.map(Number);
        new ApexCharts(document.querySelector("#lead-time-chart"), {
            series: [{
                name: 'Bookings',
                type: 'column',
                data: leadCounts
            }, {
                name: 'Revenue (£)',
                type: 'line',
                data: leadRevenues
            }],
            chart: {
                height: 310,
                type: 'line',
                toolbar: { show: false },
                fontFamily: 'Montserrat, sans-serif'
            },
            colors: ['#121212', '#c6a34d'],
            stroke: { width: [0, 3], curve: 'smooth' },
            plotOptions: { bar: { borderRadius: 6, columnWidth: '45%' } },
            dataLabels: { enabled: true, enabledOnSeries: [0] },
            xaxis: { categories: leadLabels },
            yaxis: [
                { title: { text: 'Bookings' }, labels: { formatter: function(v) { return Math.round(v); } } },
                { opposite: true, title: { text: 'Revenue (£)' }, labels: { formatter: function(v) { return '£' + v.toFixed(0); } } }
            ],
            legend: { position: 'top', horizontalAlign: 'right' }
        }).render();

        // Weekly & Monthly Chair Hours + Utilisation Charts
        function renderUtilisationChart(selector, rows) {
            var labels = rows.map(function(r) { return r.label; });
            var hours = rows.map(function(r) { return Number(r.booked_hours); });
            var pcts = rows.map(function(r) { return Number(r.utilisation_pct); });
            new ApexCharts(document.querySelector(selector), {
                series: [{
                    name: 'Chair Hours Booked',
                    type: 'column',
                    data: hours
                }, {
                    name: 'Utilisation (%)',
                    type: 'line',
                    data: pcts
                }],
                chart: { height: 300, type: 'line', toolbar: { show: false }, fontFamily: 'Montserrat, sans-serif' },
                colors: ['#3498db', '#2ecc71'],
                stroke: { width: [0, 3], curve: 'smooth' },
                plotOptions: { bar: { borderRadius: 5, columnWidth: '45%' } },
                dataLabels: { enabled: false },
                xaxis: { categories: labels },
                yaxis: [
                    { title: { text: 'Hours' }, labels: { formatter: function(v) { return v.toFixed(0) + 'h'; } } },
                    { opposite: true, min: 0, max: 100, title: { text: 'Utilisation %' }, labels: { formatter: function(v) { return v.toFixed(0) + '%'; } } }
                ],
                legend: { position: 'top', horizontalAlign: 'right' }
            }).render();
        }
        renderUtilisationChart('#weekly-utilisation-chart', {!! json_encode($weeklyUtilisation) !!});
        renderUtilisationChart('#monthly-utilisation-chart', {!! json_encode($monthlyUtilisation) !!});

        // Live search for Customer / Account Breakdown table
        $('#customer-search-input').on('input', function() {
            var q = $(this).val().toLowerCase().trim();
            $('#customer-breakdown-table tbody tr.customer-row').each(function() {
                var text = $(this).text().toLowerCase();
                $(this).toggle(text.indexOf(q) !== -1);
            });
        });

    });
</script>
@endsection
