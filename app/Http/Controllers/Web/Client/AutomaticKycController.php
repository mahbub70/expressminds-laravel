<?php

namespace App\Http\Controllers\Web\Client;

use Exception;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Services\Wallet\WalletService;
use Illuminate\Support\Facades\Redirect;
use App\Repositories\AutomaticKyc\AutomaticKycRepository;
use App\Repositories\User\UserRepository;
use Setting;

class AutomaticKycController extends Controller
{

    /**
     * @var walletService
     */
    protected $walletService;

    public function __construct(public AutomaticKycRepository $automatic_kyc_repo, WalletService $walletService, public UserRepository $user_repository)
    {
        $this->walletService = $walletService;
    }

    /**
     * show automatic KYC page
     * @param string $plan - verification plan name
     */
    public function index(Request $request, string $plan)
    {
        $is_verified            = $this->automaticKycStatus($plan);
        $auth_user              = $request->user();

        return Inertia::render('AutomaticKyc/Index', [
            'isVerified'        => $is_verified,
            'plan'              => $plan,
            'kycStringStatus'   => $auth_user->kyc_string_status,
            'rejectReason'      => $auth_user->kyc_reject_reason,
        ]);
    }

    /**
     * redirect  kyc verification page
     * @param \Illuminate\Http\Request $request
     * @param string $plan - verification plan name
     */
    public function redirectVerify(Request $request, string $plan)
    {
        $auth_user = $request->user();
        
        $auth_user->update([
            'kyc_starter_verified_at'       => now(),
        ]);

        if($this->automaticKycStatus($plan)) // if already KYC verified
            return Redirect::route('automatic.user.kyc', $plan);

        DB::beginTransaction();
        try{
            $get_redirect_link = $this->automatic_kyc_repo->provider()->redirectLink($auth_user, $plan);

            // update user kyc string status
            $request->user()->update([
                'kyc_string_status'     => null,
                'kyc_verification_id'   => $get_redirect_link['verification_id'],
            ]);

            DB::commit();
        }catch(Exception $e) {
            DB::rollBack();

            return Redirect::back();
        }

        return Inertia::location($get_redirect_link['redirect_url']);
    }

    /**
     * automatic kyc status
     * @param string $plan
     */
    public function automaticKycStatus(string $plan)
    {
        $user = auth()->user();

        if($plan == "starter" && $user->kyc_starter_verified_at) return true;  
        if($plan == "intermediate" && $user->kyc_intermediate_verified_at) return true;
        if($plan == "pro" && $user->kyc_pro_verified_at) return true;

        return false;
    }

    /**
     * automatic kyc verify success/complete response
     * @param \Illuminate\Http\Request $request
     * @param string $plan
     */
    public function verifyResponse(Request $request, string $plan)
    {
        $user = $request->user();

        if($user->kyc_string_status != "approved" && $user->kyc_string_status != "rejected") {
            $user->update([
                'kyc_string_status' => 'submitted',
            ]);
        }

        return Redirect::route('automatic.user.kyc', $plan);
    }

    /**
     * webhook response
     * @param \Illuminate\Http\Request $request
     */
    public function webhookResponse(Request $request)
    {
        $request_data = $request->all();

        // verify webhook START
        $api_key = Setting::get('kyc.api_key');
        $encode_body = base64_encode($request->getContent());
        $hmac = hash_hmac("sha512", $encode_body, $api_key);

        $request_signature = $request->header('x-data-integrity');

        if($request_signature != $hmac) return false;
        // verify webhook END

        $type = $request_data['type'];

        $external_user_id = $request_data['applicant']['external_applicant_id'] ?? null;
        $verification_id  = $request_data['verification_id'];

        if($external_user_id){
            $explode    = explode("__", $external_user_id);
            $user_id    = $explode[1] ?? null;
            $plan       = $explode[2] ?? null;

            if($user_id && $plan) {
                $user = $this->user_repository->getById($user_id, false);

                if($user->verification_id != $verification_id) return true; // this is not the actual webhook for verification

                switch ($plan) {
                    case 'starter':
                        $plan_column = "kyc_starter_verified_at";
                        break;
                    
                    case 'intermediate':
                        $plan_column = "kyc_intermediate_verified_at";
                        break;
                    
                    case 'pro':
                        $plan_column = "kyc_pro_verified_at";
                        break;
                }

                if($user && isset($plan_column)) {

                    switch ($type) {
                        case 'VERIFICATION_COMPLETED':

                            $status     = $request_data['status'];
                            $verified   = $request_data['verified'];

                            if($status == "completed" && $verified == true) {
                                $user->update([
                                    'kyc_string_status' => "approved",
                                    $plan_column        => now(),
                                ]);
                            }else if($status == "completed" && $verified == false) {

                                $reject_reason = $request_data['verifications'] ?? [];

                                $user->update([
                                    'kyc_string_status'     => "rejected",
                                    'kyc_reject_reason'     => $reject_reason,
                                ]); 
                            }

                            break;
                        
                        default:
                            # code...
                            break;
                    }

                }
            }
        }

    }
}
