<?php
/**
 * Wires everything to WordPress: assets, shortcode, block, patterns, widget, Elementor, REST, cron.
 *
 * @package JobsEveryHour_Job_Listings
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plugin.
 */
class JEHJL_Plugin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_assets' ), 5 );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'init', array( __CLASS__, 'register_patterns' ) );
		add_action( 'widgets_init', array( __CLASS__, 'register_widget' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest' ) );
		add_action( 'jehjl_refresh', array( 'JEHJL_API', 'refresh' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_elementor' ) );
		add_shortcode( 'jobseveryhour', array( __CLASS__, 'shortcode' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( JEHJL_FILE ), array( __CLASS__, 'action_links' ) );

		JEHJL_Admin::init();
		JEHJL_WPJM::init();
	}

	/**
	 * Registers the stylesheet and the small "Load more" script; they are only enqueued where a list is shown.
	 */
	public static function register_assets() {
		wp_register_style( 'jehjl-front', JEHJL_URL . 'assets/css/jobseveryhour-job-listings.css', array(), JEHJL_VERSION );
		wp_register_script(
			'jehjl-front',
			JEHJL_URL . 'assets/js/load-more.js',
			array(),
			JEHJL_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'jehjl-front',
			'jehjlFront',
			array(
				'rest'    => esc_url_raw( rest_url( 'jobseveryhour/v1/jobs' ) ),
				'loading' => __( 'Loading…', 'jobseveryhour-job-listings' ),
				'loaded'  => __( 'More jobs loaded.', 'jobseveryhour-job-listings' ),
				'failed'  => __( 'More jobs could not be loaded. Opening the next page instead.', 'jobseveryhour-job-listings' ),
			)
		);
	}

	/**
	 * The block, from block.json (server-side rendered).
	 */
	public static function register_block() {
		register_block_type( JEHJL_DIR . 'blocks/job-listings' );
	}

	/**
	 * Shortcode [jobseveryhour].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		return JEHJL_Renderer::render( JEHJL_Renderer::from_shortcode( $atts ) );
	}

	/**
	 * Classic widget.
	 */
	public static function register_widget() {
		register_widget( 'JEHJL_Widget' );
	}

	/**
	 * Elementor widget, when Elementor is active.
	 *
	 * @param object $widgets_manager Elementor's widgets manager.
	 */
	public static function register_elementor( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) || ! is_object( $widgets_manager ) || ! method_exists( $widgets_manager, 'register' ) ) {
			return;
		}
		require_once JEHJL_DIR . 'includes/class-jehjl-elementor-widget.php';
		$widgets_manager->register( new JEHJL_Elementor_Widget() );
	}

	/**
	 * REST route for "Load more": the next page of a list that was rendered on this site (signed arguments only).
	 */
	public static function register_rest() {
		register_rest_route(
			'jobseveryhour/v1',
			'/jobs',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'rest_page' ),
				'args'                => array(
					'args' => array(
						'type'     => 'string',
						'required' => true,
					),
					'sig'  => array(
						'type'     => 'string',
						'required' => true,
					),
					'page' => array(
						'type'     => 'integer',
						'required' => true,
						'minimum'  => 2,
						'maximum'  => 20,
					),
				),
			)
		);
	}

	/**
	 * REST callback.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_page( $request ) {
		$json = (string) $request->get_param( 'args' );
		$sig  = (string) $request->get_param( 'sig' );
		if ( strlen( $json ) > 2000 || ! hash_equals( JEHJL_Renderer::sign( $json ), $sig ) ) {
			return new WP_Error( 'jehjl_bad_request', __( 'This list cannot be continued here.', 'jobseveryhour-job-listings' ), array( 'status' => 400 ) );
		}
		$args = json_decode( $json, true );
		if ( ! is_array( $args ) ) {
			return new WP_Error( 'jehjl_bad_request', __( 'This list cannot be continued here.', 'jobseveryhour-job-listings' ), array( 'status' => 400 ) );
		}
		$page = JEHJL_Renderer::render_page( $args, (int) $request->get_param( 'page' ) );
		$response = new WP_REST_Response( $page );
		$response->header( 'Cache-Control', 'public, max-age=300' );
		return $response;
	}

	/**
	 * Block patterns for common pages: a job board page, a sidebar, remote jobs, internships, local jobs.
	 */
	public static function register_patterns() {
		if ( ! function_exists( 'register_block_pattern' ) ) {
			return;
		}
		register_block_pattern_category( 'jobseveryhour', array( 'label' => __( 'Job listings', 'jobseveryhour-job-listings' ) ) );

		$patterns = array(
			'job-board-page'   => array(
				'title'       => __( 'Job board page with search', 'jobseveryhour-job-listings' ),
				'description' => __( 'A heading, a short introduction and a searchable job list with pages.', 'jobseveryhour-job-listings' ),
				'heading'     => __( 'Find your next job', 'jobseveryhour-job-listings' ),
				'intro'       => __( 'Search open jobs from employers’ own career pages. Every listing is checked against the company’s site, so you see real, current openings.', 'jobseveryhour-job-listings' ),
				'block'       => array(
					'showSearch' => true,
					'layout'     => 'cards',
					'columns'    => 2,
					'count'      => 12,
					'pagination' => 'links',
				),
			),
			'sidebar-latest'   => array(
				'title'       => __( 'Latest jobs (sidebar)', 'jobseveryhour-job-listings' ),
				'description' => __( 'A short list of the newest jobs for a sidebar or footer.', 'jobseveryhour-job-listings' ),
				'heading'     => __( 'Latest jobs', 'jobseveryhour-job-listings' ),
				'intro'       => '',
				'level'       => 3,
				'block'       => array(
					'layout' => 'compact',
					'count'  => 5,
				),
			),
			'remote-jobs'      => array(
				'title'       => __( 'Remote jobs section', 'jobseveryhour-job-listings' ),
				'description' => __( 'Remote jobs in three columns of cards.', 'jobseveryhour-job-listings' ),
				'heading'     => __( 'Remote jobs', 'jobseveryhour-job-listings' ),
				'intro'       => __( 'Work from anywhere: the newest remote openings.', 'jobseveryhour-job-listings' ),
				'block'       => array(
					'remote'  => true,
					'layout'  => 'cards',
					'columns' => 3,
					'count'   => 6,
				),
			),
			'internships'      => array(
				'title'       => __( 'Internships for students', 'jobseveryhour-job-listings' ),
				'description' => __( 'Internships with a "Load more" button, for college career pages.', 'jobseveryhour-job-listings' ),
				'heading'     => __( 'Internships', 'jobseveryhour-job-listings' ),
				'intro'       => __( 'Internships open now at companies hiring students and recent graduates.', 'jobseveryhour-job-listings' ),
				'block'       => array(
					'query'      => 'internship',
					'layout'     => 'list',
					'count'      => 8,
					'pagination' => 'loadmore',
				),
			),
			'local-jobs'       => array(
				'title'       => __( 'Local jobs (for news and community sites)', 'jobseveryhour-job-listings' ),
				'description' => __( 'Jobs in one city or state with a search form. Set your place in the block settings.', 'jobseveryhour-job-listings' ),
				'heading'     => __( 'Jobs near you', 'jobseveryhour-job-listings' ),
				'intro'       => __( 'Open jobs at local employers, updated every hour.', 'jobseveryhour-job-listings' ),
				'block'       => array(
					'location'   => 'Chicago, IL',
					'showSearch' => true,
					'layout'     => 'table',
					'count'      => 10,
					'pagination' => 'links',
				),
			),
			'entry-level-jobs' => array(
				'title'       => __( 'Entry-level jobs', 'jobseveryhour-job-listings' ),
				'description' => __( 'Jobs without senior titles, newest first.', 'jobseveryhour-job-listings' ),
				'heading'     => __( 'Entry-level jobs', 'jobseveryhour-job-listings' ),
				'intro'       => __( 'Roles open to people starting out.', 'jobseveryhour-job-listings' ),
				'block'       => array(
					'entryLevel' => true,
					'layout'     => 'cards',
					'columns'    => 2,
					'count'      => 8,
				),
			),
		);

		foreach ( $patterns as $slug => $p ) {
			$level   = isset( $p['level'] ) ? (int) $p['level'] : 2;
			$content = '<!-- wp:group {"layout":{"type":"constrained"}} --><div class="wp-block-group">';
			$content .= sprintf( '<!-- wp:heading {"level":%1$d} --><h%1$d class="wp-block-heading">%2$s</h%1$d><!-- /wp:heading -->', $level, esc_html( $p['heading'] ) );
			if ( '' !== $p['intro'] ) {
				$content .= '<!-- wp:paragraph --><p>' . esc_html( $p['intro'] ) . '</p><!-- /wp:paragraph -->';
			}
			$content .= '<!-- wp:jobseveryhour/job-listings ' . wp_json_encode( $p['block'] ) . ' /-->';
			$content .= '</div><!-- /wp:group -->';
			register_block_pattern(
				'jobseveryhour-job-listings/' . $slug,
				array(
					'title'       => $p['title'],
					'description' => $p['description'],
					'categories'  => array( 'jobseveryhour' ),
					'keywords'    => array( 'jobs', 'careers', 'hiring', 'job board' ),
					'content'     => $content,
				)
			);
		}
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=jobseveryhour-job-listings' ) ) . '">' . esc_html__( 'Settings', 'jobseveryhour-job-listings' ) . '</a>' );
		return $links;
	}

	/**
	 * Activation: default settings.
	 */
	public static function activate() {
		add_option( JEHJL_Settings::OPTION, JEHJL_Settings::defaults() );
	}

	/**
	 * Deactivation: no scheduled work left behind.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'jehjl_wpjm_import' );
		wp_unschedule_hook( 'jehjl_refresh' );
	}
}
