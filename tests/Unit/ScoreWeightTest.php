<?php

namespace Tests\Unit;

use App\Models\ScoreWeight;
use PHPUnit\Framework\TestCase;

/**
 * 成绩计算规则的单元测试（纯内存对象，不依赖数据库）。
 */
class ScoreWeightTest extends TestCase
{
    private function weight(float $u, float $m, float $l, float $f): ScoreWeight
    {
        return new ScoreWeight(['usual' => $u, 'midterm' => $m, 'lab' => $l, 'final' => $f]);
    }

    public function test_default_weight_calculates_total(): void
    {
        // 20/20/20/40：90*0.2 + 90*0.2 + 90*0.2 + 80*0.4 = 86
        $total = $this->weight(0.2, 0.2, 0.2, 0.4)->total(90, 90, 90, 80);

        $this->assertSame(86.0, $total);
    }

    public function test_equal_weight_averages_scores(): void
    {
        $total = $this->weight(0.25, 0.25, 0.25, 0.25)->total(90, 80, 70, 60);

        $this->assertSame(75.0, $total);
    }

    public function test_total_is_rounded_to_two_decimals(): void
    {
        // 91.1*0.3 + 92.2*0.3 + 93.3*0.2 + 94.4*0.2 = 92.53
        $total = $this->weight(0.3, 0.3, 0.2, 0.2)->total(91.1, 92.2, 93.3, 94.4);

        $this->assertEqualsWithDelta(92.53, $total, 0.0001);
        $this->assertSame(92.53, $total);
    }

    public function test_zero_weight_component_is_ignored(): void
    {
        // 实验成绩权重为 0 时，实验分不影响总评
        $weight = $this->weight(0.4, 0.3, 0.0, 0.3);

        // 90*0.4 + 80*0.3 + 70*0.3 = 81
        $this->assertSame(81.0, $weight->total(90, 80, 0, 70));
        $this->assertSame(81.0, $weight->total(90, 80, 100, 70));
    }

    public function test_missing_any_score_returns_null(): void
    {
        $weight = $this->weight(0.2, 0.2, 0.2, 0.4);

        $this->assertNull($weight->total(null, 90, 90, 90));
        $this->assertNull($weight->total(90, null, 90, 90));
        $this->assertNull($weight->total(90, 90, null, 90));
        $this->assertNull($weight->total(90, 90, 90, null));
        $this->assertNull($weight->total(null, null, null, null));
    }

    public function test_zero_scores_are_not_treated_as_missing(): void
    {
        $total = $this->weight(0.25, 0.25, 0.25, 0.25)->total(0, 0, 0, 0);

        $this->assertSame(0.0, $total);
    }

    public function test_min_and_max_scores(): void
    {
        $weight = $this->weight(0.25, 0.25, 0.25, 0.25);

        $this->assertSame(100.0, $weight->total(100, 100, 100, 100));
        $this->assertSame(0.0, $weight->total(0, 0, 0, 0));
    }

    public function test_is_balanced(): void
    {
        $this->assertTrue($this->weight(0.2, 0.2, 0.2, 0.4)->isBalanced());
        $this->assertTrue($this->weight(0.25, 0.25, 0.25, 0.25)->isBalanced());
        $this->assertTrue($this->weight(0.33, 0.34, 0.16, 0.17)->isBalanced());

        $this->assertFalse($this->weight(0.3, 0.3, 0.3, 0.3)->isBalanced());
        $this->assertFalse($this->weight(0.1, 0.2, 0.3, 0.35)->isBalanced());
        $this->assertFalse($this->weight(0.0, 0.0, 0.0, 0.0)->isBalanced());
    }
}
