<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('kyc_starter_verified_at')->after("kyc_verified_at")->nullable();
            $table->timestamp('kyc_intermediate_verified_at')->after("kyc_starter_verified_at")->nullable();
            $table->timestamp('kyc_pro_verified_at')->after("kyc_intermediate_verified_at")->nullable();
            $table->timestamp('kyc_string_status')->after("kyc_pro_verified_at")->nullable()->comment("submitted, approved, rejected, null");
            $table->string('kyc_verification_id')->nullable()->comment('kyc automatic provider verification id');
            $table->text('kyc_reject_reason')->nullable()->comment("automatic kyc reject reason");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['kyc_starter_verified_at', 'kyc_intermediate_verified_at', 'kyc_pro_verified_at','kyc_string_status', 'kyc_verification_id', 'kyc_reject_reason']);
        });
    }
};
