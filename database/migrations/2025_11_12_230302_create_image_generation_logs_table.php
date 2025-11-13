<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('image_generation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('endpoint'); // generate, edit, edit-mask, upscale
            $table->string('model'); // gemini-2.5-flash-image, imagegeneration@002, etc.
            $table->text('prompt')->nullable();
            $table->json('input_parameters')->nullable(); // All input params as JSON
            $table->json('output_images')->nullable(); // Array of generated image URLs
            $table->integer('credits_used');
            $table->string('status'); // success, failed
            $table->text('error_message')->nullable();
            $table->integer('response_time')->nullable(); // in milliseconds
            $table->timestamps();
            
            // Indexes for better query performance
            $table->index('user_id');
            $table->index('endpoint');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('image_generation_logs');
    }
};
