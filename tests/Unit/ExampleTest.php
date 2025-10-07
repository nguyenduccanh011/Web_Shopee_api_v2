<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic unit test example.
     */
    public function test_that_true_is_true(): void
    {
        $this->assertTrue(true);
    }

    /**
     * A simple test to check string comparison.
     */
    public function test_string_comparison(): void
    {
        $this->assertEquals('hello', 'hello');
    }
}
