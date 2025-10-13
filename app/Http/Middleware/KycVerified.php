<?php

namespace App\Http\Middleware;

use Closure;
use Setting;
use Illuminate\Http\Request;
use App\Services\Wallet\WalletService;
use Illuminate\Support\Facades\Redirect;

class KycVerified
{
    /**
     * @var walletService
     */
    protected $walletService;

    /**
     * @param WalletService $walletService
     *
     */
    public function __construct(WalletService $walletService)
    {
        $this->walletService = $walletService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  ...$guards
     * @return mixed
     */
    public function handle(Request $request, Closure $next, ...$guards)
    {  
        $manual_status      = Setting::get('general.kyc_status');
        $automatic_status   = (bool) Setting::get('kyc.status');

        $bwp_wallet       = $this->walletService->getWallets()->map(function($item) {
            if($item->currency->symbol == "BWP") return $item;
        })->filter()->first();

        $auth_user = auth()->user();
        
        // check automatic KYC
        if($auth_user && !$auth_user->hasRole("admin") && !$auth_user->hasRole("superadmin") && $bwp_wallet && $automatic_status && (!$auth_user->kyc_starter_verified_at || !$auth_user->kyc_intermediate_verified_at || !$auth_user->kyc_pro_verified_at)){
            $bwp_wallet_balance = $bwp_wallet->balance_in_wallet;

            if((float) $bwp_wallet_balance >= 0 && (float) $bwp_wallet_balance <= 100000 && !$auth_user->kyc_starter_verified_at) { // starter plan verification need
                return Redirect::route('automatic.user.kyc', 'starter');
            }else if((float) $bwp_wallet_balance > 100000 && (float) $bwp_wallet_balance <= 1000000 && !$auth_user->kyc_intermediate_verified_at) { // intermediate plan verification need
                return Redirect::route('automatic.user.kyc', 'intermediate');
            }else if((float) $bwp_wallet_balance > 1000000 && !$auth_user->kyc_pro_verified_at) {
                return Redirect::route('automatic.user.kyc', 'pro');
            }

        }

        // check manual KYC
        if($auth_user && !$auth_user->hasRole("admin") && !$auth_user->hasRole("superadmin") && $manual_status && !auth()->user()->kyc_verified_at) {
            return Redirect::route('user.kyc');
        }

        return $next($request);
    }
}
