<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('entities')->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->date('entry_date');
            $table->string('type');
            $table->decimal('amount', 10, 2);
            $table->string('description');
            $table->timestamps();

            $table->index(['client_id', 'entry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_ledger_entries');
    }
};