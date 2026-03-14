<?php

namespace App\Models;

use App\Domain\TravelOrders\Enums\TravelOrderStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class TravelOrder extends Model
{
    use HasFactory, HasUuids;

    public const STATUS_REQUESTED = TravelOrderStatus::REQUESTED->value;
    public const STATUS_APPROVED = TravelOrderStatus::APPROVED->value;
    public const STATUS_CANCELED = TravelOrderStatus::CANCELED->value;

    protected $fillable = [
        'requester_name',
        'destination',
        'departure_date',
        'return_date',
        'status',
        'user_id',
    ];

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
}
