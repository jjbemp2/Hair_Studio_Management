<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    public const DATE_MODE_USAGE = 'usage';
    public const DATE_MODE_PAYMENT = 'payment';

    public const BOOKING_TYPE_CHAIR = 'chair';
    public const BOOKING_TYPE_STUDIO = 'studio_hire';

    protected $fillable = [
        'user_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'start_datetime',
        'end_datetime',
        'duration_hours',
        'package_hours_used',
        'total_amount',
        'stripe_payment_intent',
        'paid_at',
        'refund_status',
        'refunded_amount',
        'refunded_at',
        'status',
        'booking_type',
        'is_amendment',
        'setup_type',
        'consent_photography',
        'agreement_signature',
        'coupon_code',
        'discount_amount',
        'expires_at',
    ];

    protected $casts = [
        'start_datetime' => 'datetime',
        'end_datetime' => 'datetime',
        'paid_at' => 'datetime',
        'expires_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    public static function resolveDateMode(?string $mode): string
    {
        return $mode === self::DATE_MODE_PAYMENT
            ? self::DATE_MODE_PAYMENT
            : self::DATE_MODE_USAGE;
    }

    public static function dateColumnForMode(string $mode): string
    {
        return self::resolveDateMode($mode) === self::DATE_MODE_PAYMENT
            ? 'paid_at'
            : 'start_datetime';
    }

    /**
     * Filter bookings by either actual usage date (start_datetime) or payment date (paid_at).
     */
    public function scopeInDateRange(
        Builder $query,
        Carbon $start,
        Carbon $end,
        string $mode = self::DATE_MODE_USAGE
    ): Builder {
        $resolvedMode = self::resolveDateMode($mode);
        $column = self::dateColumnForMode($resolvedMode);

        if ($resolvedMode === self::DATE_MODE_PAYMENT) {
            $query->whereNotNull('paid_at');
        }

        return $query->whereBetween($column, [$start, $end]);
    }

    /**
     * Bookings whose revenue counts toward studio earnings.
     */
    public function scopeRevenueEligible(Builder $query): Builder
    {
        return $query->whereIn('status', ['confirmed', 'completed']);
    }

    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        if (in_array($type, [self::BOOKING_TYPE_CHAIR, self::BOOKING_TYPE_STUDIO], true)) {
            return $query->where('booking_type', $type);
        }

        return $query;
    }

    public function isStudioHire(): bool
    {
        return $this->booking_type === self::BOOKING_TYPE_STUDIO;
    }

    /**
     * Active bookings that block capacity (confirmed, pending_approval, or unexpired pending_payment).
     */
    public function scopeActiveBlocking(Builder $query): Builder
    {
        $now = now();

        return $query->where(function (Builder $q) use ($now) {
            $q->whereIn('status', ['confirmed', 'pending_approval'])
              ->orWhere(function (Builder $sub) use ($now) {
                  $sub->where('status', 'pending_payment')
                      ->where('expires_at', '>', $now);
              });
        });
    }

    /**
     * Check if an exclusive Full Studio Hire overlaps the given window.
     */
    public static function hasStudioHireConflict(Carbon $start, Carbon $end, ?int $ignoreBookingId = null): bool
    {
        return self::query()
            ->where('booking_type', self::BOOKING_TYPE_STUDIO)
            ->activeBlocking()
            ->when($ignoreBookingId, fn (Builder $q) => $q->where('id', '!=', $ignoreBookingId))
            ->where('start_datetime', '<', $end)
            ->where('end_datetime', '>', $start)
            ->exists();
    }

    /**
     * Check if ANY chair booking or studio hire overlaps the given window.
     */
    public static function hasAnyChairOrStudioConflict(Carbon $start, Carbon $end, ?int $ignoreBookingId = null): bool
    {
        return self::query()
            ->activeBlocking()
            ->when($ignoreBookingId, fn (Builder $q) => $q->where('id', '!=', $ignoreBookingId))
            ->where('start_datetime', '<', $end)
            ->where('end_datetime', '>', $start)
            ->exists();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function chairs()
    {
        return $this->belongsToMany(Chair::class, 'booking_chairs')
            ->withPivot('start_time', 'end_time')
            ->withTimestamps();
    }
}
