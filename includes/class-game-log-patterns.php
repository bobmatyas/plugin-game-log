<?php
/**
 * File: class-game-log-patterns.php
 *
 * @package Game_Log
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Game Log Patterns class
 *
 * @package Game_Log
 */
class Game_Log_Patterns {

	/**
	 * Resolved anchors for game Query blocks, keyed by query ID.
	 *
	 * Pagination renders before its parent Query block, so the parent anchor
	 * is recorded from block data before inner blocks are rendered.
	 *
	 * @var array<int, string>
	 */
	private array $query_anchors = array();

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_patterns' ) );
		add_action( 'init', array( $this, 'register_pattern_category' ) );
		add_filter( 'render_block_data', array( $this, 'remember_game_query_anchor' ) );
		add_filter( 'render_block', array( $this, 'add_game_query_anchor' ), 10, 2 );
		add_filter( 'render_block', array( $this, 'add_pagination_anchor' ), 10, 3 );
	}

	/**
	 * Remember the anchor a game Query block will use.
	 *
	 * @param array $parsed_block Parsed block data.
	 * @return array Unmodified block data.
	 */
	public function remember_game_query_anchor( array $parsed_block ): array {
		if ( 'core/query' !== ( $parsed_block['blockName'] ?? '' ) ) {
			return $parsed_block;
		}

		$attrs    = $parsed_block['attrs'] ?? array();
		$query_id = isset( $attrs['queryId'] ) ? absint( $attrs['queryId'] ) : 0;
		$anchor   = $this->get_query_anchor( $attrs );

		if ( $query_id && '' !== $anchor ) {
			$this->query_anchors[ $query_id ] = $anchor;
		}

		return $parsed_block;
	}

	/**
	 * Register pattern category
	 */
	public function register_pattern_category(): void {
		register_block_pattern_category(
			'gamelog',
			array(
				'label' => __( '🎮 Mode7 Game Log', 'mode7-game-log' ),
			)
		);
	}

	/**
	 * Register all patterns
	 */
	public function register_patterns(): void {
		// Ensure terms exist before registering patterns.
		$taxonomy = new Game_Log_Taxonomy();
		$taxonomy->create_default_terms();

		// Register patterns dynamically with correct term IDs.
		$this->register_wishlist_pattern();
		$this->register_played_pattern();
		$this->register_playing_pattern();
		$this->register_backlog_pattern();
	}

	/**
	 * Get term ID by slug
	 */
	private function get_term_id_by_slug( string $slug ): ?int {
		$term = get_term_by( 'slug', $slug, 'game_status' );
		return $term ? $term->term_id : null;
	}

	/**
	 * Add a stable HTML anchor to game Query blocks.
	 *
	 * Existing pages store Query markup without anchors, so the ID is applied
	 * at render time instead of requiring the page to be regenerated.
	 *
	 * @param string $block_content Rendered block HTML.
	 * @param array  $block         Parsed block data.
	 * @return string Block HTML with an anchor ID when applicable.
	 */
	public function add_game_query_anchor( string $block_content, array $block ): string {
		if ( 'core/query' !== ( $block['blockName'] ?? '' ) || '' === $block_content ) {
			return $block_content;
		}

		$anchor = $this->get_query_anchor( $block['attrs'] ?? array() );
		if ( '' === $anchor ) {
			return $block_content;
		}

		$processor = new WP_HTML_Tag_Processor( $block_content );
		if ( $processor->next_tag() ) {
			$processor->set_attribute( 'id', $anchor );
			return $processor->get_updated_html();
		}

		return $block_content;
	}

	/**
	 * Point Query pagination links at the parent game list anchor.
	 *
	 * @param string        $block_content Rendered block HTML.
	 * @param array         $block         Parsed block data.
	 * @param WP_Block|null $instance      Block instance with query context.
	 * @return string Block HTML with fragment identifiers on pagination links.
	 */
	public function add_pagination_anchor( string $block_content, array $block, $instance = null ): string {
		$pagination_blocks = array(
			'core/query-pagination-previous',
			'core/query-pagination-next',
			'core/query-pagination-numbers',
		);

		if ( ! in_array( $block['blockName'] ?? '', $pagination_blocks, true ) || '' === $block_content ) {
			return $block_content;
		}

		if ( ! $instance instanceof WP_Block ) {
			return $block_content;
		}

		$query_id = absint( $instance->context['queryId'] ?? 0 );
		$anchor   = $this->query_anchors[ $query_id ] ?? $this->get_query_anchor(
			array(
				'queryId' => $query_id,
				'query'   => $instance->context['query'] ?? array(),
			)
		);

		if ( '' === $anchor ) {
			return $block_content;
		}

		$processor = new WP_HTML_Tag_Processor( $block_content );
		while ( $processor->next_tag( 'a' ) ) {
			$href = $processor->get_attribute( 'href' );
			if ( ! is_string( $href ) || '' === $href ) {
				continue;
			}

			$processor->set_attribute( 'href', $this->append_anchor_to_url( $href, $anchor ) );
		}

		return $processor->get_updated_html();
	}

	/**
	 * Build a stable anchor for a game Query block.
	 *
	 * @param array $attrs Query block attributes or pagination context values.
	 * @return string Anchor ID, or an empty string when the query is not a game list.
	 */
	private function get_query_anchor( array $attrs ): string {
		$query = $attrs['query'] ?? array();
		if ( ! is_array( $query ) ) {
			return '';
		}

		$post_type  = $query['postType'] ?? '';
		$class_name = $attrs['className'] ?? '';
		$is_game_query = ( 'game' === $post_type ) || ( is_string( $class_name ) && str_contains( $class_name, 'game__log__container' ) );

		if ( ! $is_game_query ) {
			return '';
		}

		$configured_anchor = $attrs['anchor'] ?? '';
		if ( is_string( $configured_anchor ) && '' !== $configured_anchor ) {
			return $configured_anchor;
		}

		$query_id = isset( $attrs['queryId'] ) ? absint( $attrs['queryId'] ) : 0;
		$slug     = $this->get_status_slug_from_query( $query );

		if ( '' !== $slug && $query_id ) {
			return sanitize_html_class( 'game-log-' . $slug . '-' . $query_id );
		}

		if ( '' !== $slug ) {
			return sanitize_html_class( 'game-log-' . $slug );
		}

		if ( $query_id ) {
			return 'game-log-query-' . $query_id;
		}

		return '';
	}

	/**
	 * Resolve a game status slug from Query block taxQuery data.
	 *
	 * @param array $query Query block query attributes.
	 * @return string Status slug, or an empty string.
	 */
	private function get_status_slug_from_query( array $query ): string {
		$tax_query = $query['taxQuery'] ?? array();
		if ( ! is_array( $tax_query ) || empty( $tax_query ) ) {
			return '';
		}

		$terms = array();
		if ( isset( $tax_query['game_status'] ) ) {
			$terms = (array) $tax_query['game_status'];
		} else {
			foreach ( $tax_query as $clause ) {
				if ( is_array( $clause ) && ( $clause['taxonomy'] ?? '' ) === 'game_status' && isset( $clause['terms'] ) ) {
					$terms = (array) $clause['terms'];
					break;
				}
			}
		}

		if ( empty( $terms ) ) {
			return '';
		}

		$term_value = reset( $terms );
		if ( is_numeric( $term_value ) ) {
			$term = get_term( (int) $term_value, 'game_status' );
			return ( $term && ! is_wp_error( $term ) ) ? $term->slug : '';
		}

		return is_string( $term_value ) ? sanitize_title( $term_value ) : '';
	}

	/**
	 * Append a fragment identifier to a pagination URL.
	 *
	 * @param string $url    Pagination URL.
	 * @param string $anchor Anchor ID without the hash prefix.
	 * @return string URL with the fragment appended.
	 */
	private function append_anchor_to_url( string $url, string $anchor ): string {
		$url = strtok( $url, '#' );
		if ( false === $url ) {
			$url = '';
		}

		// set_attribute() escapes href values, so keep this URL unescaped.
		return $url . '#' . $anchor;
	}

	/**
	 * Register wishlist pattern
	 */
	private function register_wishlist_pattern(): void {
		$term_id = $this->get_term_id_by_slug( 'wishlist' );
		if ( ! $term_id ) {
			return;
		}

		register_block_pattern(
			'gamelog/game-log-query-wishlist',
			array(
				'title'       => __( '🎮 Mode7 Game Log: Wishlist', 'mode7-game-log' ),
				'description' => __( 'Displays a list of games in your wishlist.', 'mode7-game-log' ),
				'categories'  => array( 'gamelog' ),
				'content'     => '
					<!-- wp:query {"queryId":7,"query":{"perPage":10,"pages":0,"offset":0,"postType":"game","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false,"taxQuery":{"game_status":[' . $term_id . ']},"parents":[],"format":[]},"className":"game__log__container","anchor":"game-log-wishlist-7"} -->
					<div id="game-log-wishlist-7" class="wp-block-query game__log__container">
						<!-- wp:post-template {"className":"game__log__container__game"} -->
							<!-- wp:post-featured-image /-->
							<!-- wp:post-title /-->
						<!-- /wp:post-template -->

						<!-- wp:query-pagination -->
							<!-- wp:query-pagination-previous /-->
							<!-- wp:query-pagination-numbers /-->
							<!-- wp:query-pagination-next /-->
						<!-- /wp:query-pagination -->

						<!-- wp:query-no-results -->
							<!-- wp:paragraph {"placeholder":"Add text or blocks that will display when a query returns no results."} -->
								<p>No wishlist games found.</p>
							<!-- /wp:paragraph -->
						<!-- /wp:query-no-results -->
					</div>
					<!-- /wp:query -->
				',
			)
		);
	}

	/**
	 * Register played pattern
	 */
	private function register_played_pattern(): void {
		$term_id = $this->get_term_id_by_slug( 'played' );
		if ( ! $term_id ) {
			return;
		}

		register_block_pattern(
			'gamelog/game-log-query-played',
			array(
				'title'       => __( '🎮 Mode7 Game Log: Played', 'mode7-game-log' ),
				'description' => __( 'Displays a list of played games.', 'mode7-game-log' ),
				'categories'  => array( 'gamelog' ),
				'content'     => '
					<!-- wp:query {"queryId":9,"query":{"perPage":10,"pages":0,"offset":0,"postType":"game","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false,"taxQuery":{"game_status":[' . $term_id . ']},"parents":[],"format":[]},"className":"game__log__container","anchor":"game-log-played-9"} -->
					<div id="game-log-played-9" class="wp-block-query game__log__container">
						<!-- wp:post-template {"className":"game__log__container__game"} -->
							<!-- wp:post-featured-image /-->
							<!-- wp:post-title /-->
						<!-- /wp:post-template -->

						<!-- wp:query-pagination -->
							<!-- wp:query-pagination-previous /-->
							<!-- wp:query-pagination-numbers /-->
							<!-- wp:query-pagination-next /-->
						<!-- /wp:query-pagination -->

						<!-- wp:query-no-results -->
							<!-- wp:paragraph {"placeholder":"Add text or blocks that will display when a query returns no results."} -->
								<p>No played games found.</p>
							<!-- /wp:paragraph -->
						<!-- /wp:query-no-results -->
					</div>
					<!-- /wp:query -->
				',
			)
		);
	}

	/**
	 * Register playing pattern
	 */
	private function register_playing_pattern(): void {
		$term_id = $this->get_term_id_by_slug( 'playing' );
		if ( ! $term_id ) {
			return;
		}

		register_block_pattern(
			'gamelog/game-log-query-playing',
			array(
				'title'       => __( '🎮 Mode7 Game Log: Playing', 'mode7-game-log' ),
				'description' => __( 'Displays a list of currently playing games.', 'mode7-game-log' ),
				'categories'  => array( 'gamelog' ),
				'content'     => '
					<!-- wp:query {"queryId":6,"query":{"perPage":10,"pages":0,"offset":0,"postType":"game","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false,"taxQuery":{"game_status":[' . $term_id . ']},"parents":[],"format":[]},"className":"game__log__container","anchor":"game-log-playing-6"} -->
					<div id="game-log-playing-6" class="wp-block-query game__log__container">
						<!-- wp:post-template {"className":"game__log__container__game"} -->
							<!-- wp:post-featured-image /-->
							<!-- wp:post-title /-->
						<!-- /wp:post-template -->

						<!-- wp:query-pagination -->
							<!-- wp:query-pagination-previous /-->
							<!-- wp:query-pagination-numbers /-->
							<!-- wp:query-pagination-next /-->
						<!-- /wp:query-pagination -->

						<!-- wp:query-no-results -->
							<!-- wp:paragraph {"placeholder":"Add text or blocks that will display when a query returns no results."} -->
								<p>No playing games found.</p>
							<!-- /wp:paragraph -->
						<!-- /wp:query-no-results -->
					</div>
					<!-- /wp:query -->
				',
			)
		);
	}

	/**
	 * Register backlog pattern
	 */
	private function register_backlog_pattern(): void {
		$term_id = $this->get_term_id_by_slug( 'backlog' );
		if ( ! $term_id ) {
			return;
		}

		register_block_pattern(
			'gamelog/game-log-query-backlog',
			array(
				'title'       => __( '🎮 Mode7 Game Log: Backlog', 'mode7-game-log' ),
				'description' => __( 'Displays a list of games in your backlog.', 'mode7-game-log' ),
				'categories'  => array( 'gamelog' ),
				'content'     => '
					<!-- wp:query {"queryId":8,"query":{"perPage":10,"pages":0,"offset":0,"postType":"game","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false,"taxQuery":{"game_status":[' . $term_id . ']},"parents":[],"format":[]},"className":"game__log__container","anchor":"game-log-backlog-8"} -->
					<div id="game-log-backlog-8" class="wp-block-query game__log__container">
						<!-- wp:post-template {"className":"game__log__container__game"} -->
							<!-- wp:post-featured-image /-->
							<!-- wp:post-title /-->
						<!-- /wp:post-template -->

						<!-- wp:query-pagination -->
							<!-- wp:query-pagination-previous /-->
							<!-- wp:query-pagination-numbers /-->
							<!-- wp:query-pagination-next /-->
						<!-- /wp:query-pagination -->

						<!-- wp:query-no-results -->
							<!-- wp:paragraph {"placeholder":"Add text or blocks that will display when a query returns no results."} -->
								<p>No backlog games found.</p>
							<!-- /wp:paragraph -->
						<!-- /wp:query-no-results -->
					</div>
					<!-- /wp:query -->
				',
			)
		);
	}
}
