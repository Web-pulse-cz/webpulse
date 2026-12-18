<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Osobní růst — Plánování. Per-user (user_id), kategorie plánu = plan_sections,
    // úkoly sekcí jdou přes polymorfní personal_growth_tasks.
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->string('name');
            $table->date('date_from');
            $table->date('date_to');
            // Naposledy vybraný plán uživatele — drží se, dokud ho ručně nezmění.
            $table->boolean('is_selected')->default(false);
            $table->timestamps();
        });

        Schema::create('plan_sections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('plan_id');
            $table->foreign('plan_id')->references('id')->on('plans')->onDelete('cascade');
            $table->string('category', 50);
            $table->longText('notes')->nullable();
            $table->timestamps();

            $table->unique(['plan_id', 'category']);
        });

        Schema::create('plan_checkpoints', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('plan_section_id');
            $table->foreign('plan_section_id')->references('id')->on('plan_sections')->onDelete('cascade');
            $table->date('date');
            $table->string('title', 500);
            $table->boolean('is_done')->default(false);
            $table->timestamp('done_at')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_checkpoints');
        Schema::dropIfExists('plan_sections');
        Schema::dropIfExists('plans');
    }
};
