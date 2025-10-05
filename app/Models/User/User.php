<?php

namespace App\Models\User;

use App\Jobs\QueuedVerifyEmailJob;
use App\Models\User\Traits\Relations\UserRelation;
use App\Models\User\Traits\Scopes\UserScope;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;
    use HasRoles;
    use UserRelation;
    use UserScope;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'referral_id',
        'referral_code',
        'deactivated',
        'email_verified_at',
        'kyc_verified_at',
        'deleted',
        'google_id',
        'twitter_id',
        'is_online',
        'last_seen_at',
        'p2p_trade_ban',
        'kyc_starter_verified_at',
        'kyc_intermediate_verified_at',
        'kyc_pro_verified_at',
        'kyc_string_status',
        'kyc_reject_reason',
        'kyc_verification_id'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
        'current_team_id',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime:Y-m-d H:i:s',
        'created_at' => "datetime:Y-m-d H:i:s",
        'deactivated' => 'boolean',
        'p2p_trade_ban' => 'boolean',
        'last_seen_at' => "datetime:Y-m-d H:i:s",
        'peer_username_updated_at' => "datetime:Y-m-d H:i:s",
        'kyc_reject_reason'     => 'object'
    ];

    protected $appends = [
        'email_verified',
        'kyc_verified',
        'is_online',
        'nickname',
        'kyc_starter_verified',
        'kyc_intermediate_verified',
        'kyc_pro_verified',
    ];

    public function getEmailVerifiedAttribute() {
        return (bool)$this->email_verified_at;
    }

    public function getKycVerifiedAttribute() {
        return (bool)$this->kyc_verified_at;
    }

    public function getIsOnlineAttribute($value) {

        if(!$this->last_seen_at) return false;

        return now()->diffInMinutes(Carbon::parse($this->last_seen_at)) >= 10 ? false : true;
    }

    public function sendEmailVerificationNotification()
    {
        QueuedVerifyEmailJob::dispatch($this);
    }

    public function getNicknameAttribute() {

        $username = $this->peer_username;

        if(!$username) {
            $username = $this->email;
        }

        return $username;
    }

    public function getKycStarterVerifiedAttribute() {
        return (bool)$this->kyc_starter_verified_at;
    }

    public function getKycIntermediateVerifiedAttribute() {
        return (bool)$this->kyc_intermediate_verified_at;
    }

    public function getKycProVerifiedAttribute() {
        return (bool)$this->kyc_pro_verified_at;
    }
}

