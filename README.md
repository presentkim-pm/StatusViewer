<!-- PROJECT BADGES -->
<div align="center">

![Version][version-badge]
[![Stars][stars-badge]][stars-url]
[![License][license-badge]][license-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <h3>StatusViewer</h3>
  <p align="center">
    A utility plugin to easily check the status of the server!

[Contact to me][author-discord] · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>


<!-- ABOUT THE PROJECT -->

## About The Project

✔️ Shows the server status as a text panel on the right of your screen, updated once per second when it changes.
<br> ✔️ Each player can turn it on / off for themselves with `/statusview`.

The status message contains:

```
Server: PocketMine-MP_v5.51.2 (PHP 8.4.1)
TPS: 20 (12.5%)
Threads: 14, Memory: 256.00 MB
World(3) Chunk: 1500, Entity: 42, Tile: 7
```

The panel is drawn by a resource pack bundled in the plugin, which is sent to every player and required. The server
sends the status as a title that starts with `PKSTATUS:` (only when the text changes), and the pack hides that title
and keeps drawing its text, so the panel stays when other titles are shown. A title is one channel that the whole
screen shares: a plugin that draws a panel from titles too (such as IdViewer) is replaced by the status title.

### Configuration

| Key       | Default | Description |
|-----------|---------|-------------|
| `display` | `panel` | `panel` draws the panel with the bundled resource pack (it is required for players), `tip` shows the status as a tip, which covers the action bar, and sends no pack |

If the pack cannot be registered, the tip is used.

`/feedbacksound [on|off|volume <0~1>]` is the command of [play-sound-utils](https://github.com/presentkim-pm/play-sound-utils)
that each player uses to turn the feedback sounds off or change their volume.

##

-----

## Installation & Requirements

- **Server**
  - [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` or higher (`plugin.yml` `api: [5.51.0]`),
    which uses BedrockProtocol 64 (Bedrock `1.26.60`).
  - PHP `8.4` or higher.
- **Installation**
  1) Download `StatusViewer.phar` from [GitHub Releases][releases-url]
  2) Move the downloaded `.phar` file to the server's **/plugins/** folder
  3) Restart the server
- **Old versions**
  - The version for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) `5.x` is kept on
    the [`legacy/pmmp-5.44`](https://github.com/presentkim-pm/StatusViewer/tree/legacy/pmmp-5.44) branch.
- **Development**
  - `composer install` then `composer test` runs the PHPUnit tests.

##

-----

## Commands

| Command        | Description                                              | Permission         |
|----------------|----------------------------------------------------------|--------------------|
| `/statusview [on\|off]` | Turn the status viewer on or off for yourself; toggles when `on` / `off` is omitted (in-game only) | `statusview.cmd` (default: op) |

The command is autocompleted in the Bedrock client. Toggling shows the new state on the action bar and plays a click
sound to you.

## Languages

Messages and the command description are shown in each player's own language: English (`eng`) and Korean (`kor`).
Other languages fall back to English. Add a language by adding `resources/locale/<code>.ini`.

The plugin does not use a data folder; who is viewing is not saved across restarts.

##

-----

## License

Distributed under the **LGPL 3.0**. See [LICENSE][license-url] for more information

##

-----

[author-discord]: https://discordapp.com/users/345772340279508993

[version-badge]: https://img.shields.io/github/v/release/presentkim-pm/StatusViewer?display_name=tag&style=for-the-badge&label=VERSION

[stars-badge]: https://img.shields.io/github/stars/presentkim-pm/StatusViewer.svg?style=for-the-badge

[license-badge]: https://img.shields.io/github/license/presentkim-pm/StatusViewer.svg?style=for-the-badge

[stars-url]: https://github.com/presentkim-pm/StatusViewer/stargazers

[releases-url]: https://github.com/presentkim-pm/StatusViewer/releases

[issues-url]: https://github.com/presentkim-pm/StatusViewer/issues

[license-url]: https://github.com/presentkim-pm/StatusViewer/blob/main/LICENSE
