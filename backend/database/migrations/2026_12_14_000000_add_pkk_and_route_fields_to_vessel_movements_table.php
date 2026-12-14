<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vessel_movements', function (Blueprint $table): void {
            $table->string('reference_number', 40)->nullable()->unique();
            $table->foreignId('origin_port_id')->nullable()->constrained('ports')->nullOnDelete();
            $table->foreignId('destination_port_id')->nullable()->constrained('ports')->nullOnDelete();
            $table->dateTime('berthed_at')->nullable();

            $table->index('berthed_at');
            $table->index(['origin_port_id', 'destination_port_id']);
        });

        $this->backfillReferenceNumbers();
        $this->backfillRoutes();
    }

    public function down(): void
    {
        Schema::table('vessel_movements', function (Blueprint $table): void {
            $table->dropUnique(['reference_number']);
            $table->dropIndex(['berthed_at']);
            $table->dropIndex(['origin_port_id', 'destination_port_id']);
            $table->dropConstrainedForeignId('origin_port_id');
            $table->dropConstrainedForeignId('destination_port_id');
            $table->dropColumn(['reference_number', 'berthed_at']);
        });
    }

    private function backfillReferenceNumbers(): void
    {
        $counters = [];

        $movements = DB::table('vessel_movements as movements')
            ->leftJoin('ports', 'ports.id', '=', 'movements.port_id')
            ->whereNull('movements.reference_number')
            ->orderBy('movements.id')
            ->get(['movements.id', 'movements.created_at', 'ports.code']);

        foreach ($movements as $movement) {
            $date = $movement->created_at !== null
                ? Carbon::parse($movement->created_at)
                : now();
            $portCode = strtoupper((string) ($movement->code ?? 'PLB'));
            $key = $portCode.'-'.$date->format('Y');
            $counters[$key] = ($counters[$key] ?? 0) + 1;

            DB::table('vessel_movements')
                ->where('id', $movement->id)
                ->update([
                    'reference_number' => sprintf('PKK/%s/%s/%04d', $portCode, $date->format('Y'), $counters[$key]),
                ]);
        }
    }

    private function backfillRoutes(): void
    {
        DB::table('vessel_movements')
            ->where('movement_type', 'arrival')
            ->whereNull('destination_port_id')
            ->update(['destination_port_id' => DB::raw('port_id')]);

        DB::table('vessel_movements')
            ->where('movement_type', 'departure')
            ->whereNull('origin_port_id')
            ->update(['origin_port_id' => DB::raw('port_id')]);
    }
};
