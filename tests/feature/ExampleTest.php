<?php

namespace tests\feature;

use tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     *
     * @return void
     */
    public function testBasicExample(): void
    {
        $this->visit('/')->seeStatusCode(200);
    }
}