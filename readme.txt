=== Mode7 Game Log ===
Contributors: lastsplash
Tags: games, gaming, video games, game tracking, 
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 1.0.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A plugin for tracking video games you've played, are currently playing, or want to play.

== Description ==

Mode7 Game Log is a WordPress plugin designed for gamers who want to track and organize their video game collection. Whether you're a casual gamer or a serious collector, this plugin helps you keep track of games you've played, are currently playing, or want to play in the future.

= Key Features =

* **Custom Post Type**: Games are stored as a custom post type with detailed metadata
* **Game Status Taxonomy**: Organize games by status (Played, Playing, Backlog, Wishlist)
* **IGDB Integration**: Search and import games from the IGDB.com database with detailed information
* **Image Import**: Automatically download and set game cover images as featured images
* **Admin Interface**: Clean, intuitive admin interface following WordPress standards
* **Game Statistics Block**: Display your gaming statistics with a customizable Gutenberg block
* **Default Page Generation**: Automatically creates a beautiful game log page with block patterns

= Game Status Categories =

* **Played**: Games you have completed
* **Playing**: Games you are currently playing
* **Backlog**: Games you own but haven't started
* **Wishlist**: Games you want to play

= External Services =

The plugin integrates with the Internet Game Database (IGDB.com) to provide game data. The API is used to obtain:

* Game cover data
* Release dates, platforms, genres
* Developer and publisher information
* Game summaries and descriptions

To obtain this information, the plugin sends over a user-entered search query (for example, "baseball") and the API sends a list of games matching that search query. No additional data is shared.

IGBD.com is powered by Twitch. To use the API, a free Twitch Developer Account is needed. This is used to [authenticate via Twitch.tv](https://api-docs.igdb.com/#authentication). IGDB.com and Twitch.tv are governed by the following privacy and service terms: [Developer Services Agreement](https://legal.twitch.com/legal/developer-agreement/), [Privacy Notice](https://legal.twitch.com/en/legal/privacy-notice/), and [Terms of Service](https://legal.twitch.com/en/legal/terms-of-service/).

= Requirements =

* WordPress 7.1 or higher
* PHP 8.2 or higher
* IGDB API credentials (free registration required)

== Installation ==

1. Upload the `mode7-game-log` folder to your `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to 'Mode7 Game Log' > 'Settings' to configure your IGDB API credentials
4. Start adding games to your collection!

= IGDB API Setup =

1. Visit [IGDB API](https://api.igdb.com/) to get your API credentials
2. Create a Twitch Developer account and register your application
3. Get your Client ID and Client Secret
4. Enter these credentials in the Game Log settings page

== Frequently Asked Questions ==

= Do I need an IGDB API key? =

Yes, you need to register for a free IGDB API key to search and import games. The plugin uses IGDB's comprehensive database to provide detailed game information and cover images.

= Is there a limit to how many games I can track? =

No, there's no limit to the number of games you can track. The plugin uses WordPress's built-in post system, so it scales with your WordPress installation.

= Can I customize the game status categories? =

The plugin comes with four default status categories (Played, Playing, Backlog, Wishlist), but you can add custom statuses through the WordPress admin taxonomy interface.

= Does the plugin work with themes? =

Yes, the plugin is designed to work with any WordPress theme. It follows WordPress standards and uses blocks and patterns.

= Can I export my game data? =

The plugin stores games as WordPress posts, so you can use any WordPress export tool to backup your game data.

== Screenshots ==

1. Search IGDB and add a game from the Add Game screen.
2. Played and wishlist games on the public Game Log page.
3. Collection stats and currently playing games on the public Game Log page.

== Changelog ==

= 1.0.9 =

* Hide the extra Title label on the mobile admin game list.
* Change the All Games button text from "Add A Game" to "Add Game".
* Add spacing between the search field and Search button on the mobile Add Game page.
* Make Previous and Next pagination buttons the same height as the page numbers.
* Keep pagination on the current game list section instead of jumping to the top of the page.
* Add a WordPress.org Playground preview.
* Add WordPress.org screenshots.

= 1.0.8 =

* Require WordPress 7.1 and PHP 8.2. Tested up to WordPress 7.2.
* Fix Game Status not saving from the block editor sidebar.
* Move rating, release date, and IGDB ID into a Game Details sidebar panel.
* Style game lists, pagination, and stat boxes with the active theme's colors.
* Fix game covers covering titles on small screens.
* Remove the hover lift from stat boxes.
* Use paragraphs instead of headings for stat box counts.
* Keep the Add Game search modal the same size before and after results load.
* Correct the Add Game search instructions.
* Document how to get IGDB API credentials and how to export games to another site.
* Ignore release dates that cannot be parsed.

= 1.0.7 =
* Tested up to WordPress 7.1.

= 1.0.6 =

* Indicate WordPress v7.0 compatibility

= 1.0.5 =

* Fix pagination.
* Move error notice to inside modal.
* Add modal backdrop.
* Add search filter.
* Add direct file access check.
* Refresh admin page when adding game.
* Update mobile and pagination styles.

= 1.0.4 =

* Adjustments for WordPress.org release
* Improved disclosure for API use

= 1.0.0 =

* Initial release

== Support ==

For support, feature requests, or bug reports, please visit the plugin's support forum.

== Privacy Policy ==

This plugin does not collect, store, or transmit any personal data. Game data is stored locally in your WordPress database. The plugin only communicates with IGDB.com to fetch game information when you explicitly search for games.
