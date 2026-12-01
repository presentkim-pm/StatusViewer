# Changelog

## 1.0.1

### ⚡ Performance
- The status tip was rebuilt every 2 ticks, and each time walked every loaded chunk of every world to count tiles.
  The tip is now sent every 10 ticks, and the world, chunk, entity and tile counts are refreshed every 40 ticks.
- Only the players who turned the viewer on are checked, instead of filtering every online player.

## 1.0.0 (2026-11-27)

The Poggit plugin version for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) 5.x is kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/StatusViewer/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Targets [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` (BedrockProtocol 64,
  Bedrock `1.26.60`) and **PHP 8.4+**.
- Distributed as a phar from GitHub Releases instead of Poggit.

### 🔄 Changes
- `composer.json` added (Composer is only used for development and testing); `plugin.yml` has
  `src-namespace-prefix`, and the sources moved from `src/kim/present/statusviewer/` to `src/`.
- The status message is built by the new `StatusFormatter`, which is covered by PHPUnit tests (with a class load test).
- A `README.md` and this changelog were added.

### 🐛 Fixes
- Players who left the server stayed in the viewer list (the plugin held on to the `Player` objects). They are now
  removed on `PlayerQuitEvent`.
