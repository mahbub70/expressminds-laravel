<?php

namespace App\Models\Staking;

use App\Casts\CryptoCurrencyDecimalCast;
use App\Models\Staking\Traits\Relations\StakingRelation;
use App\Models\Staking\Traits\Scopes\StakingScope;
use Illuminate\Database\Eloquent\Model;

class Staking extends Model
{
    use StakingScope, StakingRelation;

    protected $table = 'staking';

    public $fillable = [
        'currency_id',
        'allowed_days',
        'rewards_percentage',
        'min_amount',
        'max_amount',
        'status',
    ];

    protected $casts = [
        'min_amount' => CryptoCurrencyDecimalCast::class,
        'max_amount' => CryptoCurrencyDecimalCast::class,
        'created_at' => "datetime:Y-m-d H:i:s",
    ];
}
