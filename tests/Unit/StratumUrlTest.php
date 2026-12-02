<?php

namespace Tests\Unit;

use App\Rules\StratumUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class StratumUrlTest extends TestCase
{
    #[Test]
    #[DataProvider('cases')]
    public function it_validates_stratum_urls(mixed $value, bool $expectedValid): void
    {
        $failed = false;
        (new StratumUrl)->validate('pool_url', $value, function () use (&$failed) {
            $failed = true;
        });

        $this->assertSame($expectedValid, ! $failed);
    }

    public static function cases(): array
    {
        return [
            ['stratum+tcp://pool.example.com:3333', true],
            ['stratum+ssl://pool.example.com:443', true],
            ['stratum+tcp://10.0.0.1:3333', true],
            ['stratum+tcp://[::1]:3333', true],
            ['stratum+tcp://localhost:3333', true],
            ['stratum+udp://pool.example.com:3333', false],
            ['stratum+tcp://pool.example.com', false],
            ['stratum+tcp://[not-ipv6]:3333', false],
            ['stratum+tcp://pool.example.com:3333/path', false],
            ["stratum+tcp://pool.example.com:3333\0", false],
            [null, false],
            [['stratum+tcp://pool.example.com:3333'], false],
            [12345, false],
        ];
    }
}
