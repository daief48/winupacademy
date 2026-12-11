<?php

namespace Tests\Unit\Payment;

use App\Services\Payments\Redactor;
use PHPUnit\Framework\TestCase;

class RedactorTest extends TestCase
{
    public function test_secrets_are_redacted_recursively(): void
    {
        $clean = Redactor::clean([
            'trxID' => 'ABC', 'id_token' => 't', 'store_passwd' => 'p', 'app_secret' => 's', 'signature' => 'x',
            'nested' => ['Authorization' => 'bearer', 'amount' => '10'], 'sensitiveData' => 'enc',
        ]);

        $this->assertSame('ABC', $clean['trxID']);
        $this->assertSame('10', $clean['nested']['amount']);
        foreach (['id_token', 'store_passwd', 'app_secret', 'signature', 'sensitiveData'] as $k) {
            $this->assertSame('[redacted]', $clean[$k]);
        }
        $this->assertSame('[redacted]', $clean['nested']['Authorization']);
    }
}
