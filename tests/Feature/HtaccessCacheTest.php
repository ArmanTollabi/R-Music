<?php

namespace Tests\Feature;

use Tests\TestCase;

class HtaccessCacheTest extends TestCase
{
    private function htaccess(): string
    {
        return (string) file_get_contents(public_path('.htaccess'));
    }

    public function test_hashed_build_assets_are_cached_for_a_year_as_immutable(): void
    {
        $this->assertMatchesRegularExpression('/\^\/build\/.*\n\s*Header set Cache-Control "public, max-age=31536000, immutable"/', $this->htaccess());
    }

    public function test_storage_and_other_static_files_have_their_own_cache_rules(): void
    {
        $this->assertStringContainsString('^/storage/', $this->htaccess());
        $this->assertStringContainsString('max-age=2592000', $this->htaccess());
        $this->assertStringContainsString('webp', $this->htaccess());
    }

    public function test_text_responses_are_compressed(): void
    {
        $this->assertStringContainsString('AddOutputFilterByType DEFLATE', $this->htaccess());
    }

    public function test_the_laravel_rewrite_rules_are_intact(): void
    {
        $this->assertStringContainsString('RewriteRule ^ index.php [L]', $this->htaccess());
        $this->assertStringContainsString('Options -MultiViews -Indexes', $this->htaccess());
    }
}
