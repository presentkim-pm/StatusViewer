<?php

declare(strict_types=1);

namespace kim\present\statusviewer\tests;

use kim\present\statusviewer\Main;
use PHPUnit\Framework\TestCase;

final class ResourcePackTest extends TestCase{

    private string $pack;

    protected function setUp() : void{
        $this->pack = dirname(__DIR__) . '/resources/pack/';
    }

    /** @return array<string, mixed> */
    private function json(string $file) : array{
        $decoded = json_decode((string) file_get_contents($this->pack . $file), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        return $decoded;
    }

    /** @return int[] */
    private static function pluginVersion() : array{
        preg_match('/^version:\s*(\d+)\.(\d+)\.(\d+)\s*$/m', (string) file_get_contents(dirname(__DIR__) . '/plugin.yml'), $m);
        return [(int) $m[1], (int) $m[2], (int) $m[3]];
    }

    public function testManifest() : void{
        $manifest = $this->json('manifest.json');
        self::assertSame(2, $manifest['format_version']);
        $uuid = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';
        self::assertMatchesRegularExpression($uuid, $manifest['header']['uuid']);
        self::assertMatchesRegularExpression($uuid, $manifest['modules'][0]['uuid']);
        self::assertNotSame($manifest['header']['uuid'], $manifest['modules'][0]['uuid']);
        self::assertSame('resources', $manifest['modules'][0]['type']);

        //the pack version follows the plugin version
        self::assertSame(self::pluginVersion(), $manifest['header']['version']);
        self::assertSame(self::pluginVersion(), $manifest['modules'][0]['version']);
    }

    public function testUiFilesParse() : void{
        foreach(['ui/_ui_defs.json', 'ui/hud_screen.json', 'ui/pkstatus.json'] as $file){
            self::assertNotEmpty($this->json($file), $file);
        }
        self::assertSame(['ui/pkstatus.json'], $this->json('ui/_ui_defs.json')['ui_defs']);
    }

    public function testThePackReadsThePrefixOfThePlugin() : void{
        $prefix = Main::PANEL_PREFIX;

        $hud = (string) file_get_contents($this->pack . 'ui/hud_screen.json');
        self::assertStringContainsString("'%." . strlen($prefix) . "s'", $hud);
        self::assertStringContainsString("'$prefix'", $hud);

        $panel = $this->json('ui/pkstatus.json');
        self::assertSame($prefix, $panel['view']['$update_string']);
    }
}
