<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nastavení provozu restaurace (jedno na web)
        Schema::create('restaurant_reservation_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id')->unique();
            $table->foreign('site_id')->references('id')->on('sites')->onDelete('cascade');

            // [{day: 1..7, closed: bool, open: "11:00", close: "22:00"}]
            $table->json('opening_hours')->nullable();
            $table->unsignedSmallInteger('slot_interval_minutes')->default(30);
            $table->unsignedSmallInteger('default_duration_minutes')->default(120);
            $table->unsignedSmallInteger('last_booking_offset_minutes')->default(60);
            $table->unsignedSmallInteger('min_notice_minutes')->default(60);
            $table->unsignedSmallInteger('booking_horizon_days')->default(60);
            $table->unsignedSmallInteger('max_party_size')->default(8);
            $table->unsignedSmallInteger('max_guests_per_slot')->nullable();

            $table->boolean('online_enabled')->default(true);
            $table->boolean('auto_confirm')->default(false);
            $table->string('notify_email')->nullable();
            $table->boolean('send_guest_confirmation')->default(true);
            $table->boolean('reminder_enabled')->default(true);
            $table->unsignedSmallInteger('reminder_hours_before')->default(24);

            $table->timestamps();
        });

        // Výjimky v otevírací době (svátky, uzavřená společnost, zkrácený provoz)
        Schema::create('restaurant_reservation_exceptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('setting_id');
            $table->foreign('setting_id')->references('id')->on('restaurant_reservation_settings')->onDelete('cascade');
            $table->date('date');
            $table->boolean('is_closed')->default(true);
            $table->time('open')->nullable();
            $table->time('close')->nullable();
            $table->string('note')->nullable();
            $table->unique(['setting_id', 'date'], 'restaurant_reservation_exceptions_setting_date_unique');
            $table->timestamps();
        });

        // Blokace stolu nebo celé restaurace na určitý čas
        Schema::create('restaurant_table_blocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->foreign('site_id')->references('id')->on('sites')->onDelete('cascade');
            $table->unsignedBigInteger('table_id')->nullable(); // null = celá restaurace
            $table->foreign('table_id')->references('id')->on('restaurant_tables')->onDelete('cascade');
            $table->date('date');
            $table->time('time_from')->nullable(); // null = celý den
            $table->time('time_to')->nullable();
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->index(['site_id', 'date']);
        });

        // Další stoly spojené s rezervací (větší skupiny)
        Schema::create('reservation_extra_tables', function (Blueprint $table) {
            $table->unsignedBigInteger('reservation_id');
            $table->foreign('reservation_id')->references('id')->on('reservations')->onDelete('cascade');
            $table->unsignedBigInteger('table_id');
            $table->foreign('table_id')->references('id')->on('restaurant_tables')->onDelete('cascade');
            $table->primary(['reservation_id', 'table_id']);
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->string('guest_last_name')->nullable()->change();
            $table->enum('source', ['manual', 'web', 'phone', 'email', 'walk_in'])->default('manual')->change();
            $table->string('cancel_token', 64)->nullable()->unique();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->index(['date', 'table_id']);
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropIndex(['date', 'table_id']);
            $table->dropUnique(['cancel_token']);
            $table->dropColumn(['cancel_token', 'reminder_sent_at']);
        });

        Schema::dropIfExists('reservation_extra_tables');
        Schema::dropIfExists('restaurant_table_blocks');
        Schema::dropIfExists('restaurant_reservation_exceptions');
        Schema::dropIfExists('restaurant_reservation_settings');
    }
};
