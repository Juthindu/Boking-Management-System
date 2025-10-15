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
        Schema::create('monthly_records', function (Blueprint $table) {
            $table->id();
            $table->string('month')->unique();
            $table->decimal('serve_item_cost', 10, 2)->default(0);
            $table->decimal('ingredient_cost', 10, 2)->default(0);
            $table->decimal('other_expense_cost', 10, 2)->default(0);
            $table->decimal('monthly_salaries', 10, 2)->default(0);
            $table->decimal('monthly_package_advance_sum', 10, 2)->default(0);
            $table->decimal('monthly_package_sum', 10, 2)->default(0);
            $table->decimal('monthly_room_advance_sum', 10, 2)->default(0);
            $table->decimal('monthly_room_sum', 10, 2)->default(0);
            $table->decimal('all_payment', 10, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monthly_records');
    }
};
