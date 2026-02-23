<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This migration ensures volunteer_registrations table exists with all required columns.
     * It's safe to run even if the table already exists.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('volunteer_registrations')) {
            // Table exists, just ensure all columns are present
            Schema::table('volunteer_registrations', function (Blueprint $table) {
                // Add event_id if missing
                if (!Schema::hasColumn('volunteer_registrations', 'event_id')) {
                    if (Schema::hasTable('events')) {
                        $table->foreignUuid('event_id')->nullable()->after('user_id')
                            ->constrained('events')
                            ->onDelete('cascade');
                    } else {
                        $table->uuid('event_id')->nullable()->after('user_id');
                    }
                    $table->index('event_id');
                }

                // Add referral code columns if missing
                if (!Schema::hasColumn('volunteer_registrations', 'referral_code_used')) {
                    $table->string('referral_code_used')->nullable()->after('google_drive_link');
                    $table->index('referral_code_used');
                }
                if (!Schema::hasColumn('volunteer_registrations', 'discount_amount')) {
                    $table->decimal('discount_amount', 10, 2)->nullable()->after('referral_code_used');
                }
                if (!Schema::hasColumn('volunteer_registrations', 'original_price')) {
                    $table->decimal('original_price', 10, 2)->nullable()->after('discount_amount');
                }
                if (!Schema::hasColumn('volunteer_registrations', 'final_price')) {
                    $table->decimal('final_price', 10, 2)->nullable()->after('original_price');
                }

                // Add restructured columns if missing (new structure)
                if (!Schema::hasColumn('volunteer_registrations', 'username_instagram')) {
                    $table->string('username_instagram')->nullable()->after('phone_number');
                }
                if (!Schema::hasColumn('volunteer_registrations', 'info_source')) {
                    $table->text('info_source')->nullable()->after('username_instagram');
                }
                if (!Schema::hasColumn('volunteer_registrations', 'motivation')) {
                    $table->text('motivation')->nullable()->after('info_source');
                }
                if (!Schema::hasColumn('volunteer_registrations', 'experience')) {
                    $table->text('experience')->nullable()->after('motivation');
                }
                if (!Schema::hasColumn('volunteer_registrations', 'has_read_guidebook')) {
                    $table->boolean('has_read_guidebook')->default(false)->after('experience');
                }
                if (!Schema::hasColumn('volunteer_registrations', 'is_committed')) {
                    $table->boolean('is_committed')->default(false)->after('has_read_guidebook');
                }
            });
            return;
        }

        // Table doesn't exist, create it with complete structure
        Schema::create('volunteer_registrations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            
            // Foreign key ke users
            $table->foreignUuid('user_id')
                ->constrained('users')
                ->onDelete('cascade');
            
            // Foreign key ke events (will be added as constraint later if events table exists)
            $table->uuid('event_id')->nullable();
            
            // Data dari profile user
            $table->string('name');
            $table->string('phone_number')->nullable();
            
            // Data input baru user (struktur baru setelah restructure)
            $table->string('username_instagram')->nullable();
            $table->text('info_source')->nullable();
            $table->text('motivation')->nullable();
            $table->text('experience')->nullable();
            $table->boolean('has_read_guidebook')->default(false);
            $table->boolean('is_committed')->default(false);
            $table->text('google_drive_link')->nullable();
            
            // Status registrasi
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            
            // Event/program info
            $table->string('event_name')->default('Close the Gap IFL Chapter Malang 2025');
            $table->year('event_year')->default(2025);
            
            // Referral code info
            $table->string('referral_code_used')->nullable();
            $table->decimal('discount_amount', 10, 2)->nullable();
            $table->decimal('original_price', 10, 2)->nullable();
            $table->decimal('final_price', 10, 2)->nullable();
            
            // Timestamps
            $table->timestamps();
            
            // Indexes
            $table->index('user_id');
            $table->index('event_id');
            $table->index('status');
            $table->index('event_year');
            $table->index('referral_code_used');
        });

        // Add foreign key constraint to events if events table exists
        if (Schema::hasTable('events')) {
            try {
                Schema::table('volunteer_registrations', function (Blueprint $table) {
                    $table->foreign('event_id')
                        ->references('id')
                        ->on('events')
                        ->onDelete('cascade');
                });
            } catch (\Exception $e) {
                // Foreign key might already exist, ignore error
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Don't drop the table in down() to avoid data loss
        // If you need to rollback, do it manually
    }
};
