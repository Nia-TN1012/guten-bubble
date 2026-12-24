> IMPORTANT NOTICE
> 
> Version 1.0.0 and later require **WordPress 6.6 or later** and **PHP 7.4 or later**.
> Please make sure your environment meets these requirements before updating.
> 

# Guten-bubble

Guten-bubble can create a speech bubble display like a chat conversation.

## Features
* It's easy to create speech bubble using Guten-bubble block for the block editor in WordPress 6.6 or later.
* Pick from 24 color themes for speech bubble.
* You can use it as an icon image by importing image files from WordPress's media library. Let's make interesting articles by using icon image on hand!

## How to use in block editor

1. Add a Guten-bubble block where you want to add a speech bubble.
2. Enter serif in the balloon in the block ( the part where 'Enter serif here ...' placeholder is displayed ), select character icon and set the balloon in the inspector.

![Screeenshot-1](https://raw.githubusercontent.com/Nia-TN1012/guten-bubble/main/guten-bubble/screenshot-1.png)

### To use the icon image on hand

Open Guten-bubble settings page in the setting menu of the admin page.
Press the 'Select from media library' button to select the icon image you want to use from the media library (if you have not uploaded it yet, upload it here) and press the 'Import' button to import.
( Or upload the icon image files to the character icon folder ( `/wp-content/uploads/guten-bubble/img` by default, created on plugin install ) using FTP software etc. )

![Screeenshot-2](https://raw.githubusercontent.com/Nia-TN1012/guten-bubble/main/guten-bubble/screenshot-2.png)

The imported icon images can be selected in the "Imported icons" group of the "Character icon (preset)" drop-down box in the Inspector of "Guten-bubble" block.
In the settings page, you can set the label displayed in the drop-down box (also when importing), change the order by dragging the icons (or using the arrow buttons), and delete the imported icon images (also several at once).
You can also choose whether each imported icon image is shown in the drop-down box (also when importing). The icon images that are not shown can still be used with "custom" described below.

Alternatively, select "custom" from the "Character icon (preset)" drop-down box
and enter the file name of the icon image ( relative path from the character icon folder ) in the "Character icon (custom)" input box,
that Icon image can be used.

The character icon folder is the `guten-bubble/img` folder in the base folder, and its URL is that folder in the base URL.
You can change the base folder and base URL in the "Settings" tab of the settings page (if they are empty, the uploads folder of WordPress and its URL are used).
When the URL is changed, the character icons in the existing posts are displayed with the new URL. The images in the previous folder are not moved automatically.

Note: The imported icon images cannot be selected in the "Character icon (preset)" of the legacy block ('Use legacy block' option). Blocks using them are still displayed correctly.

# Installation

1. Upload the plugin files to the `/wp-content/plugins/guten-bubble` directory, or install the plugin through the WordPress plugins menu.
2. Activate the plugin through the WordPress plugins menu.

# Release Note.

* 1.1.1:
  * Tested with WordPress 7.2.
* 1.1.0:
  * Added the base folder and base URL of the character icon folder to the 'Settings' tab of the settings page (by default, the uploads folder of WordPress and its URL). The character icons in the existing posts are displayed with the current URL.
  * Split the settings page into the 'Character icons' and 'Settings' tabs.
  * On a multisite network, only network administrators (super admins) can change the base folder and base URL.
* 1.0.2:
  * Added the option to choose the imported character icon images shown in 'Character icon (preset)' of the block (all of them are shown by default).
  * Added the bulk deletion of the imported character icon images to the settings page.
* 1.0.1:
  * The imported character icon images can be selected in 'Character icon (preset)' of the block.
  * Added the label, order and deletion of the imported character icon images to the settings page.
* 1.0.0:
  * Rewrote the Guten-bubble block with TypeScript and React. Blocks created with earlier versions can be used as they are.
  * Renewed the block settings in the inspector with the standard WordPress components.
  * Supported the iframed block editor (Block API version 3).
  * Added the 'Use legacy block' option to the settings page, to use the block of ver. 0.9.x.
  * Changed the requirements to WordPress 6.6 or later and PHP 7.4 or later.
* 0.9.2: Fixted version number.
* 0.9.1:
  * Upgraded 'Speech bubble text font size' property (Blocks already set as of version 0.8.1 will be migrated after the update).
  * Fixed some CSS.
* 0.8.1: First release

# Development

Requirements: Node.js, Yarn 1.x and Docker (for [wp-env](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/)).

```sh
yarn install
yarn build        # Build TypeScript / SCSS in guten-bubble/src into guten-bubble/dist
yarn env:start    # Start WordPress at http://localhost:8080 (admin / password)
yarn dev          # Rebuild on change (reload the browser to see changes)
yarn test         # Backward compatibility tests of the block
yarn lint
```

| Path | Description |
| --- | --- |
| `guten-bubble/` | The plugin itself (this folder is distributed) |
| `guten-bubble/src/` | TypeScript / SCSS sources (not distributed) |
| `guten-bubble/dist/` | Build output (not committed, distributed) |
| `guten-bubble/legacy/` | JavaScript / CSS of ver. 0.9.x, used when 'Use legacy block' is enabled. Do not edit. |

## Translations

```sh
yarn i18n:update  # Build, generate .pot files and merge them into .po files
# Edit guten-bubble/languages/*.po
yarn i18n:compile # Generate .mo and JSON (for the block script) files
```

`guten-bubble-ja-block-guten-bubble.json` is the translation of the legacy block script. Keep it as is.

## Release

```sh
yarn package      # Create guten-bubble.zip
yarn svn:copy     # Copy the plugin to svn/guten-bubble/trunk and the banners/icons to svn/guten-bubble/assets
```

# Legal Disclaimer

The author accept no any responsibility for any obstacles or damages caused by using this Plugin. Please be understanding of this beforehand.

# License

[GPLv2](https://www.gnu.org/licenses/gpl-2.0.html)