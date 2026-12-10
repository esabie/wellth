<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wrapped_links', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->string('customer_phone_normalized');
            $table->unsignedSmallInteger('year');
            $table->timestamp('invited_at')->nullable();
            $table->timestamps();

            $table->unique(['customer_phone_normalized', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wrapped_links');
    }
};
