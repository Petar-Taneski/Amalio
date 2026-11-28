<?php
/**
 * Main plugin class.
 *
 * @package AI_Chat_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AICHAT_Plugin
 *
 * Bootstraps all plugin components.
 */
class AICHAT_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var AICHAT_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Chat endpoint instance.
	 *
	 * @var AICHAT_Chat_Endpoint
	 */
	public $chat_endpoint;

	/**
	 * Get singleton instance.
	 *
	 * @return AICHAT_Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor — wire up all hooks.
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Register all WordPress hooks.
	 */
	private function init_hooks() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );

		// Admin hooks.
		if ( is_admin() ) {
			$admin_page = new AICHAT_Admin_Page();
			$admin_page->init();
		}

		// Invalidate prompt cache when content changes.
		add_action( 'save_post', array( $this, 'invalidate_prompt_cache' ), 10, 2 );
		add_action( 'wp_update_nav_menu', array( $this, 'invalidate_prompt_cache_simple' ) );
	}

	/**
	 * Load plugin text domain for translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'wp-chatbot-plugin',
			false,
			dirname( AICHAT_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Register REST API routes.
	 */
	public function register_rest_routes() {
		$this->chat_endpoint = new AICHAT_Chat_Endpoint();
		$this->chat_endpoint->register_routes();
	}

	/**
	 * Enqueue frontend chat widget assets.
	 */
	public function enqueue_frontend_assets() {
		// Don't load in admin or if no API key is configured.
		if ( is_admin() || empty( get_option( 'aichat_api_key' ) ) ) {
			return;
		}

		wp_enqueue_style(
			'aichat-widget',
			AICHAT_PLUGIN_URL . 'public/css/chat-widget.css',
			array(),
			AICHAT_VERSION
		);

		wp_enqueue_script(
			'aichat-i18n',
			AICHAT_PLUGIN_URL . 'public/js/chat-i18n.js',
			array(),
			AICHAT_VERSION,
			true
		);

		wp_enqueue_script(
			'aichat-widget',
			AICHAT_PLUGIN_URL . 'public/js/chat-widget.js',
			array( 'aichat-i18n' ),
			AICHAT_VERSION,
			true
		);

		$detector      = new AICHAT_Language_Detector();
		$site_language = get_option( 'aichat_site_language', 'auto' );
		$language      = ( 'auto' !== $site_language ) ? $site_language : $detector->get_current_language_code();
		$lang_name     = ( 'auto' !== $site_language ) ? $detector->code_to_name( $site_language ) : $detector->get_current_language_name();

		$welcome       = get_option( 'aichat_welcome_message', '' );
		$disclaimer    = get_option( 'aichat_disclaimer_text', '' );
		$suggested_raw = get_option( 'aichat_suggested_questions', '' );

		if ( 'auto' !== $site_language ) {
			$welcome_cached = get_transient( 'aichat_translated_welcome_' . $site_language );
			if ( false !== $welcome_cached ) {
				$welcome = $welcome_cached;
			}

			$disclaimer_cached = get_transient( 'aichat_translated_disclaimer_' . $site_language );
			if ( false !== $disclaimer_cached ) {
				$disclaimer = $disclaimer_cached;
			}

			$suggested_cached = get_transient( 'aichat_translated_suggested_' . $site_language );
			if ( false !== $suggested_cached ) {
				$suggested_raw = $suggested_cached;
			}
		}

		$suggested     = array_filter( array_map( 'trim', explode( "\n", $suggested_raw ) ) );

		wp_localize_script( 'aichat-widget', 'aichatConfig', array(
			'restUrl'            => esc_url_raw( rest_url( 'aichat/v1' ) ),
			'restFallbackUrl'    => esc_url_raw( add_query_arg( 'rest_route', '/aichat/v1/chat', site_url( 'index.php' ) ) ),
			'nonce'              => wp_create_nonce( 'wp_rest' ),
			'language'           => $language,
			'languageName'       => $lang_name,
			'siteLanguage'       => $site_language,
			'position'           => get_option( 'aichat_widget_position', 'bottom-right' ),
			'color'              => get_option( 'aichat_widget_color', '#0073aa' ),
			'launcherColor'      => get_option( 'aichat_launcher_color', '' ),
			'sendButtonColor'    => get_option( 'aichat_send_button_color', '' ),
			'headerColor'        => get_option( 'aichat_header_color', '' ),
			'botBubbleColor'     => get_option( 'aichat_bot_bubble_color', '#f0f0f0' ),
			'userMessageTextColor' => get_option( 'aichat_user_message_text_color', '' ),
			'botMessageTextColor'  => get_option( 'aichat_bot_message_text_color', '' ),
			'headerTextColor'      => get_option( 'aichat_header_text_color', '' ),
			'launcherIconColor'    => get_option( 'aichat_launcher_icon_color', '' ),
			'sendIconColor'        => get_option( 'aichat_send_icon_color', '' ),
			'title'              => get_option( 'aichat_widget_title', 'Amalio' ),
			'icon'               => get_option( 'aichat_widget_icon', 'chat' ),
			'iconCustom'         => get_option( 'aichat_widget_icon_custom', '' ),
			'botAvatar'          => get_option( 'aichat_bot_avatar', 'none' ),
			'avatarCustom'       => get_option( 'aichat_bot_avatar_custom', '' ),
			'openAnimation'      => get_option( 'aichat_open_animation', 'slide-up' ),
			'bubblePulse'        => (bool) get_option( 'aichat_bubble_pulse', false ),
			'fontSize'           => get_option( 'aichat_font_size', 'medium' ),
			'disclaimerText'     => $disclaimer,
			'welcomeMessage'     => $welcome,
			'suggestedQuestions' => array_values( $suggested ),
			'contactUrl'         => get_option( 'aichat_contact_url', '' ),
			'contactEmail'       => get_option( 'aichat_contact_email', '' ),
			'contactPhone'       => get_option( 'aichat_contact_phone', '' ),
			'soundEnabled'       => (bool) get_option( 'aichat_sound_enabled', true ),
		) );
	}

	/**
	 * Invalidate the cached system prompt when content is updated.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function invalidate_prompt_cache( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$included_types = get_option( 'aichat_included_post_types', array( 'page', 'post' ) );

		if ( in_array( $post->post_type, $included_types, true ) ) {
			delete_transient( 'aichat_system_prompt' );
			delete_transient( 'aichat_site_structure' );
		}
	}

	/**
	 * Invalidate prompt cache (no params version for menu hooks).
	 */
	public function invalidate_prompt_cache_simple() {
		delete_transient( 'aichat_system_prompt' );
		delete_transient( 'aichat_site_structure' );
	}
}
