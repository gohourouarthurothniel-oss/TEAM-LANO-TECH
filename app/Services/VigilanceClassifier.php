<?php

namespace App\Services;

class VigilanceClassifier
{
    /**
     * @param string[] $signs
     * @return array{level: string, rules: string[], advice: string}
     */
    public function classify(array $signs, int $household, string $ageGroup, int $daysSinceOnset): array
    {
        $cfg = config('sentinelle');
        $validSigns = array_values(array_intersect($signs, array_keys($cfg['signs'])));
        $criticalSigns = array_values(array_filter(
            $validSigns,
            fn (string $key) => (bool) ($cfg['signs'][$key]['critical'] ?? false)
        ));

        $highRules = [];
        if (count($criticalSigns) >= 1) {
            $highRules[] = 'Au moins un signe de gravité critique coché';
        }
        if (count($validSigns) >= 2) {
            $highRules[] = '2 signes de gravité ou plus';
        }
        if ($highRules !== []) {
            return $this->buildResult('eleve', $highRules);
        }

        if (count($validSigns) === 1) {
            return $this->buildResult('modere', ['Un signe de gravité non critique']);
        }

        $moderateRules = [];
        if (in_array($ageGroup, $cfg['vulnerable_ages'], true)) {
            $moderateRules[] = 'Personne très jeune ou âgée';
        }
        if ($daysSinceOnset >= (int) $cfg['long_duration_days']) {
            $moderateRules[] = 'Symptômes depuis ' . $cfg['long_duration_days'] . ' jours ou plus';
        }
        if ($household >= (int) $cfg['household_threshold']) {
            $moderateRules[] = $cfg['household_threshold'] . ' personnes ou plus du foyer concernées';
        }
        if ($moderateRules !== []) {
            return $this->buildResult('modere', $moderateRules);
        }

        return $this->buildResult('faible', ['Aucun critère de gravité']);
    }

    private function buildResult(string $level, array $matched): array
    {
        return [
            'level'  => $level,
            'rules'  => $matched,
            'advice' => config("sentinelle.advice.$level"),
        ];
    }
}