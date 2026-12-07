<?php

namespace App\Support;

final class CtfCompletion
{
    public static function status(
        int $verified,
        int $total,
        string $lifecycle
    ): string {
        $lifecycle = strtoupper($lifecycle);

        // Completion must take precedence over DELETED.
        if ($total > 0 && $verified >= $total) {
            return 'COMPLETED';
        }

        if ($lifecycle === 'DELETED') {
            return 'INCOMPLETE';
        }

        if (in_array($lifecycle, ['FAILED', 'ERROR'], true)) {
            return 'NEEDS ATTENTION';
        }

        if ($verified > 0) {
            return 'IN PROGRESS';
        }

        return 'NOT STARTED';
    }

    public static function summarize(iterable $sessions): array
    {
        $result = [
            'completed' => 0,
            'in_progress' => 0,
            'not_started' => 0,
            'incomplete' => 0,
            'needs_attention' => 0,
        ];

        foreach ($sessions as $session) {
            $status = self::status(
                (int) $session['verified'],
                (int) $session['total'],
                (string) $session['lifecycle']
            );

            $key = strtolower(str_replace(' ', '_', $status));

            $result[$key]++;
        }

        return $result;
    }
}
