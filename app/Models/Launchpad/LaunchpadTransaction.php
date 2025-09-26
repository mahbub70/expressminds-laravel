<?php

namespace App\Models\Launchpad;

use App\Casts\CryptoCurrencyDecimalCast;
use App\Models\Launchpad\Traits\Relations\LaunchpadTransactionRelation;
use App\Models\Launchpad\Traits\Scopes\LaunchpadTransactionScope;
use Illuminate\Database\Eloquent\Model;

class LaunchpadTransaction extends Model
{
    use LaunchpadTransactionRelation, LaunchpadTransactionScope;

    public $fillable = [
        'id',
        'launchpad_id',
        'user_id',
        'amount',
        'is_credited',
    ];

    protected $casts = [
        'is_credited' => 'boolean',
        'amount' => CryptoCurrencyDecimalCast::class,
        'created_at' => 'datetime:Y-m-d H:i:s',
    ];
}
