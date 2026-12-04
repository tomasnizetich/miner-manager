<?php

namespace Tests\Unit;

use App\Rules\StratumUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StratumUrlTest extends TestCase
{
    #[DataProvider('cases')]
    public function test_validation(string $url, bool $valid): void
    {
        $failed = false;
        (new StratumUrl)->validate('pool_url', $url, function () use (&$failed) {
            $failed = true;
        });

        $this->assertSame($valid, ! $failed, $url);
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function cases(): array
    {
        return [
            'tcp' => ['stratum+tcp://btc.pool.example.com:3333', true],
            'ssl' => ['stratum+ssl://btc.pool.example.com:443', true],
            'ipv4 host' => ['stratum+tcp://10.0.0.5:3333', true],
            'uppercase scheme' => ['STRATUM+TCP://pool.example.com:3333', true],
            'http' => ['http://pool.example.com:3333', false],
            'no port' => ['stratum+tcp://pool.example.com', false],
            'port out of range' => ['stratum+tcp://pool.example.com:70000', false],
            'credentials' => ['stratum+tcp://u:p@pool.example.com:3333', false],
            'path' => ['stratum+tcp://pool.example.com:3333/evil', false],
            'newline injection' => ["stratum+tcp://pool.example.com:3333\nX", false],
        ];
    }
}
