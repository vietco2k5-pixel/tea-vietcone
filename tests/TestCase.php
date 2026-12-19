<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // SPA gọi API từ cùng tên miền: Sanctum chỉ bật phiên khi có Referer/Origin hợp lệ.
        $this->withHeaders(['Referer' => 'http://localhost', 'Origin' => 'http://localhost']);
    }
}
