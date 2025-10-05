<?php

namespace Database\Seeders\Update;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Setting;

class KycSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Setting::set('kyc.status', true);
        Setting::set('kyc.provider', "amlbot");
        Setting::set('kyc.api_key', "zdfkghzdfgzdfjkgfg");

        Setting::save();
    }
}
