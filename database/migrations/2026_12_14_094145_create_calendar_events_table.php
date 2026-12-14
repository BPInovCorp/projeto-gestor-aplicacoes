<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('entity_id')->nullable()->constrained('entities')->nullOnDelete();
            $table->foreignId('calendar_event_type_id')->constrained('calendar_event_types')->restrictOnDelete();
            $table->foreignId('calendar_event_action_id')->constrained('calendar_event_actions')->restrictOnDelete();
            $table->date('event_date');
            $table->time('start_time');
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->text('description')->nullable();
            $table->string('status')->default('pendente');
            $table->timestamps();

            $table->index('event_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};