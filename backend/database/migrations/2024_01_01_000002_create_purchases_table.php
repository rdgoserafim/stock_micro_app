<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('fornecedor', 255);
            $table->date('data_compra');
            $table->timestamps();

            $table->index('data_compra');
            $table->index('fornecedor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
