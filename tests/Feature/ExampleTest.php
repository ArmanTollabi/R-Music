<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    // صفحه‌ی اصلی از دیتابیس می‌خواند (تنظیمات و دسته‌ها)، پس جدول‌ها باید ساخته شوند.
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $this->withoutVite();

        $this->get('/')->assertStatus(200);
    }
}
