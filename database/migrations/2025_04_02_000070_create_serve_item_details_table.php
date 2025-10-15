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
        Schema::create('serve_item_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('serve_item_id');
            $table->foreign('serve_item_id')->references('id')->on('serve_items')->onDelete('cascade');
            $table->decimal('cost');
            $table->decimal('price');
            $table->decimal('quantity');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('serve_item_details');
    }
};
