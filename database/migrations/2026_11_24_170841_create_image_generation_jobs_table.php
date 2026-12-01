<?php

use App\Models\ImageGenerationJob;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('image_generation_jobs', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('(UUID())'));
            $table->unsignedBigInteger('user_id');
            $table->string('gen_id')->nullable();
            $table->string('image_url')->nullable();
            $table->string('status')->default('PENDING');
            $table->text('prompt');
            $table->string('quality');
            $table->string('size');
            $table->string('is_active');
            $table->text('reference_images')->nullable();
            $table->json('metadata')->nullable();
            $table->decimal('estimated_cost', 15, 9)->nullable();
            $table->json('estimated_usage')->nullable();
            $table->double('reserved_credits')->default(0);
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on((new User())->getTable())
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('image_generation_jobs');
    }
};
