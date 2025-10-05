<?php

namespace App\Services\AutomaticKyc;

use App\Models\AutomaticKycRecord;
use Exception;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rules\Exists;

class AmlBot {

    private $base_url = "https://kyc-api.amlbot.com";

    const PROVIDER_SLUG = "amlbot";

    private $form_id = [
        'starter'       => '959c4fa21922b04b0508a6447b5bed8b81a1',
        'intermediate'  => '1d38d6471866c047350afa8445eff3b8e357',
        'pro'           => 'fdde871a1de320440009aee42876607a20bf',
    ];

    /**
     * 
     */
    public function __construct(public array $settings)
    {
        //
    }

    /**
     * generate redirect link
     * @param mixed - user model
     * @param string $plan
     */
    public function redirectLink(mixed $user, string $plan)
    {
        $settings = $this->settings;

        $api_key = $settings['api_key'] ?? false;
        if(!$api_key) throw new Exception("Invalid credentials, please contact with system administrator.");

        // create applicant
        $applicant = $this->createApplicant($user, $plan);

        $applicant_id = $applicant['applicant_id'];

        // create verification
        $verification = $this->getFormUrl($applicant_id, $plan, $user);

        return [
            'redirect_url'      => $verification['redirect_url'],
            'verification_id'   => $verification['response']['verification_id'],
        ];
    }

    /**
     * create applicant
     * @param mixed $user
     * @param string $plan
     */
    public function createApplicant(mixed $user, string $plan)
    {
        $settings = $this->settings;
        $api_key = $settings['api_key'];

        $endpoint_url = rtrim($this->base_url, "/") . "/" . "applicants";

        $response = Http::withHeaders([
            'Authorization' => "Token " . $api_key,
            'Content-Type'  => "application/json"
        ])->post($endpoint_url, [
            "type"          => "PERSON",
            "first_name"    => $user->name,
            "email"         => $user->email,
            'external_applicant_id' => "USER__" . $user->id . "__" . $plan,
        ])->throw(function(Response $response, RequestException $exception) {
            $message = $exception->getMessage();
            throw new Exception($message);
        })->json();

        return [
            'response'      => $response,
            'applicant_id'  => $response['applicant_id']
        ];
    }

    /**
     * create verification
     * @param string $applicant_id
     * @param string $plan
     * @param mixed $user
     */
    public function getFormUrl(string $applicant_id, string $plan, $user)
    {
        $settings = $this->settings;
        $api_key = $settings['api_key'];

        if(!array_key_exists($plan, $this->form_id)) throw new Exception("Invalid form ID");

        $form_id = $this->form_id[$plan];

        $endpoint_url = rtrim($this->base_url, "/") . "/" . "forms/$form_id/urls";

        $response = Http::withHeaders([
            'Authorization' => "Token " . $api_key,
            'Content-Type'  => "application/json"
        ])->post($endpoint_url, [
            "applicant_id"          => $applicant_id,
            'external_applicant_id' => "USER__" . $user->id . "__" . $plan,
            'redirect_url'          => route('automatic.user.kyc.response', $plan)
        ])->throw(function(Response $response, RequestException $exception) {
            $message = $exception->getMessage();
            throw new Exception($message);
        })->json();

        return [
            'response'      => $response,
            'redirect_url'  => $response['form_url'],
        ];
    }

}