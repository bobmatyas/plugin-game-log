<?php
/**
 * File: class-game-log-post-type.php
 *
 * @package Game_Log
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Game Log Post Type class
 *
 * @package Game_Log
 */
class Game_Log_Post_Type {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'pre_get_posts', array( $this, 'block_public_game_listing_query' ) );
		add_action( 'template_redirect', array( $this, 'disable_public_game_views' ) );
		add_filter( 'wp_sitemaps_post_types', array( $this, 'exclude_game_from_sitemap' ) );
	}

	/**
	 * Register the game post type
	 */
	public function register_post_type(): void {
		$labels = array(
			'name'                  => _x( 'Games', 'Post type general name', 'mode7-game-log' ),
			'singular_name'         => _x( 'Game', 'Post type singular name', 'mode7-game-log' ),
			'menu_name'             => _x( 'Games', 'Admin Menu text', 'mode7-game-log' ),
			'name_admin_bar'        => _x( 'Game', 'Add New on Toolbar', 'mode7-game-log' ),
			'add_new'               => __( 'Add New', 'mode7-game-log' ),
			'add_new_item'          => __( 'Add New Game', 'mode7-game-log' ),
			'new_item'              => __( 'New Game', 'mode7-game-log' ),
			'edit_item'             => __( 'Edit Game', 'mode7-game-log' ),
			'view_item'             => __( 'View Game', 'mode7-game-log' ),
			'all_items'             => __( 'All Games', 'mode7-game-log' ),
			'search_items'          => __( 'Search Games', 'mode7-game-log' ),
			'parent_item_colon'     => __( 'Parent Games:', 'mode7-game-log' ),
			'not_found'             => __( 'No games found.', 'mode7-game-log' ),
			'not_found_in_trash'    => __( 'No games found in Trash.', 'mode7-game-log' ),
			'featured_image'        => _x( 'Game Cover', 'Overrides the "Featured Image" phrase', 'mode7-game-log' ),
			'set_featured_image'    => _x( 'Set game cover', 'Overrides the "Set featured image" phrase', 'mode7-game-log' ),
			'remove_featured_image' => _x( 'Remove game cover', 'Overrides the "Remove featured image" phrase', 'mode7-game-log' ),
			'use_featured_image'    => _x( 'Use as game cover', 'Overrides the "Use as featured image" phrase', 'mode7-game-log' ),
			'archives'              => _x( 'Game archives', 'The post type archive label', 'mode7-game-log' ),
			'insert_into_item'      => _x( 'Insert into game', 'Overrides the "Insert into post"/"Insert into page" phrase', 'mode7-game-log' ),
			'uploaded_to_this_item' => _x( 'Uploaded to this game', 'Overrides the "Uploaded to this post"/"Uploaded to this page" phrase', 'mode7-game-log' ),
			'filter_items_list'     => _x( 'Filter games list', 'Screen reader text for the filter links', 'mode7-game-log' ),
			'items_list_navigation' => _x( 'Games list navigation', 'Screen reader text for the pagination', 'mode7-game-log' ),
			'items_list'            => _x( 'Games list', 'Screen reader text for the items list', 'mode7-game-log' ),
		);

		$args = array(
			'labels'              => $labels,
			'public'              => true,
			// Query Loop only lists viewable post types, so games stay queryable.
			'publicly_queryable'  => true,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => false, // We'll add it to our custom menu.
			'show_in_nav_menus'   => false,
			'query_var'           => true,
			'rewrite'             => false,
			'capability_type'     => 'post',
			'has_archive'         => false,
			'hierarchical'        => false,
			'menu_position'       => null,
			'menu_icon'           => 'dashicons-games',
			'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields', 'tags' ),
			'show_in_rest'        => true,
			'rest_base'           => 'games',
		);

		register_post_type( 'game', $args );
	}

	/**
	 * Prevent the main query from loading games for public listing URLs.
	 *
	 * Feed templates print queried posts even after a 404 status, so the main
	 * query is emptied before those templates run. Query Loop blocks use a
	 * secondary query and are left unchanged.
	 *
	 * @param WP_Query $query Main or secondary query.
	 */
	public function block_public_game_listing_query( WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( ! $this->query_requests_games( $query ) ) {
			return;
		}

		$query->set( 'post__in', array( 0 ) );
		$query->set_404();
		status_header( 404 );
		nocache_headers();
	}

	/**
	 * Block public single-game, archive, and direct listing views.
	 *
	 * Games are displayed through the Game Log page Query Loop, which uses a
	 * secondary query and is unaffected by this main-query check.
	 */
	public function disable_public_game_views(): void {
		if ( is_singular( 'game' ) || is_post_type_archive( 'game' ) || $this->is_public_game_listing() ) {
			global $wp_query;

			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}

	/**
	 * Whether the main query is a public game listing.
	 *
	 * With archives disabled, `/?post_type=game` still queries games and is
	 * not reported as a post type archive.
	 *
	 * @return bool True when the main query is listing games.
	 */
	private function is_public_game_listing(): bool {
		global $wp_query;

		return $wp_query instanceof WP_Query && $this->query_requests_games( $wp_query );
	}

	/**
	 * Whether a query is requesting game posts.
	 *
	 * @param WP_Query $query Query to inspect.
	 * @return bool True when the query post type includes games.
	 */
	private function query_requests_games( WP_Query $query ): bool {
		$post_type = $query->get( 'post_type' );

		if ( is_array( $post_type ) ) {
			return in_array( 'game', $post_type, true );
		}

		return 'game' === $post_type;
	}

	/**
	 * Keep games out of the XML sitemap.
	 *
	 * @param array $post_types Post types included in the sitemap.
	 * @return array Filtered post types.
	 */
	public function exclude_game_from_sitemap( array $post_types ): array {
		unset( $post_types['game'] );

		return $post_types;
	}
}
