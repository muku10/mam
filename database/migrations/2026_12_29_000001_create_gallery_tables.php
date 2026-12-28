<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            // Used in /gallery?category={slug}; set once so shared links keep working.
            $table->string('slug', 80)->unique();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('gallery_photos', function (Blueprint $table) {
            $table->id();
            // Empty between uploading a photo and saving the gallery.
            $table->foreignId('gallery_category_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('title', 120)->nullable();
            $table->string('alt', 160)->nullable();
            // Paths relative to /public, e.g. storage/gallery/{uuid}.jpg.
            $table->string('path', 160);
            $table->string('thumb_path', 160);
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_photos');
        Schema::dropIfExists('gallery_categories');
    }
};
