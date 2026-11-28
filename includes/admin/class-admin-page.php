<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AICHAT_Admin_Page {

	public function init(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	public function add_menu(): void {
		add_menu_page(
			__( 'Amalio', 'wp-chatbot-plugin' ),
			__( 'Amalio', 'wp-chatbot-plugin' ),
			'manage_options',
			'aichat-settings',
			array( $this, 'render_page' ),
			'dashicons-format-chat',
			30
		);
	}

	public function register_settings(): void {
		$settings = new AICHAT_Settings();
		$settings->register();
	}

	public function enqueue_admin_assets( string $hook_suffix ): void {
		if ( 'toplevel_page_aichat-settings' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'aichat-admin',
			AICHAT_PLUGIN_URL . 'admin/css/admin.css',
			array(),
			AICHAT_VERSION
		);

		wp_enqueue_script(
			'aichat-admin',
			AICHAT_PLUGIN_URL . 'admin/js/admin.js',
			array(),
			AICHAT_VERSION,
			true
		);

		wp_localize_script( 'aichat-admin', 'aichatAdmin', array(
			'restUrl'         => esc_url_raw( rest_url( 'aichat/v1' ) ),
			'restFallbackUrl' => esc_url_raw( add_query_arg( 'rest_route', '/aichat/v1/reindex', site_url( 'index.php' ) ) ),
			'nonce'           => wp_create_nonce( 'wp_rest' ),
		) );
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$api_key          = get_option( 'aichat_api_key', '' );
		$provider         = get_option( 'aichat_provider', 'gemini' );
		$model            = get_option( 'aichat_model', 'gemini-2.5-flash' );
		$rate_limit       = get_option( 'aichat_rate_limit', 30 );
		$session_timeout  = get_option( 'aichat_session_timeout', 30 );
		$custom_prompt    = get_option( 'aichat_system_prompt_prefix', '' );
		$custom_knowledge = get_option( 'aichat_custom_knowledge', '' );
		$position         = get_option( 'aichat_widget_position', 'bottom-right' );
		$color            = get_option( 'aichat_widget_color', '#0073aa' );
		$launcher_color   = get_option( 'aichat_launcher_color', '' ) ?: $color;
		$send_button_color = get_option( 'aichat_send_button_color', '' ) ?: $color;
		$user_message_text_color = get_option( 'aichat_user_message_text_color', '' ) ?: '#ffffff';
		$bot_message_text_color  = get_option( 'aichat_bot_message_text_color', '' ) ?: '#222222';
		$header_text_color       = get_option( 'aichat_header_text_color', '' ) ?: '#ffffff';
		$launcher_icon_color     = get_option( 'aichat_launcher_icon_color', '' ) ?: '#ffffff';
		$send_icon_color         = get_option( 'aichat_send_icon_color', '' ) ?: '#ffffff';
		$welcome          = get_option( 'aichat_welcome_message', '' );
		$icon_custom      = get_option( 'aichat_widget_icon_custom', '' );
		$avatar_custom    = get_option( 'aichat_bot_avatar_custom', '' );
		$gemini_models    = 'gemini' === $provider ? AICHAT_Gemini_Provider::get_available_models( $api_key ) : array();

		if ( empty( $gemini_models ) ) {
			$gemini_models = array(
				'gemini-2.5-flash' => 'Gemini 2.5 Flash',
				'gemini-2.5-pro'   => 'Gemini 2.5 Pro',
			);
		}

		if ( 'gemini' === $provider && 'gemini-2.0-flash' === $model ) {
			$model = array_key_first( $gemini_models );
		}

		if ( 'gemini' === $provider && ! isset( $gemini_models[ $model ] ) ) {
			$gemini_models[ $model ] = sprintf( __( '%s (currently selected)', 'wp-chatbot-plugin' ), $model );
		}

		$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'settings';

		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<nav class="nav-tab-wrapper">
				<a href="?page=aichat-settings&tab=settings" class="nav-tab <?php echo 'settings' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Settings', 'wp-chatbot-plugin' ); ?>
				</a>
				<a href="?page=aichat-settings&tab=knowledge" class="nav-tab <?php echo 'knowledge' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Knowledge Base', 'wp-chatbot-plugin' ); ?>
				</a>
				<a href="?page=aichat-settings&tab=prompt" class="nav-tab <?php echo 'prompt' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Prompt Preview', 'wp-chatbot-plugin' ); ?>
				</a>
			</nav>

			<?php if ( 'settings' === $active_tab ) : ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'aichat_settings' ); ?>
				<p class="description">
					<?php esc_html_e( 'Amalio appears automatically on every public page while the plugin is active and an API key is configured. You do not need to add a block or shortcode to each page.', 'wp-chatbot-plugin' ); ?>
				</p>

				<h2 class="title"><?php esc_html_e( 'Optional Plugin Updates', 'wp-chatbot-plugin' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="aichat_github_token"><?php esc_html_e( 'GitHub Token', 'wp-chatbot-plugin' ); ?></label>
					</th>
					<td>
						<input type="password" name="aichat_github_token" id="aichat_github_token"
							value="<?php echo esc_attr( get_option( 'aichat_github_token', '' ) ); ?>"
							class="regular-text" autocomplete="off" />
						<p class="description">
							<?php esc_html_e( 'GitHub personal access token for automatic plugin updates. Leave empty unless you want automatic updates from a private repository. This is unrelated to the chatbot and Gemini API key.', 'wp-chatbot-plugin' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<h2 class="title"><?php esc_html_e( 'LLM Provider', 'wp-chatbot-plugin' ); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="aichat_provider"><?php esc_html_e( 'Provider', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<select name="aichat_provider" id="aichat_provider">
								<option value="gemini" <?php selected( $provider, 'gemini' ); ?>>Google Gemini</option>
								<option value="openai" <?php selected( $provider, 'openai' ); ?>>OpenAI</option>
								<option value="anthropic" <?php selected( $provider, 'anthropic' ); ?>>Anthropic (Claude)</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="aichat_api_key"><?php esc_html_e( 'API Key', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<input type="password" name="aichat_api_key" id="aichat_api_key"
								value="<?php echo esc_attr( $api_key ); ?>"
								class="regular-text" autocomplete="off" />
							<p class="description" id="aichat-key-hint">
								<?php esc_html_e( 'API key for the selected provider. Changing provider requires an API key from that provider.', 'wp-chatbot-plugin' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="aichat_model"><?php esc_html_e( 'Model', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<select name="aichat_model" id="aichat_model">
								<optgroup label="Google Gemini" class="aichat-models-gemini">
									<?php foreach ( $gemini_models as $model_id => $model_name ) : ?>
										<option value="<?php echo esc_attr( $model_id ); ?>" <?php selected( $model, $model_id ); ?>><?php echo esc_html( $model_name ); ?></option>
									<?php endforeach; ?>
								</optgroup>
								<optgroup label="OpenAI" class="aichat-models-openai">
									<option value="gpt-4.1-mini" <?php selected( $model, 'gpt-4.1-mini' ); ?>>GPT-4.1 Mini (fast, cheap)</option>
									<option value="gpt-4.1" <?php selected( $model, 'gpt-4.1' ); ?>>GPT-4.1 (higher quality)</option>
									<option value="gpt-4o" <?php selected( $model, 'gpt-4o' ); ?>>GPT-4o</option>
									<option value="gpt-4o-mini" <?php selected( $model, 'gpt-4o-mini' ); ?>>GPT-4o Mini</option>
								</optgroup>
								<optgroup label="Anthropic" class="aichat-models-anthropic">
									<option value="claude-sonnet-4-20250514" <?php selected( $model, 'claude-sonnet-4-20250514' ); ?>>Claude Sonnet 4 (balanced)</option>
									<option value="claude-haiku-4-20250514" <?php selected( $model, 'claude-haiku-4-20250514' ); ?>>Claude Haiku 4 (fast, cheap)</option>
									<option value="claude-3-5-sonnet-20241022" <?php selected( $model, 'claude-3-5-sonnet-20241022' ); ?>>Claude 3.5 Sonnet</option>
								</optgroup>
							</select>
							<p class="description">
								<?php esc_html_e( 'Gemini models are refreshed from Google for the saved Gemini API key. Save the key and reload this page to update the list.', 'wp-chatbot-plugin' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Language', 'wp-chatbot-plugin' ); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="aichat_site_language"><?php esc_html_e( 'Site Language', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<?php $site_lang = get_option( 'aichat_site_language', 'auto' ); ?>
							<select name="aichat_site_language" id="aichat_site_language">
								<option value="auto" <?php selected( $site_lang, 'auto' ); ?>><?php esc_html_e( 'Auto-detect (from plugin or HTML)', 'wp-chatbot-plugin' ); ?></option>
								<option value="mk" <?php selected( $site_lang, 'mk' ); ?>>Macedonian (Македонски)</option>
								<option value="sq" <?php selected( $site_lang, 'sq' ); ?>>Albanian (Shqip)</option>
								<option value="en" <?php selected( $site_lang, 'en' ); ?>>English</option>
								<option value="sr" <?php selected( $site_lang, 'sr' ); ?>>Serbian (Српски)</option>
								<option value="tr" <?php selected( $site_lang, 'tr' ); ?>>Turkish (Türkçe)</option>
								<option value="de" <?php selected( $site_lang, 'de' ); ?>>German (Deutsch)</option>
								<option value="fr" <?php selected( $site_lang, 'fr' ); ?>>French (Français)</option>
								<option value="it" <?php selected( $site_lang, 'it' ); ?>>Italian (Italiano)</option>
								<option value="es" <?php selected( $site_lang, 'es' ); ?>>Spanish (Español)</option>
							</select>
							<p class="description">
								<?php esc_html_e( 'Set to your site\'s language. Use Auto-detect when a multilingual plugin (TranslatePress, WPML, Polylang) is active.', 'wp-chatbot-plugin' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Content to Index', 'wp-chatbot-plugin' ); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Include content types', 'wp-chatbot-plugin' ); ?></th>
						<td>
							<?php
							$public_types   = get_post_types( array( 'public' => true ), 'objects' );
							$included_types = get_option( 'aichat_included_post_types', array( 'page', 'post' ) );
							unset( $public_types['attachment'] );
							?>
							<?php foreach ( $public_types as $post_type ) : ?>
								<label style="display:block; margin-bottom:6px;">
									<input type="checkbox" name="aichat_included_post_types[]" value="<?php echo esc_attr( $post_type->name ); ?>"
										<?php checked( in_array( $post_type->name, (array) $included_types, true ) ); ?> />
									<?php echo esc_html( $post_type->labels->name ); ?>
									<code><?php echo esc_html( $post_type->name ); ?></code>
								</label>
							<?php endforeach; ?>
							<p class="description">
								<?php esc_html_e( 'Pages and Posts are selected by default. Enable products, projects, or other content only when it contains real visitor-facing information.', 'wp-chatbot-plugin' ); ?>
							</p>
							<p class="description">
								<?php esc_html_e( 'After saving changes here, open the Knowledge Base tab and click Re-index Content.', 'wp-chatbot-plugin' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Exclude Individual Content', 'wp-chatbot-plugin' ); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Exclude from AI', 'wp-chatbot-plugin' ); ?></th>
						<td>
							<?php
							$excluded    = get_option( 'aichat_excluded_pages', array() );
							$all_types   = array_values( array_intersect( (array) $included_types, array_keys( $public_types ) ) );
							$all_content = get_posts( array(
								'post_type'      => array_values( $all_types ),
								'post_status'    => 'publish',
								'posts_per_page' => -1,
								'orderby'        => 'title',
								'order'          => 'ASC',
							) );
							?>
							<select name="aichat_excluded_pages[]" id="aichat_excluded_pages" multiple="multiple"
								style="width: 100%; min-height: 200px;">
								<?php foreach ( $all_content as $item ) : ?>
									<option value="<?php echo esc_attr( $item->ID ); ?>"
										<?php echo in_array( $item->ID, array_map( 'intval', (array) $excluded ), true ) ? 'selected' : ''; ?>>
										<?php echo esc_html( $item->post_title ); ?> (<?php echo esc_html( $item->post_type ); ?>)
									</option>
								<?php endforeach; ?>
							</select>
							<p class="description">
								<?php esc_html_e( 'Use this only for specific pages or posts you do not want the AI to use. Hold Ctrl/Cmd to select multiple.', 'wp-chatbot-plugin' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Limits', 'wp-chatbot-plugin' ); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="aichat_rate_limit"><?php esc_html_e( 'Messages per hour', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<input type="number" name="aichat_rate_limit" id="aichat_rate_limit"
								value="<?php echo esc_attr( $rate_limit ); ?>"
								min="0" max="1000" class="small-text" />
							<p class="description">
								<?php esc_html_e( 'Max messages per visitor per hour. 0 = unlimited.', 'wp-chatbot-plugin' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="aichat_session_timeout"><?php esc_html_e( 'Session timeout (min)', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<input type="number" name="aichat_session_timeout" id="aichat_session_timeout"
								value="<?php echo esc_attr( $session_timeout ); ?>"
								min="5" max="1440" class="small-text" />
						</td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Behavior', 'wp-chatbot-plugin' ); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="aichat_system_prompt_prefix"><?php esc_html_e( 'Custom Instructions', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<textarea name="aichat_system_prompt_prefix" id="aichat_system_prompt_prefix"
								rows="4" cols="60" class="large-text"><?php echo esc_textarea( $custom_prompt ); ?></textarea>
							<p class="description">
								<?php esc_html_e( 'Optional business-specific instructions. Amalio already uses indexed content, adds source links, avoids inventing information, and suggests contact details when it cannot answer.', 'wp-chatbot-plugin' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="aichat_welcome_message"><?php esc_html_e( 'Welcome Message', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<textarea name="aichat_welcome_message" id="aichat_welcome_message"
								rows="2" cols="60" class="large-text"><?php echo esc_textarea( $welcome ); ?></textarea>
							<p class="description">
								<?php esc_html_e( 'Greeting shown when the chat opens. Leave empty for none.', 'wp-chatbot-plugin' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="aichat_suggested_questions"><?php esc_html_e( 'Suggested Questions', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<textarea name="aichat_suggested_questions" id="aichat_suggested_questions"
								rows="4" cols="60" class="large-text"><?php echo esc_textarea( get_option( 'aichat_suggested_questions', '' ) ); ?></textarea>
							<p class="description">
								<?php esc_html_e( 'One question per line. Shown as clickable buttons when chat opens.', 'wp-chatbot-plugin' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="aichat_contact_url"><?php esc_html_e( 'Contact Page URL', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<input type="url" name="aichat_contact_url" id="aichat_contact_url"
								value="<?php echo esc_attr( get_option( 'aichat_contact_url', '' ) ); ?>"
								class="regular-text" />
							<p class="description">
								<?php esc_html_e( 'Contact page link. Shown when the AI can\'t answer.', 'wp-chatbot-plugin' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="aichat_contact_email"><?php esc_html_e( 'Contact Email', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<input type="email" name="aichat_contact_email" id="aichat_contact_email"
								value="<?php echo esc_attr( get_option( 'aichat_contact_email', '' ) ); ?>"
								class="regular-text" />
							<p class="description">
								<?php esc_html_e( 'Auto-filled on first index if found in site content. Used in escalation responses.', 'wp-chatbot-plugin' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="aichat_contact_phone"><?php esc_html_e( 'Contact Phone', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<input type="text" name="aichat_contact_phone" id="aichat_contact_phone"
								value="<?php echo esc_attr( get_option( 'aichat_contact_phone', '' ) ); ?>"
								class="regular-text" />
							<p class="description">
								<?php esc_html_e( 'Auto-filled on first index if found in site content. Used in escalation responses.', 'wp-chatbot-plugin' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Widget Appearance', 'wp-chatbot-plugin' ); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="aichat_widget_title"><?php esc_html_e( 'Chat Title', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<input type="text" name="aichat_widget_title" id="aichat_widget_title"
								value="<?php echo esc_attr( get_option( 'aichat_widget_title', 'Amalio' ) ); ?>"
								class="regular-text" />
							<p class="description"><?php esc_html_e( 'Shown in the chat header. E.g. "Промедика Помош"', 'wp-chatbot-plugin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="aichat_widget_icon"><?php esc_html_e( 'Bubble Icon', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<select name="aichat_widget_icon" id="aichat_widget_icon">
								<?php $icon = get_option( 'aichat_widget_icon', 'chat' ); ?>
								<option value="chat" <?php selected( $icon, 'chat' ); ?>>💬 Chat</option>
								<option value="headset" <?php selected( $icon, 'headset' ); ?>>🎧 Headset</option>
								<option value="robot" <?php selected( $icon, 'robot' ); ?>>🤖 Robot</option>
								<option value="heart" <?php selected( $icon, 'heart' ); ?>>❤️ Heart</option>
								<option value="medical" <?php selected( $icon, 'medical' ); ?>>✚ Medical Cross</option>
							<option value="question" <?php selected( $icon, 'question' ); ?>>❓ Question</option>
							<option value="sparkle" <?php selected( $icon, 'sparkle' ); ?>>✨ Sparkle / AI</option>
							<option value="custom" <?php selected( $icon, 'custom' ); ?>><?php esc_html_e( 'Custom Image', 'wp-chatbot-plugin' ); ?></option>
						</select>
						<input type="hidden" name="aichat_widget_icon_custom" id="aichat_widget_icon_custom" value="<?php echo esc_url( $icon_custom ); ?>" />
						<div style="margin-top:8px;">
							<button type="button" class="button" id="aichat-upload-icon"><?php esc_html_e( 'Upload Icon', 'wp-chatbot-plugin' ); ?></button>
							<button type="button" class="button" id="aichat-remove-icon" <?php echo empty( $icon_custom ) ? 'style="display:none;"' : ''; ?>><?php esc_html_e( 'Remove', 'wp-chatbot-plugin' ); ?></button>
						</div>
						<div id="aichat-icon-preview" style="margin-top:8px;">
							<?php if ( ! empty( $icon_custom ) ) : ?>
								<img src="<?php echo esc_url( $icon_custom ); ?>" alt="" style="width:40px;height:40px;object-fit:contain;border:1px solid #ddd;padding:4px;border-radius:4px;" />
							<?php endif; ?>
						</div>
					</td>
				</tr>
					<tr>
						<th scope="row">
							<label for="aichat_bot_avatar"><?php esc_html_e( 'Bot Avatar', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<select name="aichat_bot_avatar" id="aichat_bot_avatar">
								<?php $avatar = get_option( 'aichat_bot_avatar', 'none' ); ?>
								<option value="none" <?php selected( $avatar, 'none' ); ?>><?php esc_html_e( 'None', 'wp-chatbot-plugin' ); ?></option>
								<option value="robot" <?php selected( $avatar, 'robot' ); ?>>🤖 Robot</option>
								<option value="sparkle" <?php selected( $avatar, 'sparkle' ); ?>>✨ Sparkle</option>
							<option value="headset" <?php selected( $avatar, 'headset' ); ?>>🎧 Headset</option>
							<option value="medical" <?php selected( $avatar, 'medical' ); ?>>✚ Medical</option>
							<option value="heart" <?php selected( $avatar, 'heart' ); ?>>❤️ Heart</option>
							<option value="custom" <?php selected( $avatar, 'custom' ); ?>><?php esc_html_e( 'Custom Image', 'wp-chatbot-plugin' ); ?></option>
						</select>
						<input type="hidden" name="aichat_bot_avatar_custom" id="aichat_bot_avatar_custom" value="<?php echo esc_url( $avatar_custom ); ?>" />
						<div style="margin-top:8px;">
							<button type="button" class="button" id="aichat-upload-avatar"><?php esc_html_e( 'Upload Avatar', 'wp-chatbot-plugin' ); ?></button>
							<button type="button" class="button" id="aichat-remove-avatar" <?php echo empty( $avatar_custom ) ? 'style="display:none;"' : ''; ?>><?php esc_html_e( 'Remove', 'wp-chatbot-plugin' ); ?></button>
						</div>
						<div id="aichat-avatar-preview" style="margin-top:8px;">
							<?php if ( ! empty( $avatar_custom ) ) : ?>
								<img src="<?php echo esc_url( $avatar_custom ); ?>" alt="" style="width:32px;height:32px;object-fit:cover;border:1px solid #ddd;padding:2px;border-radius:50%;" />
							<?php endif; ?>
						</div>
						<p class="description"><?php esc_html_e( 'Small icon shown next to each bot message.', 'wp-chatbot-plugin' ); ?></p>
					</td>
				</tr>
					<tr>
						<th scope="row">
							<label for="aichat_widget_position"><?php esc_html_e( 'Position', 'wp-chatbot-plugin' ); ?></label>
						</th>
						<td>
							<select name="aichat_widget_position" id="aichat_widget_position">
								<option value="bottom-right" <?php selected( $position, 'bottom-right' ); ?>><?php esc_html_e( 'Bottom Right', 'wp-chatbot-plugin' ); ?></option>
								<option value="bottom-left" <?php selected( $position, 'bottom-left' ); ?>><?php esc_html_e( 'Bottom Left', 'wp-chatbot-plugin' ); ?></option>
								<option value="middle-right" <?php selected( $position, 'middle-right' ); ?>><?php esc_html_e( 'Middle Right', 'wp-chatbot-plugin' ); ?></option>
								<option value="middle-left" <?php selected( $position, 'middle-left' ); ?>><?php esc_html_e( 'Middle Left', 'wp-chatbot-plugin' ); ?></option>
							</select>
						</td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Colors', 'wp-chatbot-plugin' ); ?></h2>
				<h3><?php esc_html_e( 'Messages', 'wp-chatbot-plugin' ); ?></h3>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Your Messages', 'wp-chatbot-plugin' ); ?></th>
						<td>
							<label for="aichat_widget_color"><?php esc_html_e( 'Bubble', 'wp-chatbot-plugin' ); ?></label>
							<input type="color" name="aichat_widget_color" id="aichat_widget_color" value="<?php echo esc_attr( $color ); ?>" />
							<label for="aichat_user_message_text_color" style="margin-left:16px;"><?php esc_html_e( 'Text', 'wp-chatbot-plugin' ); ?></label>
							<input type="color" name="aichat_user_message_text_color" id="aichat_user_message_text_color" value="<?php echo esc_attr( $user_message_text_color ); ?>" />
							<p class="description"><?php esc_html_e( 'Also controls the colour of suggested questions.', 'wp-chatbot-plugin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Bot Messages', 'wp-chatbot-plugin' ); ?></th>
						<td>
							<label for="aichat_bot_bubble_color"><?php esc_html_e( 'Bubble', 'wp-chatbot-plugin' ); ?></label>
							<input type="color" name="aichat_bot_bubble_color" id="aichat_bot_bubble_color" value="<?php echo esc_attr( get_option( 'aichat_bot_bubble_color', '#f0f0f0' ) ); ?>" />
							<label for="aichat_bot_message_text_color" style="margin-left:16px;"><?php esc_html_e( 'Text', 'wp-chatbot-plugin' ); ?></label>
							<input type="color" name="aichat_bot_message_text_color" id="aichat_bot_message_text_color" value="<?php echo esc_attr( $bot_message_text_color ); ?>" />
						</td>
					</tr>
				</table>

				<h3><?php esc_html_e( 'Interface Controls', 'wp-chatbot-plugin' ); ?></h3>
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Header', 'wp-chatbot-plugin' ); ?></th>
						<td>
							<label for="aichat_header_color"><?php esc_html_e( 'Background', 'wp-chatbot-plugin' ); ?></label>
							<input type="color" name="aichat_header_color" id="aichat_header_color" value="<?php echo esc_attr( get_option( 'aichat_header_color', '' ) ?: $color ); ?>" />
							<label for="aichat_header_text_color" style="margin-left:16px;"><?php esc_html_e( 'Text & Icons', 'wp-chatbot-plugin' ); ?></label>
							<input type="color" name="aichat_header_text_color" id="aichat_header_text_color" value="<?php echo esc_attr( $header_text_color ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Launcher Bubble', 'wp-chatbot-plugin' ); ?></th>
						<td>
							<label for="aichat_launcher_color"><?php esc_html_e( 'Background', 'wp-chatbot-plugin' ); ?></label>
							<input type="color" name="aichat_launcher_color" id="aichat_launcher_color" value="<?php echo esc_attr( $launcher_color ); ?>" />
							<label for="aichat_launcher_icon_color" style="margin-left:16px;"><?php esc_html_e( 'Icon', 'wp-chatbot-plugin' ); ?></label>
							<input type="color" name="aichat_launcher_icon_color" id="aichat_launcher_icon_color" value="<?php echo esc_attr( $launcher_icon_color ); ?>" />
							<p class="description"><?php esc_html_e( 'Icon colour applies to built-in icons. Uploaded logo images keep their own colours.', 'wp-chatbot-plugin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Send Button', 'wp-chatbot-plugin' ); ?></th>
						<td>
							<label for="aichat_send_button_color"><?php esc_html_e( 'Background', 'wp-chatbot-plugin' ); ?></label>
							<input type="color" name="aichat_send_button_color" id="aichat_send_button_color" value="<?php echo esc_attr( $send_button_color ); ?>" />
							<label for="aichat_send_icon_color" style="margin-left:16px;"><?php esc_html_e( 'Icon', 'wp-chatbot-plugin' ); ?></label>
							<input type="color" name="aichat_send_icon_color" id="aichat_send_icon_color" value="<?php echo esc_attr( $send_icon_color ); ?>" />
						</td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Animations & Text', 'wp-chatbot-plugin' ); ?></h2>
				<table class="form-table">
					<tr>
						<th scope="row"><label for="aichat_open_animation"><?php esc_html_e( 'Open Animation', 'wp-chatbot-plugin' ); ?></label></th>
						<td>
							<select name="aichat_open_animation" id="aichat_open_animation">
								<?php $open_anim = get_option( 'aichat_open_animation', 'slide-up' ); ?>
								<option value="slide-up" <?php selected( $open_anim, 'slide-up' ); ?>><?php esc_html_e( 'Slide Up', 'wp-chatbot-plugin' ); ?></option>
								<option value="fade-in" <?php selected( $open_anim, 'fade-in' ); ?>><?php esc_html_e( 'Fade In', 'wp-chatbot-plugin' ); ?></option>
								<option value="scale-up" <?php selected( $open_anim, 'scale-up' ); ?>><?php esc_html_e( 'Scale Up', 'wp-chatbot-plugin' ); ?></option>
								<option value="none" <?php selected( $open_anim, 'none' ); ?>><?php esc_html_e( 'None', 'wp-chatbot-plugin' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Bubble Pulse', 'wp-chatbot-plugin' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="aichat_bubble_pulse" value="1"
									<?php checked( get_option( 'aichat_bubble_pulse', false ) ); ?> />
								<?php esc_html_e( 'Subtle pulse animation on the chat bubble to draw attention', 'wp-chatbot-plugin' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="aichat_font_size"><?php esc_html_e( 'Font Size', 'wp-chatbot-plugin' ); ?></label></th>
						<td>
							<select name="aichat_font_size" id="aichat_font_size">
								<?php $font_size = get_option( 'aichat_font_size', 'medium' ); ?>
								<option value="small" <?php selected( $font_size, 'small' ); ?>><?php esc_html_e( 'Small (13px)', 'wp-chatbot-plugin' ); ?></option>
								<option value="medium" <?php selected( $font_size, 'medium' ); ?>><?php esc_html_e( 'Medium (14px)', 'wp-chatbot-plugin' ); ?></option>
								<option value="large" <?php selected( $font_size, 'large' ); ?>><?php esc_html_e( 'Large (16px)', 'wp-chatbot-plugin' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="aichat_disclaimer_text"><?php esc_html_e( 'Disclaimer Text', 'wp-chatbot-plugin' ); ?></label></th>
						<td>
							<input type="text" name="aichat_disclaimer_text" id="aichat_disclaimer_text"
								value="<?php echo esc_attr( get_option( 'aichat_disclaimer_text', '' ) ); ?>"
								class="large-text" />
							<p class="description"><?php esc_html_e( 'Footer text. Leave empty for default: "Powered by AI. Responses may not always be accurate."', 'wp-chatbot-plugin' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Sound Notification', 'wp-chatbot-plugin' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="aichat_sound_enabled" value="1"
									<?php checked( get_option( 'aichat_sound_enabled', true ) ); ?> />
								<?php esc_html_e( 'Play a subtle sound when the bot responds', 'wp-chatbot-plugin' ); ?>
							</label>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>

			<?php elseif ( 'knowledge' === $active_tab ) : ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'aichat_settings' ); ?>

				<h2 class="title"><?php esc_html_e( 'Custom Knowledge', 'wp-chatbot-plugin' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Add extra information the AI should know that isn\'t on your website pages. Business hours, policies, pricing, FAQs, etc.', 'wp-chatbot-plugin' ); ?>
				</p>
				<textarea name="aichat_custom_knowledge" id="aichat_custom_knowledge"
					rows="12" cols="80" class="large-text code"><?php echo esc_textarea( $custom_knowledge ); ?></textarea>
				<p class="description">
					<?php esc_html_e( 'Tip: Use clear headings and structure. E.g.:', 'wp-chatbot-plugin' ); ?><br />
					<code>## Business Hours</code><br />
					<code>Monday-Friday: 08:00 - 20:00</code><br />
					<code>Saturday: 09:00 - 14:00</code>
				</p>

				<?php submit_button( __( 'Save Knowledge', 'wp-chatbot-plugin' ) ); ?>
			</form>

			<hr />

			<h2 class="title"><?php esc_html_e( 'Content Ready for Indexing', 'wp-chatbot-plugin' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'This is the content Amalio will use the next time you click Re-index Content. Re-indexing replaces the previous indexed knowledge; it does not delete chat history.', 'wp-chatbot-plugin' ); ?>
			</p>

			<?php
			$crawler  = new AICHAT_Site_Crawler();
			$contents = $crawler->crawl();
			?>

			<table class="widefat striped" style="margin-top: 10px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Content', 'wp-chatbot-plugin' ); ?></th>
						<th><?php esc_html_e( 'URL', 'wp-chatbot-plugin' ); ?></th>
						<th><?php esc_html_e( 'Type', 'wp-chatbot-plugin' ); ?></th>
						<th><?php esc_html_e( 'Content Length', 'wp-chatbot-plugin' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $contents as $item ) : ?>
					<tr>
						<td>
							<strong><?php echo esc_html( $item['title'] ); ?></strong><br />
							<a href="<?php echo esc_url( get_edit_post_link( $item['id'] ) ); ?>">
								<?php esc_html_e( 'Edit content', 'wp-chatbot-plugin' ); ?>
							</a>
						</td>
						<td><code><?php echo esc_html( $item['url'] ); ?></code></td>
						<td><?php echo esc_html( $item['type'] ); ?></td>
						<td>
							<?php
							$len = ! empty( $item['content'] ) ? strlen( $item['content'] ) : strlen( $item['excerpt'] );
							echo esc_html( number_format( $len ) . ' chars' );
							if ( 'post' === $item['type'] ) {
								echo ' <em>(' . esc_html__( 'title only', 'wp-chatbot-plugin' ) . ')</em>';
							}
							?>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr>
						<td colspan="4">
							<?php
							printf(
								/* translators: %d: number of content items */
								esc_html__( 'Total: %d items ready for indexing', 'wp-chatbot-plugin' ),
								count( $contents )
							);
							?>
						</td>
					</tr>
				</tfoot>
			</table>

			<div style="margin-top: 15px;">
				<button type="button" id="aichat-reindex" class="button button-secondary">
					<?php esc_html_e( 'Re-index Content', 'wp-chatbot-plugin' ); ?>
				</button>
				<span id="aichat-reindex-status"></span>
			</div>

			<?php elseif ( 'prompt' === $active_tab ) : ?>

			<h2 class="title"><?php esc_html_e( 'System Prompt Preview', 'wp-chatbot-plugin' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'This is exactly what the AI sees as its instructions + site data. The language line changes per visitor.', 'wp-chatbot-plugin' ); ?>
			</p>

			<?php
			$prompt_builder = new AICHAT_Prompt_Builder();
			$preview_prompt = $prompt_builder->build( "LANGUAGE: [detected per visitor]\nALWAYS respond in the visitor's language.\n" );
			$char_count     = strlen( $preview_prompt );
			$token_estimate = (int) ( $char_count / 4 );
			?>

			<div style="margin: 10px 0; padding: 8px 12px; background: #f0f0f1; border-left: 4px solid #0073aa;">
				<?php
				printf(
					/* translators: 1: character count, 2: estimated token count */
					esc_html__( '%1$s characters · ~%2$s tokens estimated', 'wp-chatbot-plugin' ),
					'<strong>' . esc_html( number_format( $char_count ) ) . '</strong>',
					'<strong>' . esc_html( number_format( $token_estimate ) ) . '</strong>'
				);
				?>
			</div>

			<textarea readonly rows="30" cols="100" class="large-text code" style="white-space: pre; overflow-x: auto;"><?php echo esc_textarea( $preview_prompt ); ?></textarea>

			<?php endif; ?>

		</div>
		<?php
	}
}
