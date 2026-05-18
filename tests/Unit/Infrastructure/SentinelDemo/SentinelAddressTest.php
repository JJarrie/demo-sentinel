<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\SentinelDemo;

use App\Infrastructure\SentinelDemo\SentinelAddress;
use PHPUnit\Framework\TestCase;

final class SentinelAddressTest extends TestCase
{
    public function testItParsesAListOfAddresses(): void
    {
        $addresses = SentinelAddress::listFromString(
            '127.0.0.1:26379, 127.0.0.1:26380 ,127.0.0.1:26381',
        );

        self::assertCount(3, $addresses);
        self::assertSame('127.0.0.1', $addresses[0]->host);
        self::assertSame(26379, $addresses[0]->port);
        self::assertSame('127.0.0.1:26381', $addresses[2]->asString());
    }

    public function testItRejectsAnEmptyList(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        SentinelAddress::listFromString('   ');
    }

    public function testItRejectsMalformedEntries(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        SentinelAddress::listFromString('127.0.0.1');
    }

    public function testItRejectsNonPositivePorts(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        SentinelAddress::listFromString('127.0.0.1:0');
    }
}
