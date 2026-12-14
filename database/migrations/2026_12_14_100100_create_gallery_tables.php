<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('albums', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'sort_order']);
        });

        // Album <-> Media pivot. Integer sort_order, renumbered 0..n on every
        // reorder: albums are small, so a full renumber is cheap and avoids
        // the precision drift of fractional ordering.
        Schema::create('album_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_id')->constrained('albums')->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->text('caption')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_cover')->default(false);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->unique(['album_id', 'media_id']);
            $table->index(['album_id', 'sort_order']);
            $table->index(['album_id', 'is_published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('album_media');
        Schema::dropIfExists('albums');
    }
};
