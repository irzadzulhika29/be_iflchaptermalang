<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class ReferralCodeUsage extends Model
{
    use HasFactory, HasUuids;

    const STATUS_VALIDATED = 'validated';
    const STATUS_USED = 'used';
    const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id',
        'event_id',
        'referral_code_id',
        'referral_code',
        'discount_amount',
        'status',
        'validated_at',
        'used_at',
    ];

    protected $casts = [
        'discount_amount' => 'decimal:2',
        'validated_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function referralCode()
    {
        return $this->belongsTo(ReferralCode::class);
    }

    // Helper methods
    public function markAsUsed()
    {
        $this->update([
            'status' => self::STATUS_USED,
            'used_at' => now(),
        ]);
    }

    public function markAsCancelled()
    {
        $this->update([
            'status' => self::STATUS_CANCELLED,
        ]);
    }

    public function isValidated()
    {
        return $this->status === self::STATUS_VALIDATED;
    }

    public function isUsed()
    {
        return $this->status === self::STATUS_USED;
    }
}
