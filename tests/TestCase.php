<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Halaman React memakai @vite; saat test tidak perlu menjalankan "npm run build"
        $this->withoutVite();
    }
}
