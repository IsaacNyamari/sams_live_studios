<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            // Optimized master + variants (publicly served).
            $table->string('disk');
            $table->string('path')->nullable();
            // Untouched upload, kept privately so it can be re-processed.
            $table->string('original_disk');
            $table->string('original_path');
            $table->string('original_filename');
            $table->unsignedBigInteger('original_size');
            $table->string('mime_type');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('hash', 64)->index();
            $table->boolean('is_animated')->default(false);
            $table->boolean('has_alpha')->default(false);
            $table->string('alt_text')->nullable();
            $table->string('title')->nullable();
            $table->text('caption')->nullable();
            $table->json('variants')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->text('error')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Polymorphic attachments: one Media row reused across content types.
        Schema::create('mediables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->morphs('mediable');
            $table->string('collection', 50)->default('default');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['media_id', 'mediable_type', 'mediable_id', 'collection'], 'mediables_unique');
            $table->index(['mediable_type', 'mediable_id', 'collection', 'sort_order'], 'mediables_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mediables');
        Schema::dropIfExists('media');
    }
};
