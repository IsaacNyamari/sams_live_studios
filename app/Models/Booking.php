<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A studio session booked by a customer or by the studio.
 *
 * Times are stored in UTC; use local() to show them in the studio timezone.
 *
 * @property int $id
 * @property string $reference
 * @property int|null $user_id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string $service
 * @property string|null $venue
 * @property string|null $notes
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property BookingStatus $status
 * @property string $source
 * @property string|null $admin_notes
 * @property string|null $cancellation_reason
 * @property CarbonImmutable|null $confirmed_at
 * @property CarbonImmutable|null $cancelled_at
 * @property string|null $google_event_id
 * @property string|null $google_event_link
 * @property CarbonImmutable|null $google_synced_at
 * @property string|null $google_sync_error
 * @property string|null $ip_address
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $user
 */
#[Fillable([
    'user_id', 'name', 'email', 'phone', 'service', 'venue', 'notes', 'starts_at', 'ends_at',
    'status', 'source', 'admin_notes', 'ip_address',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'pending',
        'source' => 'website',
    ];

    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            if (blank($booking->reference)) {
                $booking->reference = self::newReference();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => BookingStatus::class,
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'google_synced_at' => 'datetime',
        ];
    }

    /** A short, unambiguous code customers can quote, e.g. SLS-7KQ4MX. */
    public static function newReference(): string
    {
        do {
            $code = 'SLS-'.collect(range(1, 6))
                ->map(fn () => Str::of('ABCDEFGHJKLMNPQRSTUVWXYZ23456789')->charAt(random_int(0, 31)))
                ->implode('');
        } while (self::query()->where('reference', $code)->exists());

        return $code;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Bookings that still hold their slot (pending or confirmed).
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', [BookingStatus::Pending, BookingStatus::Confirmed]);
    }

    /**
     * Bookings whose time overlaps [start, end).
     *
     * @param  Builder<self>  $query
     */
    public function scopeOverlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): void
    {
        $query->where('starts_at', '<', $end->utc())->where('ends_at', '>', $start->utc());
    }

    /** A time in the studio timezone. */
    public static function local(CarbonInterface $time): CarbonImmutable
    {
        return CarbonImmutable::instance($time)->setTimezone(self::timezone());
    }

    public static function timezone(): string
    {
        return (string) config('bookings.timezone');
    }

    public function localStart(): CarbonImmutable
    {
        return self::local($this->starts_at);
    }

    public function localEnd(): CarbonImmutable
    {
        return self::local($this->ends_at);
    }

    public function durationHours(): float
    {
        return round($this->starts_at->diffInMinutes($this->ends_at) / 60, 2);
    }

    public function serviceLabel(): string
    {
        return (string) config("site.enquiry_types.{$this->service}", Str::headline($this->service));
    }

    /** "Sat 20 Dec 2026, 10:00 – 14:00" in the studio timezone. */
    public function whenLabel(): string
    {
        $start = $this->localStart();
        $end = $this->localEnd();

        return $start->format('D j M Y, H:i').' – '.($start->isSameDay($end) ? $end->format('H:i') : $end->format('D j M, H:i'));
    }

    public function isUpcoming(): bool
    {
        return $this->ends_at->isFuture();
    }

    /** Customers may withdraw a request the studio has not confirmed yet. */
    public function cancellableByCustomer(): bool
    {
        return $this->status === BookingStatus::Pending && $this->isUpcoming();
    }

    /** The Google event should exist only for a confirmed booking. */
    public function belongsOnCalendar(): bool
    {
        return $this->status === BookingStatus::Confirmed;
    }
}
