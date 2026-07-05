<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('product_name');
            $table->decimal('total_price', 8, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('external_ref')->unique();
            $table->string('md5_hash')->nullable();
            $table->text('qr_payload')->nullable();
            $table->text('deeplink')->nullable();
            $table->string('status')->default('pending'); // 'pending', 'paid'
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
