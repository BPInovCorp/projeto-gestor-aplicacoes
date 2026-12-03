<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('number')->unique();
            $table->foreignId('proposal_id')->nullable()->unique()->constrained('proposals')->nullOnDelete();
            $table->foreignId('client_id')->constrained('entities')->restrictOnDelete();
            $table->date('order_date')->nullable();
            $table->date('valid_until')->nullable();
            $table->string('status')->default('rascunho');
            $table->decimal('total_cost', 10, 2)->default(0);
            $table->decimal('total_net', 10, 2)->default(0);
            $table->decimal('total_vat', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};