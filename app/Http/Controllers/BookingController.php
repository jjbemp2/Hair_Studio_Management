<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Chair;
use App\Models\User;
use App\Services\BookingCancellationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\BookingApprovedPaymentRequired;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        // Auto-cancel past bookings that were left in pending_approval
        Booking::where('status', 'pending_approval')
            ->whereDate('start_datetime', '<', today())
            ->update(['status' => 'cancelled_late_response']);

        $dateMode = Booking::resolveDateMode($request->input('date_mode'));
        $dateColumn = Booking::dateColumnForMode($dateMode);
        $bookingType = $request->input('booking_type', 'all');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = Booking::query()
            ->with([
                'user:id,name,email',
                'chairs:id,name',
            ])
            ->ofType($bookingType);

        if ($startDate || $endDate) {
            if ($dateMode === Booking::DATE_MODE_PAYMENT) {
                $query->whereNotNull('paid_at');
            }
            if ($startDate) {
                $query->where($dateColumn, '>=', Carbon::parse($startDate)->startOfDay());
            }
            if ($endDate) {
                $query->where($dateColumn, '<=', Carbon::parse($endDate)->endOfDay());
            }
        }

        // Eager-load relations; limit payload for admin table performance
        $bookings = $query
            ->orderByDesc($startDate || $endDate ? $dateColumn : 'id')
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        return view('admin.bookings.index', compact('bookings', 'dateMode', 'bookingType', 'startDate', 'endDate'));
    }

    /**
     * Visual Calendar View for Chair Bookings & Full Studio Hire.
     */
    public function calendar()
    {
        $chairs = Chair::orderBy('name')->get(['id', 'name']);
        $feedUrl = route('bookings.calendar.ics', ['token' => self::calendarFeedToken()]);

        return view('admin.bookings.calendar', compact('chairs', 'feedUrl'));
    }

    public static function calendarFeedToken(): string
    {
        return substr(hash_hmac('sha256', 'elade-studio-calendar-feed', (string) config('app.key')), 0, 32);
    }

    /**
     * Public tokenized iCalendar (.ics) feed for Google Calendar & Outlook.
     */
    public function calendarIcsFeed(string $token)
    {
        if (!hash_equals(self::calendarFeedToken(), $token)) {
            abort(403, 'Invalid calendar feed token.');
        }

        $bookings = Booking::with(['user:id,name,email,mobile', 'chairs:id,name'])
            ->whereNotIn('status', ['cancelled', 'cancelled_late_response'])
            ->where('end_datetime', '>=', now()->subDays(30))
            ->orderBy('start_datetime')
            ->get();

        $tz = config('app.timezone');
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Elade Studio//Booking Calendar//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:Elade Studio Bookings',
            'X-WR-TIMEZONE:' . $tz,
        ];

        $escape = static fn (string $v): string => str_replace(
            ["\\", ";", ",", "\r\n", "\n", "\r"],
            ["\\\\", "\\;", "\\,", "\\n", "\\n", "\\n"],
            $v
        );

        foreach ($bookings as $b) {
            if (!$b->start_datetime || !$b->end_datetime) {
                continue;
            }
            $customer = $b->user->name ?? ($b->guest_name ?? 'Guest');
            $email = $b->user->email ?? ($b->guest_email ?? '—');
            $phone = $b->user->mobile ?? ($b->guest_phone ?? '—');
            $space = $b->isStudioHire()
                ? 'Full Studio Hire'
                : ($b->chairs->pluck('name')->implode(', ') ?: 'Chair');
            $status = ucwords(str_replace('_', ' ', $b->status));
            $amount = '£' . number_format((float) $b->total_amount, 2);

            $summary = $escape("{$space} — {$customer} ({$status})");
            $description = $escape(
                "Booking #{$b->id}\n"
                . "Customer: {$customer}\n"
                . "Email: {$email}\n"
                . "Phone: {$phone}\n"
                . "Space: {$space}\n"
                . "Status: {$status}\n"
                . "Amount: {$amount}"
            );

            $dtStart = $b->start_datetime->copy()->utc()->format('Ymd\THis\Z');
            $dtEnd = $b->end_datetime->copy()->utc()->format('Ymd\THis\Z');
            $dtStamp = ($b->updated_at ?? $b->created_at ?? now())->copy()->utc()->format('Ymd\THis\Z');

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = "UID:booking-{$b->id}@eladestudio.com";
            $lines[] = "DTSTAMP:{$dtStamp}";
            $lines[] = "DTSTART:{$dtStart}";
            $lines[] = "DTEND:{$dtEnd}";
            $lines[] = "SUMMARY:{$summary}";
            $lines[] = "DESCRIPTION:{$description}";
            $lines[] = 'LOCATION:Elade Studio\, 4-10 North Road\, London N7 9EY';
            $lines[] = 'STATUS:' . (in_array($b->status, ['confirmed', 'completed'], true) ? 'CONFIRMED' : 'TENTATIVE');
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';
        $ics = implode("\r\n", $lines) . "\r\n";

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="elade-bookings.ics"',
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }

    /**
     * JSON feed for FullCalendar.
     */
    public function calendarEvents(Request $request)
    {
        $start = $request->input('start') ? Carbon::parse($request->input('start')) : now()->startOfMonth();
        $end = $request->input('end') ? Carbon::parse($request->input('end')) : now()->endOfMonth();
        $bookingType = $request->input('booking_type', 'all');
        $chairId = $request->input('chair_id');
        $status = $request->input('status', 'active');

        $query = Booking::with(['user:id,name,email,mobile', 'chairs:id,name'])
            ->ofType($bookingType)
            ->where('start_datetime', '<', $end)
            ->where('end_datetime', '>', $start);

        if ($status === 'active') {
            $query->whereNotIn('status', ['cancelled', 'cancelled_late_response']);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($chairId) {
            $query->whereHas('chairs', fn ($q) => $q->where('chairs.id', $chairId));
        }

        $tz = config('app.timezone');
        $events = $query->get()->map(function (Booking $b) use ($tz) {
            $customer = $b->user->name ?? ($b->guest_name ?? 'Guest');
            $chairsLabel = $b->isStudioHire()
                ? 'Full Studio Hire'
                : ($b->chairs->pluck('name')->implode(', ') ?: 'Chair');

            [$bg, $border, $text] = match (true) {
                $b->isStudioHire() => ['#fdf2f2', '#461111', '#461111'],
                $b->status === 'confirmed' || $b->status === 'completed' => ['#eaf7ef', '#2e7d32', '#1b5e20'],
                $b->status === 'pending_approval' => ['#fff4e5', '#e67e22', '#b95000'],
                $b->status === 'pending_payment' => ['#eaf4fc', '#3498db', '#1565c0'],
                default => ['#f4f4f5', '#7f8c8d', '#3f3f46'],
            };

            return [
                'id' => $b->id,
                'title' => "{$chairsLabel} — {$customer}",
                'start' => optional($b->start_datetime)->copy()->timezone($tz)->toIso8601String(),
                'end' => optional($b->end_datetime)->copy()->timezone($tz)->toIso8601String(),
                'backgroundColor' => $bg,
                'borderColor' => $border,
                'textColor' => $text,
                'extendedProps' => [
                    'booking_id' => $b->id,
                    'customer' => $customer,
                    'email' => $b->user->email ?? ($b->guest_email ?? '—'),
                    'phone' => $b->user->mobile ?? ($b->guest_phone ?? '—'),
                    'space' => $chairsLabel,
                    'is_studio_hire' => $b->isStudioHire(),
                    'status' => ucwords(str_replace('_', ' ', $b->status)),
                    'amount' => '£' . number_format((float) $b->total_amount, 2),
                    'duration' => $b->duration_hours . ' hrs',
                    'usage_time' => optional($b->start_datetime)->copy()->timezone($tz)->format('D, d M Y · h:i A')
                        . ' – ' . optional($b->end_datetime)->copy()->timezone($tz)->format('h:i A'),
                    'paid_at' => $b->paid_at
                        ? $b->paid_at->copy()->timezone($tz)->format('d M Y, h:i A')
                        : 'Unpaid',
                    'show_url' => route('bookings.show', $b->id),
                ],
            ];
        });

        return response()->json($events);
    }

    /**
     * Create an exclusive Full Studio Hire booking from Admin Panel.
     */
    public function storeStudioHire(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->canManageChairBookings()) {
            abort(403, 'You do not have permission to create studio hire bookings.');
        }

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'nullable|string|max:30',
            'start_date' => 'required|date',
            'start_time' => 'required',
            'end_date' => 'required|date|after_or_equal:start_date',
            'end_time' => 'required',
            'total_amount' => 'required|numeric|min:0',
            'payment_status' => 'required|in:confirmed,pending_payment',
        ]);

        $tz = config('app.timezone');
        $start = Carbon::parse($validated['start_date'] . ' ' . $validated['start_time'], $tz);
        $end = Carbon::parse($validated['end_date'] . ' ' . $validated['end_time'], $tz);

        if ($end->lte($start)) {
            return back()->withInput()->with('error', 'End date/time must be after start date/time.');
        }

        if (Booking::hasAnyChairOrStudioConflict($start, $end)) {
            return back()->withInput()->with(
                'error',
                'Cannot create Full Studio Hire: one or more chairs (or another studio hire) are already booked during this time slot.'
            );
        }

        $durationHours = max(1, (int) ceil($start->diffInMinutes($end) / 60));
        $linkedUser = User::whereRaw('LOWER(email) = ?', [strtolower(trim($validated['customer_email']))])->first();
        $isPaid = $validated['payment_status'] === 'confirmed';

        $booking = Booking::create([
            'user_id' => $linkedUser?->id,
            'guest_name' => $linkedUser ? null : $validated['customer_name'],
            'guest_email' => $linkedUser ? null : $validated['customer_email'],
            'guest_phone' => $linkedUser ? null : ($validated['customer_phone'] ?? null),
            'start_datetime' => $start,
            'end_datetime' => $end,
            'duration_hours' => $durationHours,
            'total_amount' => (float) $validated['total_amount'],
            'status' => $validated['payment_status'],
            'booking_type' => Booking::BOOKING_TYPE_STUDIO,
            'paid_at' => $isPaid ? now() : null,
            'expires_at' => $isPaid ? null : now()->addHours(24),
        ]);

        return redirect()
            ->route('bookings.show', $booking->id)
            ->with('success', 'Exclusive Full Studio Hire #' . $booking->id . ' created successfully.');
    }

    /**
     * Full booking + payment/card details for admin refund.
     */
    public function show($id, BookingCancellationService $cancellation)
    {
        $user = request()->user();
        if (!$user || !$user->canManageChairBookings()) {
            abort(403, 'You do not have permission to view booking refunds.');
        }

        $booking = Booking::with(['user', 'chairs'])->findOrFail($id);
        $payment = $cancellation->paymentDetails($booking);

        $canRefund = (float) $booking->total_amount > 0
            && !empty($booking->stripe_payment_intent)
            && !($booking->refunded_at || $booking->refund_status === 'succeeded')
            && in_array($booking->status, ['confirmed', 'cancelled', 'pending_payment'], true);

        return view('admin.bookings.show', compact('booking', 'payment', 'canRefund'));
    }

    /**
     * Refund the charged amount back to the customer's original card, then cancel if still active.
     */
    public function adminRefund(Request $request, $id, BookingCancellationService $cancellation)
    {
        $user = $request->user();
        if (!$user || !$user->canManageChairBookings()) {
            abort(403, 'You do not have permission to refund bookings.');
        }

        $booking = Booking::with(['user', 'chairs'])->findOrFail($id);

        if ($booking->refunded_at || $booking->refund_status === 'succeeded') {
            return redirect()
                ->route('bookings.show', $booking->id)
                ->with('error', 'This booking has already been refunded.');
        }

        if ((float) $booking->total_amount <= 0 || empty($booking->stripe_payment_intent)) {
            return redirect()
                ->route('bookings.show', $booking->id)
                ->with('error', 'No paid Stripe charge found to refund for this booking.');
        }

        $refund = $cancellation->refundPayment($booking);

        if (!($refund['refunded'] ?? false)) {
            return redirect()
                ->route('bookings.show', $booking->id)
                ->with('error', 'Refund failed. ' . ($refund['message'] ?? 'Please try again or check Stripe.'));
        }

        // Free the chair if booking is still active
        if (!in_array($booking->status, ['cancelled', 'cancelled_late_response'], true)) {
            $cancellation->cancel($booking->fresh(), false);
        }

        return redirect()
            ->route('bookings.show', $booking->id)
            ->with(
                'success',
                'Refund of £' . number_format((float) $refund['amount'], 2)
                . ' sent back to the customer’s original card. Booking #' . $booking->id . ' is cancelled.'
            );
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending_payment,confirmed,cancelled',
        ]);

        $booking = Booking::with(['user', 'chairs'])->findOrFail($id);
        
        $status = $request->status;
        // If admin approves but no payment is needed (fully paid via package)
        if ($status === 'pending_payment' && $booking->total_amount <= 0) {
            $status = 'confirmed';
        }

        $booking->status = $status;

        if ($status === 'pending_payment') {
            $booking->expires_at = now()->addMinutes(30);
        } elseif ($status === 'cancelled' || $status === 'confirmed') {
            $booking->expires_at = null;
        }

        if ($status === 'confirmed' && !$booking->paid_at) {
            $booking->paid_at = now();
        }

        $booking->save();

        $message = 'Booking status updated successfully.';
        $flashType = 'success';

        if ($status === 'pending_payment') {
            $message = 'Booking approved. Stylist can now pay.';
            $emailResult = $this->sendApprovalEmail($booking);

            if (!$emailResult['sent']) {
                $flashType = 'error';
                $message = 'Booking approved, but the approval email could not be sent to the customer. '
                    . ($emailResult['error'] ?: 'Please check mail settings (MAIL_USERNAME / MAIL_PASSWORD) and resend.');
            } else {
                $message = 'Booking approved. Approval email sent to ' . $emailResult['email'] . '.';
            }
        } elseif ($status === 'confirmed' && $request->status === 'pending_payment') {
            $message = 'Booking approved and auto-confirmed (fully covered by package).';
            try {
                $emailToSend = $booking->guest_email ?: $booking->user?->email;
                if ($emailToSend) {
                    \Illuminate\Support\Facades\Mail::to($emailToSend)
                        ->bcc('eladeukstudio@gmail.com')
                        ->send(new \App\Mail\BookingConfirmed($booking));
                }
            } catch (\Throwable $e) {}
        } elseif ($request->status === 'cancelled') {
            app(BookingCancellationService::class)->cancel($booking, false);
            $message = 'Booking rejected and cancelled.';
            try {
                $emailToSend = $booking->guest_email ?: $booking->user?->email;
                if ($emailToSend) {
                    \Illuminate\Support\Facades\Mail::to($emailToSend)
                        ->bcc('eladeukstudio@gmail.com')
                        ->send(new \App\Mail\BookingRejected($booking));
                    $message .= ' Rejection email sent.';
                }
            } catch (\Throwable $e) {}
        }

        return redirect()->route('bookings.index')->with($flashType, $message);
    }

    /**
     * Notify customer that overnight booking was approved and payment is required.
     *
     * @return array{sent: bool, email: ?string, error: ?string}
     */
    private function sendApprovalEmail(Booking $booking): array
    {
        $booking->loadMissing(['user', 'chairs']);

        $emailToSend = strtolower(trim((string) (
            $booking->user?->email
            ?: $booking->guest_email
        )));

        if ($emailToSend === '') {
            \Illuminate\Support\Facades\Log::warning('Booking approval email skipped: no recipient', [
                'booking_id' => $booking->id,
            ]);

            return ['sent' => false, 'email' => null, 'error' => 'No customer email on this booking.'];
        }

        try {
            Mail::to($emailToSend)->send(new BookingApprovedPaymentRequired($booking));

            return ['sent' => true, 'email' => $emailToSend, 'error' => null];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Failed to send booking approval email: ' . $e->getMessage(), [
                'booking_id' => $booking->id,
                'email' => $emailToSend,
            ]);

            $hint = str_contains($e->getMessage(), '534') || str_contains($e->getMessage(), '535')
                ? 'Gmail rejected the SMTP login — create a new App Password for eladebookings@gmail.com and update MAIL_PASSWORD in .env.'
                : $e->getMessage();

            return ['sent' => false, 'email' => $emailToSend, 'error' => $hint];
        }
    }

    /**
     * Admin / receptionist cancel (manage-chairs or manage-bookings).
     * Always allowed for active bookings; refund when paid + 24h+ before start.
     */
    public function adminCancel(Request $request, $id, BookingCancellationService $cancellation)
    {
        $user = $request->user();
        if (!$user || !$user->canManageChairBookings()) {
            abort(403, 'You do not have permission to cancel bookings.');
        }

        $booking = Booking::findOrFail($id);

        if (in_array($booking->status, ['cancelled', 'cancelled_late_response'], true)) {
            return back()->with('error', 'Booking #' . $booking->id . ' is already cancelled.');
        }

        $wasConfirmed = $booking->status === 'confirmed';
        $paidAmount = (float) $booking->total_amount;
        $eligibleForRefund = $wasConfirmed
            && $paidAmount > 0
            && Carbon::parse($booking->start_datetime)->gt(now()->addHours(24));

        $refund = $cancellation->cancel($booking, $eligibleForRefund);

        if ($eligibleForRefund && ($refund['refunded'] ?? false)) {
            return back()->with(
                'success',
                'Booking #' . $booking->id . ' cancelled. Refund of £' . number_format((float) $refund['amount'], 2) . ' started.'
            );
        }

        if ($eligibleForRefund && !($refund['refunded'] ?? false)) {
            return back()->with(
                'error',
                'Booking #' . $booking->id . ' cancelled, but refund failed. ' . ($refund['message'] ?? '')
            );
        }

        $note = $wasConfirmed && $paidAmount > 0
            ? ' Cancelled within 24h of start — no automatic refund (policy).'
            : '';

        return back()->with('success', 'Booking #' . $booking->id . ' cancelled.' . $note);
    }

    public function payBalance($id)
    {
        $booking = Booking::with(['user', 'chairs'])->findOrFail($id);

        if ($booking->status !== 'pending_payment') {
            return redirect()->route('stylist.book')->with('booking_error', 'This booking cannot be paid right now.');
        }

        $pricingChair = $booking->chairs->first();
        $pricingRate = null;
        $pricingRateLabel = 'hour';
        if ($pricingChair) {
            if ($booking->duration_hours >= 13 && $pricingChair->price_daily > 0) {
                $pricingRate = $pricingChair->price_daily;
                $pricingRateLabel = 'day';
            } else {
                $pricingRate = $pricingChair->price_hourly;
            }
        }
        
        $packageHoursUsed = $booking->package_hours_used ?? 0;
        $rawTotal = $booking->total_amount;
        $packageDiscount = 0;
        if ($pricingRate && $packageHoursUsed > 0) {
            // Approximating the package discount
            if ($pricingRateLabel === 'day' && $packageHoursUsed >= 13) {
                $packageDiscount = $pricingRate;
            } else {
                $packageDiscount = $pricingRate * $packageHoursUsed;
            }
            $rawTotal += $packageDiscount;
        }

        // Auto-confirm if balance is 0 or less (e.g. package covered it all)
        if ($booking->total_amount <= 0) {
            $booking->status = 'confirmed';
            $booking->expires_at = null;
            $booking->paid_at = $booking->paid_at ?? now();
            $booking->save();
            try {
                $emailToSend = $booking->guest_email ?: $booking->user?->email;
                if ($emailToSend) {
                    \Illuminate\Support\Facades\Mail::to($emailToSend)
                        ->bcc('eladeukstudio@gmail.com')
                        ->send(new \App\Mail\BookingConfirmed($booking));
                }
            } catch (\Throwable $e) {}
            return redirect()->route('stylist.my_bookings')->with('success', 'Your booking is confirmed (fully covered by package).');
        }

        if ($booking->expires_at && $booking->expires_at < now()) {
            $booking->status = 'cancelled';
            $booking->save();
            return redirect()->route('stylist.book')->with('booking_error', 'Your booking reservation has expired due to timeout. Please try booking again.');
        }

        return view('stylist.pay_balance', compact(
            'booking', 'pricingChair', 'pricingRate', 'pricingRateLabel', 'rawTotal', 'packageHoursUsed', 'packageDiscount'
        ));
    }

    public function processBalancePayment(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);

        if ($booking->status !== 'pending_payment') {
            return response()->json(['error' => 'Invalid booking status'], 400);
        }

        $finalAmount = $booking->total_amount;
        $discountAmount = 0;

        if ($request->has('coupon_code')) {
            $coupon = \App\Models\Coupon::where('code', $request->coupon_code)->first();
            if ($coupon && !$coupon->isApplicableTo($booking->type)) {
                $serviceName = $booking->type === 'hourly' ? 'hourly bookings' : 'daily bookings';
                return response()->json(['error' => "This discount code is not valid for {$serviceName}."], 400);
            }
            $email = $booking->guest_email ?: $booking->user?->email;
            if ($coupon && $coupon->isValidNow() && !$coupon->hasBeenUsedBy($booking->user, $email)) {
                $discountAmount = $coupon->calculateDiscount((float) $finalAmount);
                $finalAmount = max(0, $finalAmount - $discountAmount);
                session(['pay_balance_coupon' => $coupon->code, 'pay_balance_discount' => $discountAmount]);
            }
        } else {
            session()->forget('pay_balance_coupon');
            session()->forget('pay_balance_discount');
        }

        \Stripe\Stripe::setApiKey(config('services.stripe.secret'));

        $intent = \Stripe\PaymentIntent::create([
            'amount'   => (int) round($finalAmount * 100),
            'currency' => 'gbp',
            'metadata' => [
                'booking_id' => $booking->id,
            ],
        ]);

        $booking->stripe_payment_intent = $intent->id;
        $booking->save();

        return response()->json(['clientSecret' => $intent->client_secret]);
    }

    public function balancePaymentSuccess($id)
    {
        $booking = Booking::findOrFail($id);
        $booking->status = 'confirmed';
        $booking->expires_at = null;
        $booking->paid_at = $booking->paid_at ?? now();

        if (session()->has('pay_balance_coupon')) {
            $couponCode = session('pay_balance_coupon');
            $coupon = \App\Models\Coupon::where('code', $couponCode)->first();
            if ($coupon) {
                $booking->coupon_code = $couponCode;
                $booking->discount_amount = session('pay_balance_discount');
                $coupon->recordUsage(
                    $booking->user,
                    $booking->guest_email ?: $booking->user?->email
                );
            }
            session()->forget('pay_balance_coupon');
            session()->forget('pay_balance_discount');
        }

        $booking->save();

        app()->terminating(function () use ($booking) {
            try {
                $emailToSend = $booking->guest_email ?: $booking->user?->email;
                if ($emailToSend) {
                    \Illuminate\Support\Facades\Mail::to($emailToSend)
                        ->send(new \App\Mail\BookingConfirmed($booking->fresh(['user', 'chairs'])));
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Failed to send booking confirmation after balance payment: ' . $e->getMessage());
            }
        });

        return view('stylist.pay_balance_success', compact('booking'));
    }
}
