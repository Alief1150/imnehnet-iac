<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection((new \App\Models\LabSession)->getConnectionName());
        foreach (['admin_history_hidden_at', 'student_history_hidden_at'] as $column) {
            if (! $schema->hasColumn('lab_sessions', $column)) {
                $schema->table('lab_sessions', function (Blueprint $table) use ($column): void {
                    $table->timestamp($column)->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        // Do not discard recorded archive choices through an automatic rollback.
        throw new RuntimeException('V40 archive visibility migration requires a reviewed rollback.');
    }
};
