<?php

namespace Database\Seeders;

use App\Models\Telemetry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TelemetrySeeder extends Seeder
{
    public function run(): void
    {
        DB::disableQueryLog();

        $totalSatellites = 10;
        $recordsPerSatellite = 100_000; // 10 satellites * 100,000 records = 1,000,000 total
        $days = 4;
        $durationSeconds = $days * 24 * 60 * 60; // 345,600 seconds (4 days)
        $avgStepSeconds = $durationSeconds / $recordsPerSatellite; // 3.456 seconds per record

        $now = Carbon::now('UTC');
        $startTimestamp = $now->copy()->subDays($days)->timestamp;
        $timestampStr = $now->format('Y-m-d H:i:s');

        // Pre-instantiate factory states once to avoid overhead across 1,000,000 iterations
        $nominalFactory  = Telemetry::factory();
        $warningFactory  = Telemetry::factory()->warning();
        $criticalFactory = Telemetry::factory()->critical();

        // Initialize independent, staggered state trackers for each of the 10 satellites
        $satellites = [];
        for ($satNum = 1; $satNum <= $totalSatellites; $satNum++) {
            // Random initial cycle start (-300s to 0s) so satellites don't all start in nominal at t=0
            $initialCycleStart = -random_int(0, 300);
            [$tWarn1, $tCrit, $tWarn2, $cycleEnd] = $this->nextCycleBoundaries($initialCycleStart);

            $satellites[] = [
                'id'         => sprintf('SAT-%04d', $satNum),
                'count'      => 0,
                'nextOffset' => random_int(0, 10), // Staggered initial timestamp offset in seconds
                'tWarn1'     => $tWarn1,
                'tCrit'      => $tCrit,
                'tWarn2'     => $tWarn2,
                'cycleEnd'   => $cycleEnd,
            ];
        }

        $batch = [];
        $batchSize = 5000; // Stays safely under MySQL's 65,535 placeholder limit
        $totalRecords = $totalSatellites * $recordsPerSatellite;

        DB::transaction(function () use (
            &$satellites,
            $totalSatellites,
            $recordsPerSatellite,
            $avgStepSeconds,
            $startTimestamp,
            $timestampStr,
            $nominalFactory,
            $warningFactory,
            $criticalFactory,
            &$batch,
            $batchSize,
            $totalRecords
        ) {
            $insertedCount = 0;

            while ($insertedCount < $totalRecords) {
                // Pick the satellite with the earliest nextOffset so records are intermixed chronologically
                $earliestIdx = null;
                $earliestTime = PHP_INT_MAX;

                for ($idx = 0; $idx < $totalSatellites; $idx++) {
                    if ($satellites[$idx]['count'] < $recordsPerSatellite && $satellites[$idx]['nextOffset'] < $earliestTime) {
                        $earliestTime = $satellites[$idx]['nextOffset'];
                        $earliestIdx = $idx;
                    }
                }

                $sat = &$satellites[$earliestIdx];
                $offsetSeconds = $sat['nextOffset'];

                // Start a new random 2-to-10-minute (120s to 600s) cycle once the previous cycle finishes
                while ($offsetSeconds >= $sat['cycleEnd']) {
                    [$sat['tWarn1'], $sat['tCrit'], $sat['tWarn2'], $sat['cycleEnd']] = $this->nextCycleBoundaries($sat['cycleEnd']);
                }

                if ($offsetSeconds < $sat['tWarn1']) {
                    $factory = $nominalFactory;
                } elseif ($offsetSeconds < $sat['tCrit']) {
                    $factory = $warningFactory;
                } elseif ($offsetSeconds < $sat['tWarn2']) {
                    $factory = $criticalFactory;
                } else {
                    $factory = $warningFactory;
                }

                $attributes = $factory->raw([
                    'satelliteId' => $sat['id'],
                    'recorded_at' => gmdate('Y-m-d H:i:s', $startTimestamp + $offsetSeconds),
                ]);

                $attributes['created_at'] = $timestampStr;
                $attributes['updated_at'] = $timestampStr;

                $batch[] = $attributes;
                $sat['count']++;
                $insertedCount++;

                // Advance to next timestamp in integer seconds with non-uniform jitter (1s to 6s around 3.456s avg)
                $targetNextOffset = (int) round($sat['count'] * $avgStepSeconds) + random_int(-1, 1);
                $sat['nextOffset'] = max($offsetSeconds + 1, $targetNextOffset);

                if (count($batch) >= $batchSize) {
                    Telemetry::insert($batch);
                    $batch = [];

                    if ($insertedCount % 100_000 === 0) {
                        $this->command?->info("Seeded {$insertedCount} / {$totalRecords} records...");
                    }
                }
            }

            if (!empty($batch)) {
                Telemetry::insert($batch);
            }
        });
    }

    /**
     * Generate phase timestamps (in integer seconds) for one full cycle:
     * nominal -> warning -> critical -> warning -> (next nominal)
     * Total cycle duration is randomized between 2 minutes (120s) and 10 minutes (600s).
     *
     * @return array{0: int, 1: int, 2: int, 3: int}
     */
    private function nextCycleBoundaries(int $cycleStartSeconds): array
    {
        $cycleDuration = random_int(120, 600); // 2 to 10 minutes in seconds

        // Randomize phase weights so every stage lasts at least ~15% of the cycle
        $wNominal  = random_int(20, 40);
        $wWarning1 = random_int(15, 25);
        $wCritical = random_int(15, 30);
        $wWarning2 = random_int(15, 25);
        $totalWeight = $wNominal + $wWarning1 + $wCritical + $wWarning2;

        $tWarn1 = $cycleStartSeconds + (int) round($cycleDuration * ($wNominal / $totalWeight));
        $tCrit  = $tWarn1 + (int) round($cycleDuration * ($wWarning1 / $totalWeight));
        $tWarn2 = $tCrit + (int) round($cycleDuration * ($wCritical / $totalWeight));
        $tEnd   = $cycleStartSeconds + $cycleDuration;

        return [$tWarn1, $tCrit, $tWarn2, $tEnd];
    }
}
