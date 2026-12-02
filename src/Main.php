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

use kim\present\lib\command\BaseCommand;
use kim\present\lib\command\completion\CompletionRegistry;
use kim\present\lib\command\config\CommandConfigData;
use kim\present\lib\command\constraint\InGameConstraint;
use kim\present\lib\command\enum\Enum;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\parameter\defaults\EnumParameter;
use kim\present\lib\command\translator\ClosureMessageTranslator;
use kim\present\libmultilingual\traits\MultilingualPluginTrait;
use kim\present\register\resourcepack\ResourcePackRegister;
use kim\present\utils\playsound\FeedbackPreferences;
use kim\present\utils\playsound\FeedbackSounds;
use pocketmine\command\CommandSender;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\resourcepacks\ResourcePackException;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\ObjectSet;
use pocketmine\utils\Process;

use function count;
use function is_bool;
use function phpversion;

final class Main extends PluginBase implements Listener{
    use MultilingualPluginTrait;

    /** Ticks between status tips. The tip stays on screen long enough to look continuous. */
    private const BROADCAST_INTERVAL = 10;
    /** Ticks between world counts (worlds, chunks, entities, tiles), which walk every loaded chunk */
    private const WORLD_STATS_INTERVAL = 40;

    /** Folder of the bundled resource pack in `resources/` */
    public const string RESOURCE_PACK = "pack";

    /** Starts every title of the panel, the resource pack reads it (resources/pack/ui) */
    public const string PANEL_PREFIX = "PKSTATUS:";

    /** Ticks between panels. A panel stays long enough, and the client keeps the text after the title ends. */
    private const int PANEL_INTERVAL = 20;

    /** Ticks that a title of the panel stays, the pack keeps its text for longer */
    private const int PANEL_STAY = 20;

    /** Whether the status is shown in the panel of the resource pack, and not as a tip */
    private bool $panel = false;

    /** The last text that was sent as the panel to the viewers, null to send it again */
    private ?string $lastPanel = null;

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
        $this->saveDefaultConfig();
        if($this->getConfig()->get("display", "panel") === "panel"){
            $this->panel = $this->registerPanel();
        }

        $this->viewers = new ObjectSet();
        $this->getServer()->getPluginManager()->registerEvents($this, $this);
        $this->registerCommand();
        FeedbackPreferences::registerCommand($this);
        $this->getScheduler()->scheduleRepeatingTask(
            new ClosureTask($this->broadcastStatus(...)),
            $this->panel ? self::PANEL_INTERVAL : self::BROADCAST_INTERVAL
        );
    }

    protected function onDisable() : void{
        if($this->panel){
            foreach($this->viewers->toArray() as $player){
                $this->hidePanel($player);
            }
        }
    }

    /**
     * Sends the resource pack that draws the panel to every player, and requires it.
     * Returns false (and the tip is used instead) if the pack could not be registered.
     */
    private function registerPanel() : bool{
        try{
            //Unregistered again when the plugin is disabled
            ResourcePackRegister::bindFromResource($this, self::RESOURCE_PACK, required: true);
            return true;
        }catch(ResourcePackException | \InvalidArgumentException $e){
            $this->getLogger()->error("Unable to register the resource pack, the status is shown as a tip: " . $e->getMessage());
            return false;
        }
    }

    /** Clears the text of the panel from the screen of the player */
    private function hidePanel(Player $player) : void{
        if($player->isOnline()){
            $player->sendTitle(self::PANEL_PREFIX, "", 0, self::PANEL_STAY, 0);
        }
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

        $status = StatusFormatter::format(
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
        );

        if(!$this->panel){
            $server->broadcastTip($status, $recipients);
            return;
        }

        //The text is sent only when it changes, since each title makes the client draw the panel again
        $title = self::PANEL_PREFIX . $status;
        if($title === $this->lastPanel){
            return;
        }
        $this->lastPanel = $title;
        foreach($recipients as $player){
            $player->sendTitle($title, "", 0, self::PANEL_STAY, 0);
        }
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

    private function registerCommand() : void{
        CompletionRegistry::getInstance()->activate($this);

        $command = new BaseCommand(
            "statusview",
            $this,
            new CommandConfigData("statusview", ["name" => "statusview", "permission" => "op"]),
            new ClosureMessageTranslator(function(string $id, array $params, ?CommandSender $sender) : ?string{
                $translated = $this->translate($id, $params, $sender);
                return $translated === $id ? null : $translated; //null falls back to the default message of libcommand
            })
        );
        $command->addConstraint(new InGameConstraint());

        // /statusview [on|off] : toggles when the state is omitted
        $command->addOverload((new Overload($command))
            ->addParameter(new EnumParameter("state", true, new Enum("on|off", ["on" => true, "off" => false])))
            ->setHandler(function(CommandSender $sender, array $args) : bool{
                if($sender instanceof Player){
                    $state = $args["state"] ?? null;
                    $this->setViewer($sender, is_bool($state) ? $state : !$this->isViewer($sender));
                }
                return true;
            })
        );

        $this->getServer()->getCommandMap()->register($this->getName(), $command);
    }

    /** Sets whether the player sees the status, and tells the player on the action bar */
    private function setViewer(Player $player, bool $enable) : void{
        if($enable){
            $this->addViewer($player);
        }else{
            $this->removeViewer($player);
        }
        $player->sendActionBarMessage($this->translate($enable ? "statusviewer.enabled" : "statusviewer.disabled", [], $player));
        ($enable ? FeedbackSounds::toggleOn() : FeedbackSounds::toggleOff())->send($player);
    }

    public function isViewer(Player $player) : bool{
        return $this->viewers->contains($player);
    }

    public function addViewer(Player $player) : void{
        $this->viewers->add($player);
        $this->lastPanel = null; //send the panel to the new viewer as well
    }

    public function removeViewer(Player $player) : void{
        if($this->panel && $this->viewers->contains($player)){
            $this->hidePanel($player);
        }
        $this->viewers->remove($player);
    }
}
