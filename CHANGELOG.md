# Changelog

## 1.2.0 (2026-12-02)

### ✨ Features
- The status is shown in a text panel on the right of the screen instead of a tip, so that it no longer overlaps the
  action bar feedback. The panel is drawn by a resource pack bundled in the plugin (sent to every player and required)
  from a title that starts with `PKSTATUS:`. The title is sent once per second at most, and only when its text changes;
  the pack keeps drawing the last status, even while another title is shown.
- `display` option in the new `config.yml`: `panel` (default) or `tip`. The tip of 1.1.0 is also used when the resource
  pack cannot be registered.
- `/feedbacksound [on|off|volume <0~1>]` lets each player turn the feedback sounds off or change their volume.
- The syntax error message of libcommand 3.2 is translated (English and Korean).

### 🔄 Changes
- Requires [presentkim/libcommand](https://github.com/presentkim-pm/libcommand) `^3.2`,
  [presentkim/play-sound-utils](https://github.com/presentkim-pm/play-sound-utils) `^4.2` and
  [presentkim/resourcepack-register](https://github.com/presentkim-pm/resourcepack-register) `^2.2`.
- The plugin has a `config.yml`, so its data folder is no longer removed when it is empty.

## 1.1.0 (2026-12-01)

### ✨ Features
- `/statusview [on|off]`: the client autocompletes the command, and `on` / `off` sets the state directly
  (without an argument it still toggles).
- Messages are translated per player (English and Korean, `resources/locale`), including the description of the
  command in the command list and the messages of the command library.
- Toggling shows the new state on the action bar and plays a toggle sound to that player, instead of a chat message.

### 🔄 Changes
- Requires [presentkim/libcommand](https://github.com/presentkim-pm/libcommand) `^3.1`,
  [presentkim/libmultilingual](https://github.com/presentkim-pm/libmultilingual) `^2.1` and
  [presentkim/play-sound-utils](https://github.com/presentkim-pm/play-sound-utils) `^4.1` (bundled and shaded into the phar).
- The command is registered by libcommand instead of `plugin.yml`; its permission stays `statusview.cmd`.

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
