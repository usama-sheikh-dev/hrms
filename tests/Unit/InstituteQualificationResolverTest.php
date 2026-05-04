<?php

namespace Tests\Unit;

use App\Services\InstituteQualificationResolver;
use PHPUnit\Framework\TestCase;

/**
 * Pure tier logic without database (VISIT_EVALUATOR_FILTRATION_SPEC §5.3).
 */
class InstituteQualificationResolverTest extends TestCase
{
    public function test_empty_institute_set_returns_tier_two(): void
    {
        $r = new InstituteQualificationResolver;

        $this->assertSame(2, $r->qualificationTier([], [1, 2]));
    }

    public function test_exact_match_returns_tier_zero(): void
    {
        $r = new InstituteQualificationResolver;

        $this->assertSame(0, $r->qualificationTier([10, 20], [20]));
    }
}
