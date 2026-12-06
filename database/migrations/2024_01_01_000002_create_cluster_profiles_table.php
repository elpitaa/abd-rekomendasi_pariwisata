<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cluster_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('cluster')->unique();
            $table->unsignedInteger('jumlah');
            $table->unsignedInteger('harga_median');
            $table->decimal('rating_rata2', 3, 2);
            $table->decimal('durasi_rata2', 6, 2);
            $table->string('label');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cluster_profiles');
    }
};
