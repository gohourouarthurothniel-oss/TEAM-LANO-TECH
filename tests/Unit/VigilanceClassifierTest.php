<?php

namespace Tests\Unit;

use App\Services\VigilanceClassifier;
use Tests\TestCase;

class VigilanceClassifierTest extends TestCase
{
    public function test_a_critical_sign_triggers_high_vigilance(): void
    {
        $result = app(VigilanceClassifier::class)->classify(['resp'], 1, '15-49', 0);

        $this->assertSame('eleve', $result['level']);
    }

    public function test_a_single_non_critical_sign_triggers_moderate_vigilance(): void
    {
        $result = app(VigilanceClassifier::class)->classify(['deshydrat'], 1, '15-49', 0);

        $this->assertSame('modere', $result['level']);
    }

    public function test_no_sign_and_no_risk_factor_is_low(): void
    {
        $result = app(VigilanceClassifier::class)->classify([], 1, '15-49', 0);

        $this->assertSame('faible', $result['level']);
    }

    public function test_vulnerable_age_triggers_moderate_vigilance(): void
    {
        $result = app(VigilanceClassifier::class)->classify([], 1, '65+', 0);

        $this->assertSame('modere', $result['level']);
    }
}
