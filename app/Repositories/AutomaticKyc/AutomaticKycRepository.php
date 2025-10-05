<?php

namespace App\Repositories\AutomaticKyc;

use App\Services\AutomaticKyc\AmlBot;
use Exception;
use Setting;

class AutomaticKycRepository {

    public array $providers = [
        'amlbot'    => AmlBot::class,
    ];

    public function provider()
    {
        $kyc_settings   = Setting::get("kyc");
        $provider       = $kyc_settings['provider'] ?? null;
        if(!$provider) throw new Exception("KYC provider not found!");

        $provider_class = $this->providers[$provider];

        return new $provider_class($kyc_settings);
    }

}