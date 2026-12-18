<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Úkoly Osobního růstu (knihy, semináře, plánování) jde označit jako důležité.
    public function up(): void
    {
        Schema::table('personal_growth_tasks', function (Blueprint $table) {
            $table->boolean('is_important')->default(false)->after('is_done');
        });
    }

    public function down(): void
    {
        Schema::table('personal_growth_tasks', function (Blueprint $table) {
            $table->dropColumn('is_important');
        });
    }
};
