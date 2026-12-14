<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vessel_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vessel_id')->constrained()->restrictOnDelete();
            $table->foreignId('port_id')->constrained()->restrictOnDelete();
            $table->foreignId('berth_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('shipping_agency_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('spb_number', 40)->nullable()->unique();
            $table->date('spb_date')->nullable();
            $table->string('movement_type', 20)->default('arrival');
            $table->string('status', 30)->default('draft');
            $table->string('voyage_number', 40)->nullable();
            $table->string('captain_name', 120)->nullable();
            $table->dateTime('arrival_at')->nullable();
            $table->dateTime('departure_at')->nullable();
            $table->dateTime('actual_arrival_at')->nullable();
            $table->dateTime('actual_departure_at')->nullable();
            $table->unsignedSmallInteger('crew_count')->default(0);
            $table->unsignedSmallInteger('passenger_count')->default(0);
            $table->text('cargo_description')->nullable();
            $table->decimal('cargo_tonnage', 12, 2)->nullable();
            $table->string('purpose', 150)->nullable();
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'movement_type']);
            $table->index(['port_id', 'movement_type', 'arrival_at']);
            $table->index(['vessel_id', 'status']);
            $table->index(['spb_date', 'status']);
            $table->index('arrival_at');
            $table->index('departure_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vessel_movements');
    }
};
