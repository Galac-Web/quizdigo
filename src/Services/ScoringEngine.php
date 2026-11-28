<?php
declare(strict_types=1);

namespace Evasystem\Services;

/**
 * Oglinda PHP a Templates/admin/dist/js/src/ScoringEngine.js – folosită de server
 * (joc live / asincron / rapoarte), ca punctajul să nu poată fi trimis din browser.
 * Orice schimbare de formulă se face în AMBELE fișiere.
 */
final class ScoringEngine
{
    public const MODES = [
        'points_100' => ['label' => '100 puncte', 'base' => 100, 'multiplier' => 1],
        'points_200' => ['label' => '200 puncte', 'base' => 200, 'multiplier' => 1],
        'double'     => ['label' => 'Punctaj dublu', 'base' => 100, 'multiplier' => 2],
        'none'       => ['label' => 'Fără punctaj', 'base' => 0, 'multiplier' => 0],
    ];

    public static function resolveMode(array $scoring): string
    {
        $mode = (string)($scoring['mode'] ?? '');
        if (isset(self::MODES[$mode])) {
            return $mode;
        }
        if (!empty($scoring['noPoints']) || (isset($scoring['basePoints']) && (int)$scoring['basePoints'] === 0)) {
            return 'none';
        }
        if (!empty($scoring['doubleStandard'])) {
            return 'double';
        }
        if ((int)($scoring['basePoints'] ?? 0) === 200) {
            return 'points_200';
        }
        return 'points_100';
    }

    /**
     * @return array{points:int,base:int,timePoints:int,speedBonus:int,penalty:int,multiplier:int,modeId:string}
     */
    public static function compute(bool $correct, float $secondsElapsed, int $timeLimitSeconds, array $scoring = [], bool $answered = true): array
    {
        $modeId = self::resolveMode($scoring);
        $mode = self::MODES[$modeId];
        $base = (int)$mode['base'];
        $multiplier = (int)$mode['multiplier'];
        $limit = max(1, $timeLimitSeconds);
        $elapsed = max(0.0, min((float)$limit, $secondsElapsed));

        $result = ['points' => 0, 'base' => $base, 'timePoints' => 0, 'speedBonus' => 0, 'penalty' => 0, 'multiplier' => $multiplier, 'modeId' => $modeId];

        if ($multiplier === 0 || !$answered) {
            return $result;
        }

        if ($correct) {
            $timePoints = $elapsed <= 1 ? $base : (int)round($base * (1 - $elapsed / $limit));
            $result['timePoints'] = max(0, $timePoints);

            $bonus = $scoring['speedBonus'] ?? [];
            $bonusEnabled = !isset($bonus['enabled']) || $bonus['enabled'] !== false;
            if ($bonusEnabled && $elapsed <= (float)($bonus['withinSeconds'] ?? 10)) {
                $result['speedBonus'] = (int)round($base * (float)($bonus['percent'] ?? 50) / 100);
            }

            $result['points'] = ($result['timePoints'] + $result['speedBonus']) * $multiplier;
            return $result;
        }

        $penalty = $scoring['wrongAnswerPenalty'] ?? [];
        if (!empty($penalty['enabled'])) {
            $penaltyBase = (($penalty['mode'] ?? '') === 'half') ? (int)round($base / 2) : $base;
            $result['penalty'] = $penaltyBase * $multiplier;
            $result['points'] = -$result['penalty'];
        }

        return $result;
    }
}
