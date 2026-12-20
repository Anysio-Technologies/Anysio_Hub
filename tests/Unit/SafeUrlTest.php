<?php

namespace Tests\Unit;

use App\Support\SafeUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SafeUrlTest extends TestCase
{
    #[DataProvider('urls')]
    public function test_only_absolute_web_addresses_pass(mixed $url, bool $expected): void
    {
        $this->assertSame($expected, SafeUrl::isWeb($url));
    }

    public static function urls(): array
    {
        return [
            'https' => ['https://web.anysio.com/start', true],
            'http' => ['http://localhost:8000/register', true],
            'upper-case scheme' => ['HTTPS://web.anysio.com', true],
            'javascript' => ['javascript:alert(1)', false],
            'data' => ['data:text/html,hi', false],
            'protocol-relative' => ['//evil.test', false],
            'relative path' => ['/register', false],
            'no host' => ['https:///path', false],
            'empty' => ['', false],
            'null' => [null, false],
            'not a string' => [['https://web.anysio.com'], false],
        ];
    }
}
