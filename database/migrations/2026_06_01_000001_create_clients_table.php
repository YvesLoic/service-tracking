<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('raison_sociale');
            $table->string('type')->default('standard');
            $table->string('adresse')->nullable();
            $table->string('ville')->nullable();
            $table->string('email')->nullable()->unique();
            $table->string('telephone')->nullable()->unique();
            $table->string('contact_name')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
