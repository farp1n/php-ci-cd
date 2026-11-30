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
        Schema::create('tariffs', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('monthly_fee', 10, 2);
            $table->unsignedSmallInteger('data_limit_gb')->nullable(); // null = безліміт
            $table->unsignedInteger('minutes')->nullable();
            $table->unsignedInteger('sms')->nullable();
            $table->boolean('is_archived')->default(false);
            $table->timestamps();

            $table->index('is_archived');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tariffs');
    }
};
