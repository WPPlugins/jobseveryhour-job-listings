<?php
/**
 * Settings > Job Listings: defaults, live preview, "Test connection", "Clear cache".
 *
 * @package JobsEveryHour_Job_Listings
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings screen.
 */
class JEHJL_Admin {

	const PAGE = 'jobseveryhour-job-listings';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_ajax_jehjl_preview', array( __CLASS__, 'ajax_preview' ) );
		add_action( 'wp_ajax_jehjl_test', array( __CLASS__, 'ajax_test' ) );
		add_action( 'admin_post_jehjl_clear_cache', array( __CLASS__, 'clear_cache' ) );
		add_action( 'update_option_' . JEHJL_Settings::OPTION, array( __CLASS__, 'settings_changed' ), 10, 2 );
	}

	/**
	 * Menu entry.
	 */
	public static function menu() {
		add_options_page(
			__( 'Job Listings', 'jobseveryhour-job-listings' ),
			__( 'Job Listings', 'jobseveryhour-job-listings' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * The option, through the Settings API (nonce and capability are checked by options.php).
	 */
	public static function register() {
		register_setting(
			self::PAGE,
			JEHJL_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'JEHJL_Settings', 'sanitize' ),
				'default'           => JEHJL_Settings::defaults(),
			)
		);
	}

	/**
	 * A shorter cache time must take effect at once: start from fresh answers.
	 *
	 * @param mixed $old Old value.
	 * @param mixed $new New value.
	 */
	public static function settings_changed( $old, $new ) {
		$old = is_array( $old ) ? $old : array();
		$new = is_array( $new ) ? $new : array();
		if ( ( isset( $old['cache_hours'] ) ? $old['cache_hours'] : 1 ) !== ( isset( $new['cache_hours'] ) ? $new['cache_hours'] : 1 ) ) {
			JEHJL_API::clear_cache();
		}
	}

	/**
	 * Scripts and styles of the settings screen only.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'jehjl-front' );
		wp_enqueue_style( 'jehjl-admin', JEHJL_URL . 'assets/css/admin.css', array(), JEHJL_VERSION );
		wp_enqueue_script( 'jehjl-admin', JEHJL_URL . 'assets/js/admin.js', array(), JEHJL_VERSION, true );
		wp_localize_script(
			'jehjl-admin',
			'jehjlAdmin',
			array(
				'ajax'      => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'jehjl_admin' ),
				'testing'   => __( 'Testing…', 'jobseveryhour-job-listings' ),
				/* translators: 1: response time in milliseconds, 2: number of open jobs. */
				'ok'        => __( 'Connected in %1$s ms. %2$s open jobs available.', 'jobseveryhour-job-listings' ),
				/* translators: %s: error message. */
				'failed'    => __( 'Could not connect: %s', 'jobseveryhour-job-listings' ),
				'loading'   => __( 'Updating preview…', 'jobseveryhour-job-listings' ),
				'copied'    => __( 'Copied', 'jobseveryhour-job-listings' ),
				'copyLabel' => __( 'Copy', 'jobseveryhour-job-listings' ),
			)
		);
	}

	/**
	 * The screen.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s      = JEHJL_Settings::get();
		$name   = JEHJL_Settings::OPTION;
		$field  = static function ( $key ) use ( $name ) {
			return $name . '[' . $key . ']';
		};
		$cleared = isset( $_GET['jehjl-cleared'] ) && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'jehjl_cleared' );
		?>
		<div class="wrap jehjl-admin">
			<h1><?php esc_html_e( 'Job Listings', 'jobseveryhour-job-listings' ); ?></h1>
			<p class="jehjl-admin-lead">
				<?php esc_html_e( 'Live jobs from employers’ own career pages, read from Jobs Every Hour. These are the defaults for every block, shortcode and widget that does not set its own.', 'jobseveryhour-job-listings' ); ?>
			</p>
			<?php if ( $cleared ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Cached jobs cleared. Lists will be read again on their next view.', 'jobseveryhour-job-listings' ); ?></p></div>
			<?php endif; ?>

			<div class="jehjl-admin-grid">
				<form method="post" action="options.php" class="jehjl-admin-form" id="jehjl-settings-form">
					<?php settings_fields( self::PAGE ); ?>
					<input type="hidden" name="<?php echo esc_attr( $field( '_form' ) ); ?>" value="1">

					<div class="jehjl-panel">
						<h2><?php esc_html_e( 'Default search', 'jobseveryhour-job-listings' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="jehjl-query"><?php esc_html_e( 'Keywords', 'jobseveryhour-job-listings' ); ?></label></th>
								<td>
									<input type="text" class="regular-text" id="jehjl-query" name="<?php echo esc_attr( $field( 'query' ) ); ?>" value="<?php echo esc_attr( $s['query'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. nurse, python, teacher', 'jobseveryhour-job-listings' ); ?>" data-preview="query">
									<p class="description"><?php esc_html_e( 'Leave empty to show the newest jobs.', 'jobseveryhour-job-listings' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="jehjl-location"><?php esc_html_e( 'Location', 'jobseveryhour-job-listings' ); ?></label></th>
								<td>
									<input type="text" class="regular-text" id="jehjl-location" name="<?php echo esc_attr( $field( 'location' ) ); ?>" value="<?php echo esc_attr( $s['location'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Austin, TX or Texas', 'jobseveryhour-job-listings' ); ?>" list="jehjl-admin-places" data-preview="location">
									<datalist id="jehjl-admin-places">
										<?php foreach ( JEHJL_Data::locations() as $place ) : ?>
											<option value="<?php echo esc_attr( $place ); ?>"></option>
										<?php endforeach; ?>
									</datalist>
									<p class="description"><?php esc_html_e( 'City, state or country. Type “remote” for remote jobs.', 'jobseveryhour-job-listings' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="jehjl-count"><?php esc_html_e( 'Number of jobs', 'jobseveryhour-job-listings' ); ?></label></th>
								<td><input type="number" class="small-text" min="1" max="50" id="jehjl-count" name="<?php echo esc_attr( $field( 'count' ) ); ?>" value="<?php echo esc_attr( (string) $s['count'] ); ?>" data-preview="count"></td>
							</tr>
						</table>
					</div>

					<div class="jehjl-panel">
						<h2><?php esc_html_e( 'Display', 'jobseveryhour-job-listings' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="jehjl-layout"><?php esc_html_e( 'Layout', 'jobseveryhour-job-listings' ); ?></label></th>
								<td>
									<select id="jehjl-layout" name="<?php echo esc_attr( $field( 'layout' ) ); ?>" data-preview="layout">
										<?php foreach ( JEHJL_Settings::layouts() as $value => $label ) : ?>
											<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s['layout'], $value ); ?>><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
									<label for="jehjl-columns" class="jehjl-inline"><?php esc_html_e( 'Card columns', 'jobseveryhour-job-listings' ); ?></label>
									<select id="jehjl-columns" name="<?php echo esc_attr( $field( 'columns' ) ); ?>" data-preview="columns">
										<?php foreach ( array( 1, 2, 3 ) as $cols ) : ?>
											<option value="<?php echo esc_attr( (string) $cols ); ?>" <?php selected( (int) $s['columns'], $cols ); ?>><?php echo esc_html( number_format_i18n( $cols ) ); ?></option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="jehjl-date"><?php esc_html_e( 'Posting date', 'jobseveryhour-job-listings' ); ?></label></th>
								<td>
									<select id="jehjl-date" name="<?php echo esc_attr( $field( 'date_style' ) ); ?>" data-preview="date_style">
										<option value="relative" <?php selected( $s['date_style'], 'relative' ); ?>><?php esc_html_e( 'How long ago (3 days ago)', 'jobseveryhour-job-listings' ); ?></option>
										<option value="date" <?php selected( $s['date_style'], 'date' ); ?>><?php esc_html_e( 'Date (site date format)', 'jobseveryhour-job-listings' ); ?></option>
										<option value="none" <?php selected( $s['date_style'], 'none' ); ?>><?php esc_html_e( 'Hidden', 'jobseveryhour-job-listings' ); ?></option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Details', 'jobseveryhour-job-listings' ); ?></th>
								<td>
									<fieldset>
										<label><input type="checkbox" name="<?php echo esc_attr( $field( 'avatars' ) ); ?>" value="1" <?php checked( $s['avatars'], 1 ); ?> data-preview="avatars"> <?php esc_html_e( 'Show company initials next to jobs', 'jobseveryhour-job-listings' ); ?></label><br>
										<label><input type="checkbox" name="<?php echo esc_attr( $field( 'new_tab' ) ); ?>" value="1" <?php checked( $s['new_tab'], 1 ); ?> data-preview="new_tab"> <?php esc_html_e( 'Open job links in a new tab', 'jobseveryhour-job-listings' ); ?></label><br>
										<label><input type="checkbox" name="<?php echo esc_attr( $field( 'see_all' ) ); ?>" value="1" <?php checked( $s['see_all'], 1 ); ?> data-preview="see_all"> <?php esc_html_e( 'Show a “See all jobs” link under each list (to the same search on Jobs Every Hour)', 'jobseveryhour-job-listings' ); ?></label>
									</fieldset>
								</td>
							</tr>
						</table>
					</div>

					<div class="jehjl-panel">
						<h2><?php esc_html_e( 'Credit link', 'jobseveryhour-job-listings' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'Credit', 'jobseveryhour-job-listings' ); ?></th>
								<td>
									<label><input type="checkbox" name="<?php echo esc_attr( $field( 'credit' ) ); ?>" value="1" <?php checked( $s['credit'], 1 ); ?> data-preview="credit"> <?php esc_html_e( 'Show “Jobs by Jobs Every Hour” under the lists', 'jobseveryhour-job-listings' ); ?></label>
									<p class="description"><?php esc_html_e( 'Off unless you turn it on. It is a thank-you to the free service and is never required.', 'jobseveryhour-job-listings' ); ?></p>
								</td>
							</tr>
						</table>
					</div>

					<div class="jehjl-panel">
						<h2><?php esc_html_e( 'Performance', 'jobseveryhour-job-listings' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="jehjl-cache"><?php esc_html_e( 'Keep jobs for', 'jobseveryhour-job-listings' ); ?></label></th>
								<td>
									<select id="jehjl-cache" name="<?php echo esc_attr( $field( 'cache_hours' ) ); ?>">
										<?php foreach ( array( 1, 2, 3, 6, 12, 24 ) as $hours ) : ?>
											<?php /* translators: %s: number of hours. */ ?>
											<option value="<?php echo esc_attr( (string) $hours ); ?>" <?php selected( (int) $s['cache_hours'], $hours ); ?>><?php echo esc_html( sprintf( _n( '%s hour', '%s hours', $hours, 'jobseveryhour-job-listings' ), number_format_i18n( $hours ) ) ); ?></option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php esc_html_e( 'Each list is read once per period and kept on your server; visitors never wait for it. When jobseveryhour.com cannot be reached, the last copy keeps showing.', 'jobseveryhour-job-listings' ); ?></p>
								</td>
							</tr>
						</table>
					</div>

					<?php submit_button(); ?>
				</form>

				<aside class="jehjl-admin-side">
					<div class="jehjl-panel">
						<h2><?php esc_html_e( 'Live preview', 'jobseveryhour-job-listings' ); ?></h2>
						<p class="description"><?php esc_html_e( 'Shows the defaults above as visitors will see them (your theme’s fonts and colors apply on the site).', 'jobseveryhour-job-listings' ); ?></p>
						<div id="jehjl-preview" class="jehjl-preview" aria-live="polite">
							<?php
							$preview = JEHJL_Renderer::render(
								array(
									'query'    => $s['query'],
									'location' => $s['location'],
									'count'    => min( 5, (int) $s['count'] ),
								)
							);
							echo $preview; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the renderer escapes everything it prints.
							?>
						</div>
					</div>

					<div class="jehjl-panel">
						<h2><?php esc_html_e( 'Add jobs to a page', 'jobseveryhour-job-listings' ); ?></h2>
						<ol class="jehjl-steps">
							<li><?php esc_html_e( 'Block editor: add the “Job Listings” block, or a pattern from the “Job listings” category.', 'jobseveryhour-job-listings' ); ?></li>
							<li><?php esc_html_e( 'Elementor: drag the “Job Listings” widget.', 'jobseveryhour-job-listings' ); ?></li>
							<li><?php esc_html_e( 'Sidebars: Appearance → Widgets → “Job Listings”.', 'jobseveryhour-job-listings' ); ?></li>
							<li><?php esc_html_e( 'Anywhere else, this shortcode:', 'jobseveryhour-job-listings' ); ?></li>
						</ol>
						<p class="jehjl-shortcode-row">
							<input type="text" readonly class="large-text code" id="jehjl-shortcode" value="[jobseveryhour]" aria-label="<?php esc_attr_e( 'Shortcode', 'jobseveryhour-job-listings' ); ?>">
							<button type="button" class="button" id="jehjl-copy"><?php esc_html_e( 'Copy', 'jobseveryhour-job-listings' ); ?></button>
						</p>
						<p class="description">
							<?php esc_html_e( 'Options:', 'jobseveryhour-job-listings' ); ?>
							<code>q="nurse"</code> <code>location="Texas"</code> <code>remote="1"</code> <code>count="10"</code> <code>layout="list|cards|table|compact"</code> <code>columns="3"</code> <code>search="1"</code> <code>pagination="links|loadmore"</code> <code>salary="1"</code> <code>entry="1"</code> <code>days="7"</code> <code>category="healthcare"</code> <code>company="Stripe"</code>
						</p>
					</div>

					<div class="jehjl-panel">
						<h2><?php esc_html_e( 'Connection', 'jobseveryhour-job-listings' ); ?></h2>
						<p>
							<button type="button" class="button button-secondary" id="jehjl-test"><?php esc_html_e( 'Test connection', 'jobseveryhour-job-listings' ); ?></button>
							<span id="jehjl-test-result" class="jehjl-test-result" role="status"></span>
						</p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="jehjl_clear_cache">
							<?php wp_nonce_field( 'jehjl_clear_cache' ); ?>
							<button type="submit" class="button-link"><?php esc_html_e( 'Clear cached jobs', 'jobseveryhour-job-listings' ); ?></button>
						</form>
						<p class="description">
							<?php
							printf(
								/* translators: 1: link to the privacy policy, 2: link to the terms. */
								esc_html__( 'Lists are read from jobseveryhour.com by your server. Only the search words and places of your lists are sent. %1$s · %2$s', 'jobseveryhour-job-listings' ),
								'<a href="https://jobseveryhour.com/privacy/" target="_blank" rel="noopener">' . esc_html__( 'Privacy policy', 'jobseveryhour-job-listings' ) . '</a>',
								'<a href="https://jobseveryhour.com/terms/" target="_blank" rel="noopener">' . esc_html__( 'Terms', 'jobseveryhour-job-listings' ) . '</a>'
							);
							?>
						</p>
					</div>
				</aside>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX: the preview for the values in the form (not saved).
	 */
	public static function ajax_preview() {
		check_ajax_referer( 'jehjl_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$raw   = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? map_deep( wp_unslash( $_POST['settings'] ), 'sanitize_text_field' ) : array();
		$clean = JEHJL_Settings::sanitize( array_merge( $raw, array( '_form' => 1 ) ) );

		// Render with the unsaved display settings for this request only.
		$filter = static function () use ( $clean ) {
			return $clean;
		};
		add_filter( 'pre_option_' . JEHJL_Settings::OPTION, $filter );
		$html = JEHJL_Renderer::render(
			array(
				'query'    => $clean['query'],
				'location' => $clean['location'],
				'count'    => min( 5, (int) $clean['count'] ),
			)
		);
		remove_filter( 'pre_option_' . JEHJL_Settings::OPTION, $filter );
		wp_send_json_success( array( 'html' => $html ) );
	}

	/**
	 * AJAX: one direct request to the API.
	 */
	public static function ajax_test() {
		check_ajax_referer( 'jehjl_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$result          = JEHJL_API::test();
		$result['total'] = number_format_i18n( $result['total'] );
		wp_send_json_success( $result );
	}

	/**
	 * Form post: delete the cached answers.
	 */
	public static function clear_cache() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'jobseveryhour-job-listings' ), 403 );
		}
		check_admin_referer( 'jehjl_clear_cache' );
		JEHJL_API::clear_cache();
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'          => self::PAGE,
					'jehjl-cleared' => 1,
					'_wpnonce'      => wp_create_nonce( 'jehjl_cleared' ),
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}
}
