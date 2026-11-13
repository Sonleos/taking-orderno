<?php

namespace Tests\Unit;

use App\Services\Security\InputSanitizer;
use PHPUnit\Framework\TestCase;

class InputSanitizerTest extends TestCase
{
    private InputSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sanitizer = new InputSanitizer;
    }

    public function test_it_removes_html_tags_and_control_characters(): void
    {
        $result = $this->sanitizer->text("<script>alert('x')</script>\0Hola <b>mundo</b>");

        $this->assertStringNotContainsString('<script>', $result);
        $this->assertStringNotContainsString('<b>', $result);
        $this->assertStringNotContainsString("\0", $result);
        $this->assertStringContainsString('Hola', $result);
    }

    public function test_it_limits_length_with_multibyte_support(): void
    {
        $result = $this->sanitizer->text(str_repeat('ñ', 20), 10);

        $this->assertSame(10, mb_strlen($result));
    }

    public function test_it_keeps_only_valid_phone_characters(): void
    {
        $this->assertSame('+58 412-123.45', $this->sanitizer->phone('+58 412-123.45<script>'));
    }

    public function test_it_masks_phone_numbers(): void
    {
        $this->assertSame('*******4567', $this->sanitizer->maskPhone('0412-1234567'));
    }

    public function test_it_normalizes_single_line_values(): void
    {
        $this->assertSame('Av. Principal 123', $this->sanitizer->singleLine("Av.  Principal\n123"));
    }
}
