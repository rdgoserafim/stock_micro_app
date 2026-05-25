<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('cliente', 255);
            $table->date('data_venda');
            $table->decimal('total', 15, 4)->default(0);
            $table->decimal('lucro', 15, 4)->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->index('data_venda');
            $table->index('cliente');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
