<?php

declare(strict_types=1);

namespace App\Infrastructure\SentinelDemo;

final readonly class SentinelAddress
{
    public function __construct(
        public string $host,
        public int $port,
    ) {
    }

    /**
     * Parses a comma-separated list of "host:port" pairs into addresses.
     *
     * @return list<self>
     */
    public static function listFromString(string $value): array
    {
        $addresses = [];
        foreach (explode(',', $value) as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }
            $separator = strrpos($item, ':');
            if ($separator === false) {
                throw new \InvalidArgumentException(
                    sprintf('Invalid sentinel address "%s": expected "host:port".', $item),
                );
            }
            $host = substr($item, 0, $separator);
            $port = (int) substr($item, $separator + 1);
            if ($host === '' || $port <= 0) {
                throw new \InvalidArgumentException(
                    sprintf('Invalid sentinel address "%s": expected "host:port".', $item),
                );
            }
            $addresses[] = new self($host, $port);
        }

        if ($addresses === []) {
            throw new \InvalidArgumentException('At least one sentinel address must be configured.');
        }

        return $addresses;
    }

    public function asString(): string
    {
        return $this->host.':'.$this->port;
    }
}
