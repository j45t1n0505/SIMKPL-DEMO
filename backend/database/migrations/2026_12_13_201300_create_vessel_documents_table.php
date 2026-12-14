<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vessel_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vessel_id')->constrained()->restrictOnDelete();
            $table->foreignId('vessel_movement_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 50)->default('lainnya');
            $table->string('title', 150);
            $table->string('document_number', 80);
            $table->string('file_path');
            $table->string('file_name');
            $table->string('mime_type', 100)->default('application/pdf');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('issued_by', 150)->nullable();
            $table->string('status', 20)->default('valid');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['vessel_id', 'type']);
            $table->index(['vessel_movement_id', 'type']);
            $table->index('expires_at');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vessel_documents');
    }
};
