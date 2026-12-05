<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;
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

        // 1. Core Metrics (filtered by active date mode: usage vs payment)
        $totalBookings = Booking::inDateRange($startDate, $endDate, $dateMode)->count();

        $totalRevenue = (float) Booking::inDateRange($startDate, $endDate, $dateMode)
            ->revenueEligible()
            ->sum('total_amount');

        $totalDiscounts = (float) Booking::inDateRange($startDate, $endDate, $dateMode)
            ->whereNotNull('coupon_code')
            ->sum('discount_amount');

        // Side-by-side comparison across both date modes for the selected range
        $paymentDateRevenue = (float) Booking::inDateRange($startDate, $endDate, Booking::DATE_MODE_PAYMENT)
            ->revenueEligible()
            ->sum('total_amount');
        $paymentDateBookingsCount = Booking::inDateRange($startDate, $endDate, Booking::DATE_MODE_PAYMENT)->count();

        $usageDateRevenue = (float) Booking::inDateRange($startDate, $endDate, Booking::DATE_MODE_USAGE)
            ->revenueEligible()
            ->sum('total_amount');
        $usageDateBookingsCount = Booking::inDateRange($startDate, $endDate, Booking::DATE_MODE_USAGE)->count();

        // 2. Revenue Trends (both Payment Date & Actual Usage Date)
        $usageTrends = $this->dailyRevenueMap($startDate, $endDate, Booking::DATE_MODE_USAGE);
        $paymentTrends = $this->dailyRevenueMap($startDate, $endDate, Booking::DATE_MODE_PAYMENT);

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
            $paymentVal = isset($paymentTrends[$dateString]) ? (float) $paymentTrends[$dateString] : 0.0;

            $trendUsageRevenues[] = $usageVal;
            $trendPaymentRevenues[] = $paymentVal;
            $trendRevenues[] = $dateMode === Booking::DATE_MODE_PAYMENT ? $paymentVal : $usageVal;

            $currentDate->addDay();
        }

        // 3. Top Customers (scoped by active date mode)
        $topCustomers = User::whereHas('bookings', function ($q) use ($startDate, $endDate, $dateMode) {
                $q->inDateRange($startDate, $endDate, $dateMode);
            })
            ->withCount(['bookings' => function ($q) use ($startDate, $endDate, $dateMode) {
                $q->inDateRange($startDate, $endDate, $dateMode);
            }])
            ->withSum(['bookings' => function ($q) use ($startDate, $endDate, $dateMode) {
                $q->inDateRange($startDate, $endDate, $dateMode)->revenueEligible();
            }], 'total_amount')
            ->orderByDesc('bookings_sum_total_amount')
            ->take(10)
            ->get();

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
            ->orderByDesc($dateColumn)
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        return view('admin.reports.index', compact(
            'dateMode',
            'startDate',
            'endDate',
            'totalBookings',
            'totalRevenue',
            'totalDiscounts',
            'paymentDateRevenue',
            'paymentDateBookingsCount',
            'usageDateRevenue',
            'usageDateBookingsCount',
            'trendDates',
            'trendRevenues',
            'trendUsageRevenues',
            'trendPaymentRevenues',
            'topCustomers',
            'chairUtilization',
            'statusDistribution',
            'peakHours',
            'commonDurations',
            'bookings'
        ));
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
