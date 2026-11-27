<?php

/**
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author  PresentKim (debe3721@gmail.com)
 * @link    https://github.com/PresentKim
 * @license https://www.gnu.org/licenses/lgpl-3.0 LGPL-3.0 License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\statusviewer;

use function number_format;

final class StatusFormatter{

    private function __construct(){}

    /**
     * Builds the status message that is shown as a tip.
     */
    public static function format(
        string $serverName,
        string $apiVersion,
        string $phpVersion,
        float $tps,
        float $tickUsage,
        int $threadCount,
        int $memoryBytes,
        int $worldCount,
        int $chunkCount,
        int $entityCount,
        int $tileCount
    ) : string{
        $totalMemory = number_format($memoryBytes / 1024 / 1024, 2);

        return
            "Server: {$serverName}_v$apiVersion (PHP $phpVersion)\n" .
            "TPS: $tps ($tickUsage%)\n" .
            "Threads: $threadCount, Memory: $totalMemory MB\n" .
            "World($worldCount) Chunk: $chunkCount, Entity: $entityCount, Tile: $tileCount";
    }
}
