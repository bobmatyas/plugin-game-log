<?php
/**
 * File: class-game-log-meta-fields.php
 *
 * @package Game_Log
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Game Log Meta Fields class
 *
 * @package Game_Log
 */
class Game_Log_Meta_Fields {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_meta_fields' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
	}

	/**
	 * Register meta fields for the game post type.
	 *
	 * Keys match the post meta already stored for existing games.
	 */
	public function register_meta_fields(): void {
		$auth = array( $this, 'meta_auth_callback' );

		register_post_meta(
			'game',
			'_game_rating',
			array(
				'type'              => 'string',
				'description'       => __( 'Game rating from 1 to 10', 'mode7-game-log' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => array( $this, 'sanitize_rating' ),
				'auth_callback'     => $auth,
				'show_in_rest'      => $this->rest_schema( array( 'view', 'edit' ) ),
			)
		);

		register_post_meta(
			'game',
			'_game_release_date',
			array(
				'type'              => 'string',
				'description'       => __( 'Game release date', 'mode7-game-log' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => array( $this, 'sanitize_release_date' ),
				'auth_callback'     => $auth,
				'show_in_rest'      => $this->rest_schema( array( 'view', 'edit' ) ),
			)
		);

		register_post_meta(
			'game',
			'_game_igdb_id',
			array(
				'type'              => 'string',
				'description'       => __( 'IGDB game ID', 'mode7-game-log' ),
				'single'            => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $auth,
				'show_in_rest'      => $this->rest_schema( array( 'edit' ) ),
			)
		);
	}

	/**
	 * REST schema for a single string meta value.
	 *
	 * Rating is a string so an empty value stays empty instead of becoming 0.
	 *
	 * @param string[] $context REST contexts that include this field.
	 * @return array<string, array<string, mixed>>
	 */
	private function rest_schema( array $context ): array {
		return array(
			'schema' => array(
				'type'    => 'string',
				'context' => $context,
			),
		);
	}

	/**
	 * Enqueue the Game Details sidebar for the game editor.
	 */
	public function enqueue_editor_assets(): void {
		$screen = get_current_screen();

		if ( ! $screen || 'game' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_script(
			'game-log-details-panel',
			GAME_LOG_PLUGIN_URL . 'assets/js/game-details-panel.js',
			array( 'wp-plugins', 'wp-editor', 'wp-components', 'wp-core-data', 'wp-data', 'wp-element', 'wp-i18n' ),
			GAME_LOG_VERSION,
			true
		);
	}

	/**
	 * Sanitize a rating to a 1–10 value with at most one decimal place.
	 *
	 * Empty and invalid values stay empty so an unrated game is not stored as 0.
	 *
	 * @param mixed $value Rating value to sanitize.
	 * @return string Sanitized rating, or an empty string.
	 */
	public function sanitize_rating( $value ): string {
		if ( null === $value || false === $value ) {
			return '';
		}

		if ( is_string( $value ) ) {
			$value = trim( $value );
		}

		if ( '' === $value || ! is_numeric( $value ) ) {
			return '';
		}

		$rating = round( (float) $value, 1 );

		if ( $rating < 1 || $rating > 10 ) {
			return '';
		}

		return rtrim( rtrim( number_format( $rating, 1, '.', '' ), '0' ), '.' );
	}

	/**
	 * Sanitize a release date as Y-m-d.
	 *
	 * @param mixed $value Release date to sanitize.
	 * @return string Sanitized date, or an empty string.
	 */
	public function sanitize_release_date( $value ): string {
		if ( ! is_string( $value ) && ! is_numeric( $value ) ) {
			return '';
		}

		$value = sanitize_text_field( (string) $value );

		if ( '' === $value ) {
			return '';
		}

		try {
			$parsed = DateTime::createFromFormat( '!Y-m-d', $value );
		} catch ( ValueError $e ) {
			return '';
		}

		if ( ! $parsed || $parsed->format( 'Y-m-d' ) !== $value ) {
			return '';
		}

		return $value;
	}

	/**
	 * Meta field authorization callback
	 *
	 * @param bool   $allowed   Whether the user is allowed to edit the meta.
	 * @param string $meta_key  Meta key.
	 * @param int    $object_id Object ID.
	 * @param int    $user_id   User ID.
	 * @param string $cap       Capability.
	 * @param array  $caps      Capabilities.
	 * @return bool Whether the user can edit the meta.
	 */
	public function meta_auth_callback( $allowed, $meta_key, $object_id, $user_id, $cap, $caps ) {
		// Unused parameters are required by WordPress hook signature.
		unset( $allowed, $meta_key, $user_id, $cap, $caps );
		return current_user_can( 'edit_post', $object_id );
	}
}
