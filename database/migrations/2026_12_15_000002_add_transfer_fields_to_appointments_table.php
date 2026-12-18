<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->unsignedBigInteger('transferred_from_doctor_id')->nullable()->after('examination_note');
            $table->timestamp('transferred_at')->nullable()->after('transferred_from_doctor_id');
            $table->text('transfer_reason')->nullable()->after('transferred_at');

            $table->foreign('transferred_from_doctor_id')
                ->references('doctor_id')
                ->on('doctors')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['transferred_from_doctor_id']);
            $table->dropColumn(['transferred_from_doctor_id', 'transferred_at', 'transfer_reason']);
        });
    }
};
