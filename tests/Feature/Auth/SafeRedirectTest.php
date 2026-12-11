<?php

namespace Tests\Feature\Auth;

use App\Services\Student\SafeRedirect;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SafeRedirectTest extends TestCase
{
    #[DataProvider('cases')]
    public function test_path(?string $in, ?string $out): void
    {
        $this->assertSame($out, SafeRedirect::path($in));
    }

    public static function cases(): array
    {
        return [
            ['/dashboard', '/dashboard'],
            ['/courses?x=1#a', '/courses?x=1#a'],
            ['//evil.com', null],
            ['/\\evil.com', null],
            ['https://evil.com', null],
            ['javascript:alert(1)', null],
            ['dashboard', null],
            ["/a\r\nSet-Cookie: x=1", null],
            ['/redirect?u=https://evil.com', null],
            ['', null],
            [null, null],
        ];
    }
}
