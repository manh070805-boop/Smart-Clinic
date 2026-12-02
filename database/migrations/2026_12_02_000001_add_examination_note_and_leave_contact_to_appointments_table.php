<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->text('examination_note')->nullable()->after('cancel_reason');
            $table->timestamp('leave_contacted_at')->nullable()->after('is_affected_by_leave');
            $table->foreignId('leave_contacted_by')->nullable()->after('leave_contacted_at')->constrained('users')->nullOnDelete();
            $table->string('leave_support_note', 500)->nullable()->after('leave_contacted_by');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['leave_contacted_by']);
            $table->dropColumn([
                'examination_note',
                'leave_contacted_at',
                'leave_contacted_by',
                'leave_support_note',
            ]);
        });
    }
};
