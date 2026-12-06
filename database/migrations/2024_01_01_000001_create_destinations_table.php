<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('place_id')->unique();
            $table->string('nama');
            $table->string('kota')->index();
            $table->string('kategori')->index();
            $table->string('pengalaman')->nullable();
            $table->unsignedInteger('harga')->index();
            $table->string('range_budget');
            $table->decimal('rating', 2, 1)->index();
            $table->unsignedSmallInteger('durasi')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lon', 10, 7)->nullable();
            $table->unsignedTinyInteger('cluster')->index();
            $table->string('cluster_label');
            $table->double('pca_x');
            $table->double('pca_y');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destinations');
    }
};
