<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Booking;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        
        // Premium Hair Studio Dashboard Stats
        $today_appointments = Booking::whereDate('start_datetime', $today)->count();
        $today_usage_revenue = (float) Booking::whereDate('start_datetime', $today)
            ->revenueEligible()
            ->sum('total_amount');

        $today_payment_chair_revenue = (float) Booking::whereDate('paid_at', $today)
            ->revenueEligible()
            ->sum('total_amount');

        $today_paid_bookings = Booking::whereDate('paid_at', $today)->count();

        $today_package_revenue = (float) \App\Models\UserPackage::whereDate('created_at', $today)->sum('price_paid');
        $today_revenue = $today_usage_revenue + $today_package_revenue;
        $today_payment_revenue = $today_payment_chair_revenue + $today_package_revenue;

        // Monthly KPIs so dashboard always shows rich business context
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();
        $month_revenue = (float) Booking::whereBetween('start_datetime', [$monthStart, $monthEnd])
            ->revenueEligible()
            ->sum('total_amount')
            + (float) \App\Models\UserPackage::whereBetween('created_at', [$monthStart, $monthEnd])->sum('price_paid');
        $month_bookings = Booking::whereBetween('start_datetime', [$monthStart, $monthEnd])->count();

        $activeChairs = max(1, \App\Models\Chair::where('status', '!=', 'maintenance')->count());
        $monthChairHours = (float) Booking::whereBetween('start_datetime', [$monthStart, $monthEnd])
            ->ofType(Booking::BOOKING_TYPE_CHAIR)
            ->revenueEligible()
            ->sum('duration_hours');
        $daysInMonth = max(1, (int) Carbon::now()->daysInMonth);
        $month_utilisation = round(($monthChairHours / ($activeChairs * 12 * $daysInMonth)) * 100, 1);
            
        $active_stylists = User::where(function($q) {
            $q->where('role', 'hairstylist')
              ->orWhereHas('roleRelation', function($query) {
                  $query->where('slug', 'hairstylist');
              });
        })->count();
        
        $total_customers = User::where(function($q) {
            $q->whereNotIn('role', ['admin', 'hairstylist'])
              ->whereDoesntHave('roleRelation', function($query) {
                  $query->whereIn('slug', ['admin', 'hairstylist']);
              });
        })->count();

        $stats = [
            'today_appointments' => $today_appointments,
            'today_paid_bookings' => $today_paid_bookings,
            'active_stylists' => $active_stylists,
            'today_revenue' => $today_revenue,
            'today_usage_revenue' => $today_usage_revenue,
            'today_payment_revenue' => $today_payment_revenue,
            'today_payment_chair_revenue' => $today_payment_chair_revenue,
            'today_package_revenue' => $today_package_revenue,
            'month_revenue' => $month_revenue,
            'month_bookings' => $month_bookings,
            'month_chair_hours' => $monthChairHours,
            'month_utilisation' => $month_utilisation,
            'total_customers' => $total_customers,
            'total_users' => User::count(),
            'missed_bookings_month' => \App\Models\MissedBooking::whereMonth('requested_date', now()->month)
                                        ->whereYear('requested_date', now()->year)->count(),
            
            // Stylists info (Dynamic status based on active confirmed bookings today)
            'stylists' => User::where(function($q) {
                $q->where('role', 'hairstylist')
                  ->orWhereHas('roleRelation', function($query) {
                      $query->where('slug', 'hairstylist');
                  });
            })->with(['bookings' => function($q) use ($today) {
                $q->whereDate('start_datetime', $today)->where('status', 'confirmed');
            }])->get()->map(function($user) {
                $now = now();
                $isActive = $user->bookings->contains(function($booking) use ($now) {
                    return $now->between(Carbon::parse($booking->start_datetime), Carbon::parse($booking->end_datetime));
                });

                return [
                    'name' => $user->name,
                    'role' => 'Stylist',
                    'status' => $isActive ? 'Active' : 'On Break',
                    'avatar' => 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&background=c6a34d&color=fff'
                ];
            })->sortByDesc(function($stylist) {
                return $stylist['status'] === 'Active' ? 1 : 0;
            })->take(4)->values()->toArray(),

            // Upcoming appointments (next 7 days, fallback from today)
            'appointments' => Booking::with(['user', 'chairs'])
                ->where('start_datetime', '>=', $today)
                ->where('start_datetime', '<=', Carbon::today()->addDays(7)->endOfDay())
                ->whereNotIn('status', ['cancelled', 'cancelled_late_response'])
                ->orderBy('start_datetime')
                ->take(8)->get()->map(function($b) {
                    return [
                        'id' => $b->id,
                        'date' => Carbon::parse($b->start_datetime)->format('d M'),
                        'time' => Carbon::parse($b->start_datetime)->format('h:i A'),
                        'customer' => $b->user ? $b->user->name : ($b->guest_name ?? 'Guest'),
                        'service' => $b->isStudioHire() ? 'Full Studio Hire' : ($b->chairs->pluck('name')->implode(', ') ?: 'Chair'),
                        'is_studio' => $b->isStudioHire(),
                        'price' => $b->total_amount,
                        'status' => ucfirst(str_replace('_', ' ', $b->status))
                    ];
                })->toArray(),

            // Services distribution (for chart) - static for now or can be derived from chairs booked
            'services_chart' => [
                'labels' => ['Haircut & Beard', 'Hair Coloring', 'Treatments', 'Hair Styling', 'Spa & Massage'],
                'data' => [45, 25, 15, 10, 5],
            ],

            // Revenue chart (weekly) - Calculate last 7 days revenue
            'revenue_chart' => $this->getWeeklyRevenue(),
        ];

        return view('index', compact('stats'));
    }
    
    private function getWeeklyRevenue()
    {
        $categories = [];
        $data = [];
        $usageData = [];
        $paymentData = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $categories[] = $date->format('D');

            $usageBookingRevenue = (float) Booking::whereDate('start_datetime', $date)
                ->revenueEligible()
                ->sum('total_amount');

            $paymentBookingRevenue = (float) Booking::whereDate('paid_at', $date)
                ->revenueEligible()
                ->sum('total_amount');

            $packageRevenue = (float) \App\Models\UserPackage::whereDate('created_at', $date)
                ->sum('price_paid');

            $usageData[] = $usageBookingRevenue;
            $paymentData[] = $paymentBookingRevenue;
            $data[] = $usageBookingRevenue + $packageRevenue;
        }

        return [
            'categories' => $categories,
            'data' => $data,
            'usage_data' => $usageData,
            'payment_data' => $paymentData,
        ];
    }
}
