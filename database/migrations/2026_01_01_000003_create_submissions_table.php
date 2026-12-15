<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_code')->unique();
            $table->foreignId('template_id')->nullable()->constrained('templates')->nullOnDelete();
            $table->string('title');
            $table->text('subtitle')->nullable();
            $table->text('body_text')->nullable();
            $table->text('caption')->nullable();
            $table->string('aspect_ratio')->default('1:1');
            $table->string('rendered_image_path');
            $table->longText('canvas_json')->nullable();
            $table->string('requester_name');
            $table->string('requester_department');
            $table->string('requester_contact')->nullable();
            $table->boolean('publish_to_facebook')->default(true);
            $table->boolean('publish_to_website')->default(true);
            $table->string('status')->default('pending'); // pending, published, partial_failed, rejected
            $table->text('reject_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index(['publish_to_website', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};
