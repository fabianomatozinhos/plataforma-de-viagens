<?php

namespace App\Models;

use App\Domain\TravelOrders\Enums\TravelOrderStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TravelOrder extends Model
{
    use HasFactory, HasUuids;

    public const STATUS_REQUESTED = TravelOrderStatus::REQUESTED->value;
    public const STATUS_APPROVED = TravelOrderStatus::APPROVED->value;
    public const STATUS_CANCELED = TravelOrderStatus::CANCELED->value;

    protected $fillable = [
        'reference_code',
        'requester_name',
        'destination',
        'departure_date',
        'return_date',
        'status',
        'user_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $travelOrder): void {
            if (! $travelOrder->reference_code) {
                $travelOrder->reference_code = self::generateReferenceCode();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'departure_date' => 'date',
            'return_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    private static function generateReferenceCode(): string
    {
        do {
            $referenceCode = 'PV-'.Str::upper(Str::random(8));
        } while (self::query()->where('reference_code', $referenceCode)->exists());

        return $referenceCode;
    }
}
