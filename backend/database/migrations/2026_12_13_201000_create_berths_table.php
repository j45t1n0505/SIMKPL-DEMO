<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('berths', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('port_id')->constrained()->restrictOnDelete();
            $table->string('code', 25)->unique();
            $table->string('name', 100);
            $table->string('type', 30)->default('dermaga');
            $table->decimal('length_m', 8, 2)->nullable();
            $table->decimal('depth_m', 8, 2)->nullable();
            $table->unsignedInteger('capacity_gt')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['port_id', 'is_active']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berths');
    }
};
