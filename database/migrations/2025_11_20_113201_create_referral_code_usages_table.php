<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('referral_code_usages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('event_id');
            $table->uuid('referral_code_id');
            $table->string('referral_code', 50); // Denormalized untuk query cepat
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->enum('status', ['validated', 'used', 'cancelled'])->default('validated');
            $table->timestamp('validated_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('event_id')->references('id')->on('events')->onDelete('cascade');
            $table->foreign('referral_code_id')->references('id')->on('referral_codes')->onDelete('cascade');

            // Unique constraint: user hanya bisa pakai 1 referral code per event
            $table->unique(['user_id', 'event_id'], 'unique_user_event_referral');

            // Index untuk query cepat
            $table->index(['referral_code_id', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('referral_code_usages');
    }
};
