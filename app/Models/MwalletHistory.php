<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MwalletHistory extends Model
{
    protected $guarded = [];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function soldBilling(): BelongsTo
    {
        return $this->belongsTo(SoldBilling::class);
    }

    public static function balanceFor(int $memberId): float
    {
        $credits = static::where('member_id', $memberId)->where('type', 'CR')->sum('amount');
        $debits  = static::where('member_id', $memberId)->where('type', 'DR')->sum('amount');

        return (float) ($credits - $debits);
    }
}
