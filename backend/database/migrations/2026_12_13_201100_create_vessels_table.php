<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vessels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shipping_agency_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('registration_number', 40)->nullable()->unique();
            $table->string('imo_number', 20)->nullable()->unique();
            $table->string('mmsi', 20)->nullable()->unique();
            $table->string('call_sign', 20)->nullable()->unique();
            $table->string('flag', 60)->default('Indonesia');
            $table->string('type', 40)->default('kapal_kargo');
            $table->decimal('gross_tonnage', 10, 2)->nullable();
            $table->decimal('net_tonnage', 10, 2)->nullable();
            $table->decimal('length_overall', 8, 2)->nullable();
            $table->decimal('breadth', 8, 2)->nullable();
            $table->decimal('depth', 8, 2)->nullable();
            $table->unsignedSmallInteger('year_built')->nullable();
            $table->string('owner_name', 150)->nullable();
            $table->string('master_name', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['shipping_agency_id', 'is_active']);
            $table->index(['type', 'flag']);
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vessels');
    }
};
