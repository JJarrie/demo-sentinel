<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Redis;

use App\Infrastructure\Redis\RedisAddress;
use PHPUnit\Framework\TestCase;

final class RedisAddressTest extends TestCase
{
    public function testItParsesAListOfAddresses(): void
    {
        $addresses = RedisAddress::listFromString(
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

        RedisAddress::listFromString('   ');
    }

    public function testItRejectsMalformedEntries(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        RedisAddress::listFromString('127.0.0.1');
    }

    public function testItRejectsNonPositivePorts(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        RedisAddress::listFromString('127.0.0.1:0');
    }
}
