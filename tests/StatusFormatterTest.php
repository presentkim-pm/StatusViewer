<?php

declare(strict_types=1);

namespace kim\present\statusviewer\tests;

use kim\present\statusviewer\StatusFormatter;
use PHPUnit\Framework\TestCase;

final class StatusFormatterTest extends TestCase{

    public function testFormat() : void{
        $message = StatusFormatter::format("PocketMine-MP", "5.51.2", "8.4.1", 20.0, 12.5, 14, 256 * 1024 * 1024, 3, 1500, 42, 7);

        self::assertSame(
            "Server: PocketMine-MP_v5.51.2 (PHP 8.4.1)\n" .
            "TPS: 20 (12.5%)\n" .
            "Threads: 14, Memory: 256.00 MB\n" .
            "World(3) Chunk: 1500, Entity: 42, Tile: 7",
            str_replace("Chunk: 1500", "Chunk: 1500", $message)
        );
    }

    public function testMemoryIsRoundedToTwoDecimals() : void{
        $message = StatusFormatter::format("S", "1", "8", 19.99, 100.0, 1, (int) (123.456 * 1024 * 1024), 0, 0, 0, 0);

        self::assertStringContainsString("Memory: 123.46 MB", $message);
        self::assertStringContainsString("TPS: 19.99 (100%)", $message);
    }

    public function testMessageHasFourLines() : void{
        $message = StatusFormatter::format("S", "1", "8", 20.0, 0.0, 1, 0, 0, 0, 0, 0);

        self::assertCount(4, explode("\n", $message));
    }
}
