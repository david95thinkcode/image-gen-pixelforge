<?php

use App\Models\ImageGenerationJob;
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
        Schema::create('generation_details', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->uuid('job_id');
            $table->json('raw_data')->nullable();
            $table->decimal('actual_cost', 15, 9)->nullable();
            $table->float('input_text_tokens')->nullable();
            $table->float('input_image_tokens')->nullable();
            $table->float('output_tokens')->nullable();
            $table->float('reasoning_tokens')->nullable();
            
            $table->foreign('job_id')
                ->references('id')
                ->on((new ImageGenerationJob())->getTable())
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('generation_details');
    }
};
