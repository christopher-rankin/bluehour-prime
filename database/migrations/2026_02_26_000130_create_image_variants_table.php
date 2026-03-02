<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('image_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('image_id')->constrained('images')->cascadeOnDelete();
            $table->string('variant_type', 20);
            $table->string('stored_filename');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->unsignedBigInteger('filesize_bytes');
            $table->timestamps();

            $table->unique(['image_id', 'variant_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('image_variants');
    }
};
