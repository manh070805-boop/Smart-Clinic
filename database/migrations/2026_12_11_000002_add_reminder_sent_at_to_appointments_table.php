<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('reminder_sent_at')->nullable()->after('rescheduled_at');
            $table->index(['status', 'appointment_date', 'reminder_sent_at'], 'appointments_reminder_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex('appointments_reminder_lookup_idx');
            $table->dropColumn('reminder_sent_at');
        });
    }
};
