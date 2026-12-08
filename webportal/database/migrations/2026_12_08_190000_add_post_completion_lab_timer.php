<?php

use App\Models\LabSession;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        $db = (new LabSession())->getConnection();
        $schema = $db->getSchemaBuilder();

        $schema->table('lab_sessions', function (Blueprint $table) {
            $table->unsignedBigInteger(
                'post_completion_active_seconds'
            )->default(0);

            $table->timestamp(
                'post_completion_started_at'
            )->nullable();
        });

        // Start measuring completed sessions that are
        // already powered on, from this upgrade onward.
        $db->table('lab_sessions')
            ->whereIn('status', ['READY', 'RUNNING'])
            ->whereNotNull('completed_at')
            ->whereExists(function ($q) {
                $q->selectRaw('1')
                    ->from('lab_environments as a')
                    ->whereColumn(
                        'a.id',
                        'lab_sessions.attacker_environment_id'
                    )
                    ->whereRaw('LOWER(a.runtime_status) = ?', ['running']);
            })
            ->whereExists(function ($q) {
                $q->selectRaw('1')
                    ->from('lab_environments as v')
                    ->whereColumn(
                        'v.id',
                        'lab_sessions.victim_environment_id'
                    )
                    ->whereRaw('LOWER(v.runtime_status) = ?', ['running']);
            })
            ->update([
                'post_completion_started_at' =>
                    now('UTC')->format('Y-m-d H:i:s'),
            ]);
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Preserve post-completion timer history.'
        );
    }
};
