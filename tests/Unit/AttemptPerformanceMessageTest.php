<?php

namespace Tests\Unit;

use App\Services\AttemptScoringService;
use PHPUnit\Framework\TestCase;

class AttemptPerformanceMessageTest extends TestCase
{
    public function test_it_returns_the_correct_message_at_each_percentage_boundary(): void
    {
        $service = new AttemptScoringService;

        $this->assertSame('Nice work!', $service->performanceMessage(100));
        $this->assertSame('Nice work!', $service->performanceMessage(80));
        $this->assertSame('Good job! Keep improving!', $service->performanceMessage(79.99));
        $this->assertSame('Good job! Keep improving!', $service->performanceMessage(50));
        $this->assertSame('Keep studying and try again!', $service->performanceMessage(49.99));
        $this->assertSame('Keep studying and try again!', $service->performanceMessage(0));
    }
}
