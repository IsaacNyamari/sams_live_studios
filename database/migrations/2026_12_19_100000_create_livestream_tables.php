<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_broadcasts', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('youtube_url', 255)->nullable();
            // Public half of the publish name; used in the HLS playlist URL.
            $table->string('playback_id', 12)->unique();
            // Encrypted. The full stream key is "<playback_id>-<secret>".
            $table->text('stream_key');
            $table->string('status', 16)->default('idle')->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('glimpse_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('live_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_broadcast_id')->constrained('live_broadcasts')->cascadeOnDelete();
            $table->string('name', 40);
            $table->string('body', 300);
            $table->timestamps();

            $table->index(['live_broadcast_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_comments');
        Schema::dropIfExists('live_broadcasts');
    }
};
