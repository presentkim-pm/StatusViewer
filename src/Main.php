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

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\ObjectSet;
use pocketmine\utils\Process;
use pocketmine\utils\TextFormat;

use function count;
use function is_dir;
use function phpversion;
use function rmdir;
use function scandir;

final class Main extends PluginBase implements Listener{
    /** Ticks between status tips. The tip stays on screen long enough to look continuous. */
    private const BROADCAST_INTERVAL = 10;
    /** Ticks between world counts (worlds, chunks, entities, tiles), which walk every loaded chunk */
    private const WORLD_STATS_INTERVAL = 40;

    /** @phpstan-var ObjectSet<Player> */
    private ObjectSet $viewers;

    /**
     * Cached result of collectWorldStats()
     *
     * @var int[]|null
     * @phpstan-var array{int, int, int, int}|null
     */
    private ?array $worldStats = null;
    private int $worldStatsTick = 0;

    protected function onEnable() : void{
        /**
         * This is a plugin that does not use data folders.
         * Delete the unnecessary data folder of this plugin for users.
         */
        $dataFolder = $this->getDataFolder();
        if(is_dir($dataFolder) && count(scandir($dataFolder)) <= 2){
            rmdir($dataFolder);
        }

        $this->viewers = new ObjectSet();
        $this->getServer()->getPluginManager()->registerEvents($this, $this);
        $this->getScheduler()->scheduleRepeatingTask(new ClosureTask($this->broadcastStatus(...)), self::BROADCAST_INTERVAL);
    }

    private function broadcastStatus() : void{
        $recipients = $this->viewers->toArray();
        if(count($recipients) === 0){
            return;
        }

        $server = $this->getServer();
        $currentTick = $server->getTick();
        if($this->worldStats === null || $currentTick - $this->worldStatsTick >= self::WORLD_STATS_INTERVAL){
            $this->worldStats = $this->collectWorldStats();
            $this->worldStatsTick = $currentTick;
        }
        [$worldCount, $chunkCount, $entityCount, $tileCount] = $this->worldStats;

        $server->broadcastTip(StatusFormatter::format(
            $server->getName(),
            $server->getApiVersion(),
            phpversion(),
            $server->getTicksPerSecond(),
            $server->getTickUsage(),
            Process::getThreadCount(),
            Process::getMemoryUsage(),
            $worldCount,
            $chunkCount,
            $entityCount,
            $tileCount
        ), $recipients);
    }

    /**
     * Counts worlds, loaded chunks, entities and tiles.
     * It walks every loaded chunk, so it runs less often than the tip is sent.
     *
     * @return int[]
     * @phpstan-return array{int, int, int, int}
     */
    private function collectWorldStats() : array{
        $worldCount = 0;
        $chunkCount = 0;
        $entityCount = 0;
        $tileCount = 0;
        foreach($this->getServer()->getWorldManager()->getWorlds() as $world){
            ++$worldCount;
            $entityCount += count($world->getEntities());
            foreach($world->getLoadedChunks() as $chunk){
                ++$chunkCount;
                $tileCount += count($chunk->getTiles());
            }
        }
        return [$worldCount, $chunkCount, $entityCount, $tileCount];
    }

    /** @priority MONITOR */
    public function onPlayerQuit(PlayerQuitEvent $event) : void{
        //Do not keep the player object after leaving
        $this->removeViewer($event->getPlayer());
    }

    /** @param string[] $args */
    public function onCommand(CommandSender $sender, Command $command, string $label, array $args) : bool{
        if(!$sender instanceof Player){
            $sender->sendMessage(TextFormat::RED . "It can only be used in-game");
            return true;
        }

        if($this->isViewer($sender)){
            $this->removeViewer($sender);
            $sender->sendMessage(TextFormat::AQUA . "[StatusViewer] Disable status viewer");
        }else{
            $this->addViewer($sender);
            $sender->sendMessage(TextFormat::AQUA . "[StatusViewer] Enable status viewer");
        }
        return true;
    }

    public function isViewer(Player $player) : bool{
        return $this->viewers->contains($player);
    }

    public function addViewer(Player $player) : void{
        $this->viewers->add($player);
    }

    public function removeViewer(Player $player) : void{
        $this->viewers->remove($player);
    }
}
