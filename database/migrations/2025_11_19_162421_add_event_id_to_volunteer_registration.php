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
        if (!Schema::hasTable('volunteer_registrations')) {
            return;
        }

        if (Schema::hasColumn('volunteer_registrations', 'event_id')) {
            return;
        }

        Schema::table('volunteer_registrations', function (Blueprint $table) {
            $table->foreignUuid('event_id')->after('user_id')
                ->constrained('events')
                ->onDelete('cascade');

            $table->index('event_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('volunteer_registrations', function (Blueprint $table) {
            $table->dropForeign(['event_id']);
            $table->dropColumn('event_id');
        });
    }
};
