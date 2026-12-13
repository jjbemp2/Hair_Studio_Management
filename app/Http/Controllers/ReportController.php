<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;
use App\Models\UserPackage;
use App\Models\Chair;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $dateMode = Booking::resolveDateMode($request->input('date_mode'));
        $dateColumn = Booking::dateColumnForMode($dateMode);
        $operatingHours = (int) $request->input('operating_hours', 12) === 24 ? 24 : 12;
        $bookingType = in_array($request->input('booking_type'), [Booking::BOOKING_TYPE_CHAIR, Booking::BOOKING_TYPE_STUDIO], true)
            ? $request->input('booking_type')
            : 'all';
        $filter = $request->input('filter');

        if ($filter) {
            $endDate = Carbon::today()->endOfDay();
            if ($filter === 'daily') {
                $startDate = Carbon::today()->startOfDay();
            } elseif ($filter === 'weekly') {
                $startDate = Carbon::today()->subDays(6)->startOfDay();
            } elseif ($filter === 'monthly') {
                $startDate = Carbon::today()->subDays(29)->startOfDay();
            } elseif ($filter === 'yearly') {
                $startDate = Carbon::today()->subDays(364)->startOfDay();
            } else {
                $startDate = Carbon::today()->subDays(29)->startOfDay();
            }
        } else {
            $startDate = $request->input('start_date')
                ? Carbon::parse($request->input('start_date'))->startOfDay()
                : Carbon::today()->subDays(29)->startOfDay();
            $endDate = $request->input('end_date')
                ? Carbon::parse($request->input('end_date'))->endOfDay()
                : Carbon::today()->endOfDay();
        }

        if ($endDate->lt($startDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        // Export CSV for the current date mode & date range
        if ($request->input('export') === 'csv') {
            return $this->exportCsv($startDate, $endDate, $dateMode);
        }
        if ($request->input('export') === 'customers_csv') {
            $customerBreakdown = $this->buildCustomerBreakdown($startDate, $endDate, $dateMode);
            return $this->exportCustomersCsv($customerBreakdown, $startDate, $endDate, $dateMode);
        }

        // 1. Core Metrics (filtered by active date mode + booking_type)
        $totalBookings = Booking::inDateRange($startDate, $endDate, $dateMode)->ofType($bookingType)->count();

        $totalRevenue = (float) Booking::inDateRange($startDate, $endDate, $dateMode)
            ->ofType($bookingType)
            ->revenueEligible()
            ->sum('total_amount');

        $totalDiscounts = (float) Booking::inDateRange($startDate, $endDate, $dateMode)
            ->ofType($bookingType)
            ->whereNotNull('coupon_code')
            ->sum('discount_amount');

        // Separate Chair vs Full Studio Hire totals
        $chairBookingsCount = Booking::inDateRange($startDate, $endDate, $dateMode)
            ->ofType(Booking::BOOKING_TYPE_CHAIR)
            ->count();
        $chairRevenue = (float) Booking::inDateRange($startDate, $endDate, $dateMode)
            ->ofType(Booking::BOOKING_TYPE_CHAIR)
            ->revenueEligible()
            ->sum('total_amount');

        $studioBookingsCount = Booking::inDateRange($startDate, $endDate, $dateMode)
            ->ofType(Booking::BOOKING_TYPE_STUDIO)
            ->count();
        $studioRevenue = (float) Booking::inDateRange($startDate, $endDate, $dateMode)
            ->ofType(Booking::BOOKING_TYPE_STUDIO)
            ->revenueEligible()
            ->sum('total_amount');

        // Package / Bundle sales in range (cash received on created_at)
        $packageSalesCount = $bookingType === Booking::BOOKING_TYPE_STUDIO
            ? 0
            : UserPackage::whereBetween('created_at', [$startDate, $endDate])->count();
        $packageSalesRevenue = $bookingType === Booking::BOOKING_TYPE_STUDIO
            ? 0.0
            : (float) UserPackage::whereBetween('created_at', [$startDate, $endDate])->sum('price_paid');

        // Side-by-side comparison across both date modes for the selected range
        $paymentDateRevenue = (float) Booking::inDateRange($startDate, $endDate, Booking::DATE_MODE_PAYMENT)
            ->ofType($bookingType)
            ->revenueEligible()
            ->sum('total_amount') + $packageSalesRevenue;
        $paymentDateBookingsCount = Booking::inDateRange($startDate, $endDate, Booking::DATE_MODE_PAYMENT)->ofType($bookingType)->count();

        $usageDateRevenue = (float) Booking::inDateRange($startDate, $endDate, Booking::DATE_MODE_USAGE)
            ->ofType($bookingType)
            ->revenueEligible()
            ->sum('total_amount');
        $usageDateBookingsCount = Booking::inDateRange($startDate, $endDate, Booking::DATE_MODE_USAGE)->ofType($bookingType)->count();

        // 2. Revenue Trends (both Payment Date & Actual Usage Date)
        $usageTrends = $this->dailyRevenueMap($startDate, $endDate, Booking::DATE_MODE_USAGE);
        $paymentTrends = $this->dailyRevenueMap($startDate, $endDate, Booking::DATE_MODE_PAYMENT);
        $packageTrends = $bookingType === Booking::BOOKING_TYPE_STUDIO
            ? []
            : UserPackage::whereBetween('created_at', [$startDate, $endDate])
                ->select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(price_paid) as revenue'))
                ->groupBy('date')
                ->pluck('revenue', 'date')
                ->toArray();

        $trendDates = [];
        $trendRevenues = [];
        $trendUsageRevenues = [];
        $trendPaymentRevenues = [];

        $currentDate = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->startOfDay();

        while ($currentDate->lte($end)) {
            $dateString = $currentDate->format('Y-m-d');
            $trendDates[] = $currentDate->format('M d');

            $usageVal = isset($usageTrends[$dateString]) ? (float) $usageTrends[$dateString] : 0.0;
            $paymentVal = (isset($paymentTrends[$dateString]) ? (float) $paymentTrends[$dateString] : 0.0)
                + (isset($packageTrends[$dateString]) ? (float) $packageTrends[$dateString] : 0.0);

            $trendUsageRevenues[] = $usageVal;
            $trendPaymentRevenues[] = $paymentVal;
            $trendRevenues[] = $dateMode === Booking::DATE_MODE_PAYMENT ? $paymentVal : $usageVal;

            $currentDate->addDay();
        }

        // 3. Unified Customer / Account Revenue Breakdown (Registered + Guest + Packages)
        $customerBreakdown = $this->buildCustomerBreakdown($startDate, $endDate, $dateMode);
        $topCustomers = $customerBreakdown->take(10)->values();

        // 4. Chair Utilization
        $chairUtilization = Chair::withCount(['bookings' => function ($q) use ($startDate, $endDate, $dateMode) {
                $q->inDateRange($startDate, $endDate, $dateMode);
            }])
            ->orderByDesc('bookings_count')
            ->get();

        // 5. Booking Status Distribution
        $statusDistribution = Booking::inDateRange($startDate, $endDate, $dateMode)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status')
            ->toArray();

        // 6. Peak Session Hours (always based on session start_datetime hour)
        $hourExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%H', start_datetime) AS INTEGER)"
            : 'HOUR(start_datetime)';

        $peakHoursData = Booking::inDateRange($startDate, $endDate, $dateMode)
            ->select(DB::raw("{$hourExpr} as hour"), DB::raw('count(*) as count'))
            ->groupBy('hour')
            ->orderBy('hour')
            ->get();

        $peakHours = [];
        foreach ($peakHoursData as $row) {
            $amPm = Carbon::createFromTime((int) $row->hour, 0, 0)->format('g A');
            $peakHours[$amPm] = $row->count;
        }

        // 7. Common Durations
        $commonDurationsData = Booking::inDateRange($startDate, $endDate, $dateMode)
            ->select('duration_hours', DB::raw('count(*) as count'))
            ->groupBy('duration_hours')
            ->orderBy('duration_hours')
            ->get();

        $commonDurations = [];
        foreach ($commonDurationsData as $row) {
            $commonDurations[$row->duration_hours . ' Hours'] = $row->count;
        }

        // 8. Detailed Chair Bookings Ledger (shows both Payment Date & Actual Usage Date)
        $bookings = Booking::with(['user:id,name,email', 'chairs:id,name'])
            ->inDateRange($startDate, $endDate, $dateMode)
            ->ofType($bookingType)
            ->orderByDesc($dateColumn)
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        // 9. Booking Lead Time & Cash Flow Forecasting
        $leadTimeBuckets = [
            'Same Day (<24h)' => ['count' => 0, 'revenue' => 0.0],
            '1–3 Days'        => ['count' => 0, 'revenue' => 0.0],
            '4–7 Days'        => ['count' => 0, 'revenue' => 0.0],
            '8–14 Days'       => ['count' => 0, 'revenue' => 0.0],
            '15–30 Days'      => ['count' => 0, 'revenue' => 0.0],
            '30+ Days'        => ['count' => 0, 'revenue' => 0.0],
        ];

        $totalLeadHours = 0.0;
        $leadCount = 0;

        foreach ($bookings as $b) {
            if (!$b->start_datetime) {
                continue;
            }
            $refTime = ($dateMode === Booking::DATE_MODE_PAYMENT && $b->paid_at)
                ? $b->paid_at
                : $b->created_at;
            if (!$refTime) {
                continue;
            }

            $hours = max(0, $refTime->diffInHours($b->start_datetime, false));
            $b->lead_time_hours = $hours;
            $b->lead_time_days = round($hours / 24, 1);

            $totalLeadHours += $hours;
            $leadCount++;

            $rev = in_array($b->status, ['confirmed', 'completed'], true) ? (float) $b->total_amount : 0.0;

            if ($hours < 24) {
                $bucket = 'Same Day (<24h)';
            } elseif ($hours < 72) {
                $bucket = '1–3 Days';
            } elseif ($hours < 168) {
                $bucket = '4–7 Days';
            } elseif ($hours < 336) {
                $bucket = '8–14 Days';
            } elseif ($hours < 720) {
                $bucket = '15–30 Days';
            } else {
                $bucket = '30+ Days';
            }

            $leadTimeBuckets[$bucket]['count']++;
            $leadTimeBuckets[$bucket]['revenue'] += $rev;
        }

        $avgLeadHours = $leadCount > 0 ? round($totalLeadHours / $leadCount, 1) : 0.0;
        $avgLeadDays = $leadCount > 0 ? round($avgLeadHours / 24, 1) : 0.0;

        $upcomingCommittedRevenue = (float) Booking::where('start_datetime', '>=', now())
            ->revenueEligible()
            ->sum('total_amount');
        $upcomingCommittedCount = Booking::where('start_datetime', '>=', now())
            ->revenueEligible()
            ->count();

        $upcomingPendingRevenue = (float) Booking::where('start_datetime', '>=', now())
            ->whereIn('status', ['pending_approval', 'pending_payment'])
            ->sum('total_amount');
        $upcomingPendingCount = Booking::where('start_datetime', '>=', now())
            ->whereIn('status', ['pending_approval', 'pending_payment'])
            ->count();

        // 10. Weekly & Monthly Chair Hours Booked + Utilisation Rates (12h vs 24h)
        $activeChairsCount = max(1, Chair::where('status', '!=', 'maintenance')->count());
        [$weeklyUtilisation, $monthlyUtilisation, $totalChairHoursBooked, $overallUtilisationPct] =
            $this->buildChairUtilisationBreakdown($startDate, $endDate, $dateMode, $operatingHours);

        return view('admin.reports.index', compact(
            'dateMode',
            'operatingHours',
            'bookingType',
            'startDate',
            'endDate',
            'totalBookings',
            'totalRevenue',
            'totalDiscounts',
            'chairBookingsCount',
            'chairRevenue',
            'studioBookingsCount',
            'studioRevenue',
            'packageSalesCount',
            'packageSalesRevenue',
            'activeChairsCount',
            'paymentDateRevenue',
            'paymentDateBookingsCount',
            'usageDateRevenue',
            'usageDateBookingsCount',
            'trendDates',
            'trendRevenues',
            'trendUsageRevenues',
            'trendPaymentRevenues',
            'topCustomers',
            'customerBreakdown',
            'chairUtilization',
            'statusDistribution',
            'peakHours',
            'commonDurations',
            'bookings',
            'leadTimeBuckets',
            'avgLeadHours',
            'avgLeadDays',
            'upcomingCommittedRevenue',
            'upcomingCommittedCount',
            'upcomingPendingRevenue',
            'upcomingPendingCount',
            'weeklyUtilisation',
            'monthlyUtilisation',
            'totalChairHoursBooked',
            'overallUtilisationPct'
        ));
    }

    private function buildChairUtilisationBreakdown(
        Carbon $startDate,
        Carbon $endDate,
        string $dateMode,
        int $operatingHours
    ): array {
        $activeChairs = max(1, Chair::where('status', '!=', 'maintenance')->count());
        $dateCol = Booking::dateColumnForMode($dateMode);

        $rows = DB::table('booking_chairs')
            ->join('bookings', 'booking_chairs.booking_id', '=', 'bookings.id')
            ->where('bookings.booking_type', Booking::BOOKING_TYPE_CHAIR)
            ->whereIn('bookings.status', ['confirmed', 'completed'])
            ->when($dateMode === Booking::DATE_MODE_PAYMENT, fn ($q) => $q->whereNotNull('bookings.paid_at'))
            ->whereBetween("bookings.{$dateCol}", [$startDate, $endDate])
            ->get(['booking_chairs.start_time', 'booking_chairs.end_time']);

        $weeklyHours = [];
        $monthlyHours = [];
        $totalHours = 0.0;

        foreach ($rows as $r) {
            $s = Carbon::parse($r->start_time);
            $e = Carbon::parse($r->end_time);
            $hrs = max(0, $s->diffInMinutes($e, false) / 60);
            $totalHours += $hrs;

            $wKey = $s->copy()->startOfWeek()->format('Y-m-d');
            $monthlyKey = $s->format('Y-m');

            $weeklyHours[$wKey] = ($weeklyHours[$wKey] ?? 0.0) + $hrs;
            $monthlyHours[$monthlyKey] = ($monthlyHours[$monthlyKey] ?? 0.0) + $hrs;
        }

        // Build ordered weekly buckets across [$startDate, $endDate]
        $weekly = [];
        $cursor = $startDate->copy()->startOfWeek();
        $endLimit = $endDate->copy()->startOfDay();
        while ($cursor->lte($endLimit)) {
            $wStart = $cursor->copy();
            $wEnd = $cursor->copy()->endOfWeek();
            $effStart = $wStart->lt($startDate) ? $startDate->copy()->startOfDay() : $wStart->copy()->startOfDay();
            $effEnd = $wEnd->gt($endDate) ? $endDate->copy()->startOfDay() : $wEnd->copy()->startOfDay();
            $days = max(1, $effStart->diffInDays($effEnd) + 1);

            $wKey = $wStart->format('Y-m-d');
            $booked = round($weeklyHours[$wKey] ?? 0.0, 1);
            $capacity = $activeChairs * $operatingHours * $days;
            $pct = $capacity > 0 ? round(($booked / $capacity) * 100, 1) : 0.0;

            $weekly[] = [
                'label' => $wStart->format('d M') . ' – ' . $wEnd->format('d M'),
                'booked_hours' => $booked,
                'capacity_hours' => $capacity,
                'utilisation_pct' => $pct,
            ];
            $cursor->addWeek();
        }

        // Build ordered monthly buckets across [$startDate, $endDate]
        $monthly = [];
        $mCursor = $startDate->copy()->startOfMonth();
        $mEndLimit = $endDate->copy()->startOfMonth();
        while ($mCursor->lte($mEndLimit)) {
            $mStart = $mCursor->copy()->startOfMonth();
            $mEnd = $mCursor->copy()->endOfMonth();
            $effStart = $mStart->lt($startDate) ? $startDate->copy()->startOfDay() : $mStart->copy()->startOfDay();
            $effEnd = $mEnd->gt($endDate) ? $endDate->copy()->startOfDay() : $mEnd->copy()->startOfDay();
            $days = max(1, $effStart->diffInDays($effEnd) + 1);

            $mKey = $mStart->format('Y-m');
            $booked = round($monthlyHours[$mKey] ?? 0.0, 1);
            $capacity = $activeChairs * $operatingHours * $days;
            $pct = $capacity > 0 ? round(($booked / $capacity) * 100, 1) : 0.0;

            $monthly[] = [
                'label' => $mStart->format('M Y'),
                'booked_hours' => $booked,
                'capacity_hours' => $capacity,
                'utilisation_pct' => $pct,
            ];
            $mCursor->addMonth();
        }

        $totalDays = max(1, $startDate->copy()->startOfDay()->diffInDays($endDate->copy()->startOfDay()) + 1);
        $totalCapacity = $activeChairs * $operatingHours * $totalDays;
        $overallPct = $totalCapacity > 0 ? round(($totalHours / $totalCapacity) * 100, 1) : 0.0;

        return [$weekly, $monthly, round($totalHours, 1), $overallPct];
    }

    private function buildCustomerBreakdown(Carbon $startDate, Carbon $endDate, string $dateMode)
    {
        $bookings = Booking::with('user:id,name,email')
            ->inDateRange($startDate, $endDate, $dateMode)
            ->get();

        $packages = UserPackage::with('user:id,name,email')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $accounts = [];

        foreach ($bookings as $b) {
            $key = $b->user_id
                ? 'user_' . $b->user_id
                : 'guest_' . strtolower(trim((string) ($b->guest_email ?: ($b->guest_name ?: 'unknown_' . $b->id))));

            if (!isset($accounts[$key])) {
                $accounts[$key] = [
                    'name' => $b->user->name ?? ($b->guest_name ?? 'Guest'),
                    'email' => $b->user->email ?? ($b->guest_email ?? '—'),
                    'is_registered' => (bool) $b->user_id,
                    'bookings_count' => 0,
                    'hours_booked' => 0,
                    'booking_revenue' => 0.0,
                    'packages_count' => 0,
                    'package_revenue' => 0.0,
                    'discounts' => 0.0,
                    'refunds' => 0.0,
                    'net_revenue' => 0.0,
                ];
            }

            $accounts[$key]['bookings_count']++;
            $accounts[$key]['hours_booked'] += (int) $b->duration_hours;
            $accounts[$key]['discounts'] += (float) $b->discount_amount;

            if (in_array($b->status, ['confirmed', 'completed'], true)) {
                $accounts[$key]['booking_revenue'] += (float) $b->total_amount;
            }
            if ($b->refunded_at || $b->refund_status === 'succeeded') {
                $accounts[$key]['refunds'] += (float) ($b->refunded_amount ?? 0);
            }
        }

        foreach ($packages as $pkg) {
            $key = 'user_' . $pkg->user_id;
            if (!isset($accounts[$key])) {
                $accounts[$key] = [
                    'name' => $pkg->user->name ?? 'User #' . $pkg->user_id,
                    'email' => $pkg->user->email ?? '—',
                    'is_registered' => true,
                    'bookings_count' => 0,
                    'hours_booked' => 0,
                    'booking_revenue' => 0.0,
                    'packages_count' => 0,
                    'package_revenue' => 0.0,
                    'discounts' => 0.0,
                    'refunds' => 0.0,
                    'net_revenue' => 0.0,
                ];
            }
            $accounts[$key]['packages_count']++;
            $accounts[$key]['package_revenue'] += (float) $pkg->price_paid;
        }

        return collect($accounts)->map(function ($row) {
            $row['net_revenue'] = round(($row['booking_revenue'] + $row['package_revenue']) - $row['refunds'], 2);
            return $row;
        })->sortByDesc('net_revenue')->values();
    }

    private function exportCustomersCsv($customerBreakdown, Carbon $startDate, Carbon $endDate, string $dateMode)
    {
        $filename = sprintf(
            'customer-revenue-%s-%s-to-%s.csv',
            $dateMode === Booking::DATE_MODE_PAYMENT ? 'payment-date' : 'usage-date',
            $startDate->format('Y-m-d'),
            $endDate->format('Y-m-d')
        );

        return response()->streamDownload(function () use ($customerBreakdown) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Customer / Account',
                'Email',
                'Account Type',
                'Bookings',
                'Hours Booked',
                'Packages Bought',
                'Package Revenue (GBP)',
                'Booking Revenue (GBP)',
                'Discounts (GBP)',
                'Refunds (GBP)',
                'Net Revenue (GBP)',
            ]);

            foreach ($customerBreakdown as $row) {
                fputcsv($handle, [
                    $row['name'],
                    $row['email'],
                    $row['is_registered'] ? 'Registered' : 'Guest',
                    $row['bookings_count'],
                    $row['hours_booked'],
                    $row['packages_count'],
                    number_format($row['package_revenue'], 2, '.', ''),
                    number_format($row['booking_revenue'], 2, '.', ''),
                    number_format($row['discounts'], 2, '.', ''),
                    number_format($row['refunds'], 2, '.', ''),
                    number_format($row['net_revenue'], 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function dailyRevenueMap(Carbon $startDate, Carbon $endDate, string $mode): array
    {
        $column = Booking::dateColumnForMode($mode);

        return Booking::inDateRange($startDate, $endDate, $mode)
            ->revenueEligible()
            ->select(
                DB::raw("DATE({$column}) as date"),
                DB::raw('SUM(total_amount) as revenue')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('revenue', 'date')
            ->toArray();
    }

    private function exportCsv(Carbon $startDate, Carbon $endDate, string $dateMode)
    {
        $dateColumn = Booking::dateColumnForMode($dateMode);
        $bookings = Booking::with(['user:id,name,email', 'chairs:id,name'])
            ->inDateRange($startDate, $endDate, $dateMode)
            ->orderByDesc($dateColumn)
            ->orderByDesc('id')
            ->get();

        $filename = sprintf(
            'chair-bookings-%s-%s-to-%s.csv',
            $dateMode === Booking::DATE_MODE_PAYMENT ? 'payment-date' : 'usage-date',
            $startDate->format('Y-m-d'),
            $endDate->format('Y-m-d')
        );

        return response()->streamDownload(function () use ($bookings) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Booking ID',
                'Customer Name',
                'Customer Email',
                'Account Type',
                'Chairs',
                'Payment Date (UK)',
                'Actual Usage Start (UK)',
                'Actual Usage End (UK)',
                'Duration (Hours)',
                'Lead Time (Days)',
                'Status',
                'Total Amount (GBP)',
                'Discount Amount (GBP)',
                'Coupon Code',
            ]);

            $tz = config('app.timezone');
            foreach ($bookings as $booking) {
                fputcsv($handle, [
                    $booking->id,
                    $booking->user->name ?? ($booking->guest_name ?? 'Guest'),
                    $booking->user->email ?? ($booking->guest_email ?? ''),
                    $booking->user_id ? 'Registered' : 'Guest',
                    $booking->chairs->pluck('name')->implode(', '),
                    $booking->paid_at ? $booking->paid_at->copy()->timezone($tz)->format('Y-m-d H:i') : 'Unpaid',
                    $booking->start_datetime ? $booking->start_datetime->copy()->timezone($tz)->format('Y-m-d H:i') : '',
                    $booking->end_datetime ? $booking->end_datetime->copy()->timezone($tz)->format('Y-m-d H:i') : '',
                    $booking->duration_hours,
                    ($booking->start_datetime && ($booking->paid_at || $booking->created_at))
                        ? round(max(0, ($booking->paid_at ?? $booking->created_at)->diffInHours($booking->start_datetime, false)) / 24, 1)
                        : 0,
                    $booking->status,
                    number_format((float) $booking->total_amount, 2, '.', ''),
                    number_format((float) $booking->discount_amount, 2, '.', ''),
                    $booking->coupon_code ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
