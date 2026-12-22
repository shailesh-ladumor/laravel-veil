<?php

declare(strict_types=1);

namespace Ladumor\Veil\Detection;

/**
 * Turns raw, possibly overlapping findings into a clean, ordered list.
 *
 * Rules: findings below the minimum confidence are dropped; on overlap the
 * longer span wins, then the higher confidence, then the earlier start.
 */
final class Resolver
{
    /**
     * @param  iterable<Finding>  $findings
     * @return list<Finding>
     */
    public function resolve(iterable $findings, float $minConfidence = 0.0): array
    {
        $candidates = [];

        foreach ($findings as $finding) {
            if ($finding->confidence >= $minConfidence) {
                $candidates[] = $finding;
            }
        }

        usort($candidates, static fn (Finding $a, Finding $b): int => [$b->length(), $b->confidence, $a->start] <=> [$a->length(), $a->confidence, $b->start]);

        $accepted = [];

        foreach ($candidates as $candidate) {
            foreach ($accepted as $kept) {
                if ($candidate->overlaps($kept)) {
                    continue 2;
                }
            }

            $accepted[] = $candidate;
        }

        usort($accepted, static fn (Finding $a, Finding $b): int => $a->start <=> $b->start);

        return $accepted;
    }
}
