<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use App\Models\LabSession;

return new class extends Migration
{
    public function up(): void
    {
        $db = (new LabSession())->getConnection();
        $schema = $db->getSchemaBuilder();

        foreach ([
            'active_duration_seconds',
            'active_started_at',
            'active_duration_partial',
        ] as $column) {
            if ($schema->hasColumn('lab_sessions', $column)) {
                throw new RuntimeException(
                    'Existing timer column: '.$column
                );
            }
        }

        $schema->table('lab_sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('active_duration_seconds')->nullable();
            $table->timestamp('active_started_at')->nullable();
            $table->boolean('active_duration_partial')->default(false);
        });

        // Existing active sessions: track only measurable time
        // from the upgrade onward.
        $db->table('lab_sessions')
            ->whereIn('status', ['READY', 'RUNNING'])
            ->whereNull('completed_at')
            ->update([
                'active_duration_seconds' => 0,
                'active_started_at' => now('UTC')->format('Y-m-d H:i:s'),
                'active_duration_partial' => true,
            ]);
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Timer columns preserve historical data.'
        );
    }
};
