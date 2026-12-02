<?php
/**
 * Optional WP Job Manager import: saved searches become job_listing posts once a day. Off by default.
 *
 * Each imported job keeps a short summary only (not the full description, to avoid duplicate content), and its
 * application link is the job's page on jobseveryhour.com, where the apply button leads to the employer's own posting.
 * Jobs that leave the saved searches are marked expired after two daily runs in a row without them.
 *
 * @package JobsEveryHour_Job_Listings
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WP Job Manager integration.
 */
class JEHJL_WPJM {

	const OPTION   = 'jehjl_wpjm';
	const LOG      = 'jehjl_wpjm_log';
	const HOOK     = 'jehjl_wpjm_import';
	const PAGE     = 'jehjl-wpjm-import';
	const SEARCHES = 5;
	const SNIPPET  = 300;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( self::HOOK, array( __CLASS__, 'run' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_jehjl_wpjm_run', array( __CLASS__, 'run_now' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'schedule' ) );
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'schedule' ) );
	}

	/**
	 * Whether WP Job Manager is active.
	 *
	 * @return bool
	 */
	public static function available() {
		return class_exists( 'WP_Job_Manager' ) && post_type_exists( 'job_listing' );
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'     => 0,
			'status'      => 'publish',
			'expire_days' => 30,
			'searches'    => array(
				array(
					'query'    => '',
					'location' => '',
					'remote'   => 0,
					'max'      => 20,
				),
			),
		);
	}

	/**
	 * Saved values over the defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return self::sanitize( is_array( $saved ) ? array_merge( self::defaults(), $saved ) : self::defaults() );
	}

	/**
	 * Cleans the form.
	 *
	 * @param mixed $input Raw values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = array(
			'enabled'     => empty( $input['enabled'] ) ? 0 : 1,
			'status'      => isset( $input['status'] ) && 'pending' === $input['status'] ? 'pending' : 'publish',
			'expire_days' => isset( $input['expire_days'] ) ? max( 7, min( 90, absint( $input['expire_days'] ) ) ) : 30,
			'searches'    => array(),
		);
		$rows  = isset( $input['searches'] ) && is_array( $input['searches'] ) ? array_slice( array_values( $input['searches'] ), 0, self::SEARCHES ) : array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$clean = array(
				'query'    => isset( $row['query'] ) ? JEHJL_Settings::clean_text( $row['query'], 100 ) : '',
				'location' => isset( $row['location'] ) ? JEHJL_Settings::clean_text( $row['location'], 80 ) : '',
				'remote'   => empty( $row['remote'] ) ? 0 : 1,
				'max'      => isset( $row['max'] ) ? max( 1, min( 50, absint( $row['max'] ) ) ) : 20,
			);
			if ( '' !== $clean['query'] || '' !== $clean['location'] || $clean['remote'] ) {
				$out['searches'][] = $clean;
			}
		}
		return $out;
	}

	/**
	 * Daily schedule on, or off, with the setting.
	 */
	public static function schedule() {
		$o = self::get();
		if ( $o['enabled'] && ! empty( $o['searches'] ) ) {
			if ( ! wp_next_scheduled( self::HOOK ) ) {
				wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'daily', self::HOOK );
			}
		} else {
			wp_clear_scheduled_hook( self::HOOK );
		}
	}

	/**
	 * Option registration.
	 */
	public static function register() {
		register_setting(
			self::PAGE,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Menu entry under Job Listings (WP Job Manager's menu), only when it is active.
	 */
	public static function menu() {
		if ( ! self::available() ) {
			return;
		}
		add_submenu_page(
			'edit.php?post_type=job_listing',
			__( 'Import from Jobs Every Hour', 'jobseveryhour-job-listings' ),
			__( 'Import jobs', 'jobseveryhour-job-listings' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * The import screen.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = self::get();
		$log  = get_option( self::LOG, array() );
		$rows = $o['searches'];
		while ( count( $rows ) < self::SEARCHES ) {
			$rows[] = array(
				'query'    => '',
				'location' => '',
				'remote'   => 0,
				'max'      => 20,
			);
		}
		$next = wp_next_scheduled( self::HOOK );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Import jobs from Jobs Every Hour', 'jobseveryhour-job-listings' ); ?></h1>
			<p><?php esc_html_e( 'Once a day, the jobs of your saved searches are added to WP Job Manager as job listings: title, company, location, salary and a short summary. The “Apply” button of each listing opens the job’s page on Jobs Every Hour, which links to the employer’s own posting. Listings whose job is no longer in your searches are marked expired.', 'jobseveryhour-job-listings' ); ?></p>

			<?php if ( is_array( $log ) && ! empty( $log['time'] ) ) : ?>
				<div class="notice notice-info inline"><p>
					<?php
					printf(
						/* translators: 1: date and time, 2: jobs added, 3: jobs updated, 4: jobs expired. */
						esc_html__( 'Last import: %1$s. Added %2$d, updated %3$d, expired %4$d.', 'jobseveryhour-job-listings' ),
						esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $log['time'] ) ),
						(int) $log['added'],
						(int) $log['updated'],
						(int) $log['expired']
					);
					if ( ! empty( $log['error'] ) ) {
						echo ' ' . esc_html( $log['error'] );
					}
					?>
				</p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Daily import', 'jobseveryhour-job-listings' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enabled]" value="1" <?php checked( $o['enabled'], 1 ); ?>> <?php esc_html_e( 'Import the saved searches below once a day', 'jobseveryhour-job-listings' ); ?></label>
							<?php if ( $next ) : ?>
								<?php /* translators: %s: date and time. */ ?>
								<p class="description"><?php echo esc_html( sprintf( __( 'Next run: %s', 'jobseveryhour-job-listings' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next ) ) ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="jehjl-wpjm-status"><?php esc_html_e( 'New listings are', 'jobseveryhour-job-listings' ); ?></label></th>
						<td>
							<select id="jehjl-wpjm-status" name="<?php echo esc_attr( self::OPTION ); ?>[status]">
								<option value="publish" <?php selected( $o['status'], 'publish' ); ?>><?php esc_html_e( 'Published', 'jobseveryhour-job-listings' ); ?></option>
								<option value="pending" <?php selected( $o['status'], 'pending' ); ?>><?php esc_html_e( 'Pending review', 'jobseveryhour-job-listings' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="jehjl-wpjm-expire"><?php esc_html_e( 'Expire after', 'jobseveryhour-job-listings' ); ?></label></th>
						<td>
							<input type="number" class="small-text" min="7" max="90" id="jehjl-wpjm-expire" name="<?php echo esc_attr( self::OPTION ); ?>[expire_days]" value="<?php echo esc_attr( (string) $o['expire_days'] ); ?>"> <?php esc_html_e( 'days without being seen in the searches (each import that still finds a job extends it)', 'jobseveryhour-job-listings' ); ?>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Saved searches', 'jobseveryhour-job-listings' ); ?></h2>
				<table class="widefat striped" style="max-width:900px">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Keywords', 'jobseveryhour-job-listings' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Location', 'jobseveryhour-job-listings' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Remote only', 'jobseveryhour-job-listings' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Jobs per run', 'jobseveryhour-job-listings' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $rows as $i => $row ) : ?>
						<?php $base = self::OPTION . '[searches][' . (int) $i . ']'; ?>
						<tr>
							<?php /* translators: %d: row number. */ ?>
							<td><input type="text" class="regular-text" name="<?php echo esc_attr( $base ); ?>[query]" value="<?php echo esc_attr( $row['query'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. registered nurse', 'jobseveryhour-job-listings' ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Keywords, search %d', 'jobseveryhour-job-listings' ), $i + 1 ) ); ?>"></td>
							<?php /* translators: %d: row number. */ ?>
							<td><input type="text" name="<?php echo esc_attr( $base ); ?>[location]" value="<?php echo esc_attr( $row['location'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Texas', 'jobseveryhour-job-listings' ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Location, search %d', 'jobseveryhour-job-listings' ), $i + 1 ) ); ?>"></td>
							<?php /* translators: %d: row number. */ ?>
							<td><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[remote]" value="1" <?php checked( $row['remote'], 1 ); ?> aria-label="<?php echo esc_attr( sprintf( __( 'Remote only, search %d', 'jobseveryhour-job-listings' ), $i + 1 ) ); ?>"></td>
							<?php /* translators: %d: row number. */ ?>
							<td><input type="number" class="small-text" min="1" max="50" name="<?php echo esc_attr( $base ); ?>[max]" value="<?php echo esc_attr( (string) $row['max'] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Jobs per run, search %d', 'jobseveryhour-job-listings' ), $i + 1 ) ); ?>"></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php submit_button(); ?>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="jehjl_wpjm_run">
				<?php wp_nonce_field( 'jehjl_wpjm_run' ); ?>
				<?php submit_button( __( 'Run the import now', 'jobseveryhour-job-listings' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Form post: import at once.
	 */
	public static function run_now() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'jobseveryhour-job-listings' ), 403 );
		}
		check_admin_referer( 'jehjl_wpjm_run' );
		self::run();
		wp_safe_redirect( admin_url( 'edit.php?post_type=job_listing&page=' . self::PAGE ) );
		exit;
	}

	/**
	 * The import (WP-Cron, daily).
	 *
	 * @return array{added:int,updated:int,expired:int,error:string,time:int}
	 */
	public static function run() {
		$log = array(
			'time'    => time(),
			'added'   => 0,
			'updated' => 0,
			'expired' => 0,
			'error'   => '',
		);
		$o   = self::get();
		if ( ! self::available() || empty( $o['searches'] ) ) {
			$log['error'] = __( 'Nothing to import: WP Job Manager is not active or there are no saved searches.', 'jobseveryhour-job-listings' );
			update_option( self::LOG, $log, false );
			return $log;
		}

		$seen     = array();
		$complete = true;
		$author   = self::author();
		wp_defer_term_counting( true );
		foreach ( $o['searches'] as $search ) {
			$a      = JEHJL_Renderer::normalize(
				array(
					'query'    => $search['query'],
					'location' => $search['location'],
					'remote'   => $search['remote'],
					'count'    => $search['max'],
				)
			);
			$result = JEHJL_API::jobs( $a );
			if ( ! empty( $result['error'] ) ) {
				$complete     = false;
				$log['error'] = $result['error']->get_error_message();
				continue;
			}
			foreach ( $result['jobs'] as $job ) {
				if ( isset( $seen[ $job['slug'] ] ) ) {
					continue;
				}
				$seen[ $job['slug'] ] = true;
				$existing             = self::find( $job['slug'] );
				if ( $existing ) {
					self::touch( $existing, $job, $o );
					++$log['updated'];
				} elseif ( self::insert( $job, $o, $author ) ) {
					++$log['added'];
				}
			}
		}
		wp_defer_term_counting( false );

		// A job can only be called gone when every search was read; a failed request must not expire anything.
		if ( $complete ) {
			$log['expired'] = self::expire_missing( $seen );
		}
		update_option( self::LOG, $log, false );
		return $log;
	}

	/**
	 * Author of imported listings: the first administrator.
	 *
	 * @return int
	 */
	private static function author() {
		$admins = get_users(
			array(
				'role'    => 'administrator',
				'number'  => 1,
				'orderby' => 'ID',
				'fields'  => 'ID',
			)
		);
		return $admins ? (int) $admins[0] : 0;
	}

	/**
	 * The listing imported for a job, if any.
	 *
	 * @param string $slug Job slug on jobseveryhour.com.
	 * @return int Post ID or 0.
	 */
	private static function find( $slug ) {
		$ids = get_posts(
			array(
				'post_type'        => 'job_listing',
				'post_status'      => 'any',
				'fields'           => 'ids',
				'numberposts'      => 1,
				'no_found_rows'    => true,
				'meta_key'         => '_jehjl_slug', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one indexed lookup per job, once a day.
				'meta_value'       => $slug, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- as above.
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * A short summary written from the job's fields (the full description stays on the employer's site).
	 *
	 * @param array $job Job.
	 * @return string HTML.
	 */
	public static function snippet( array $job ) {
		$parts = array();
		$job   = array_merge( $job, array( 'location' => JEHJL_Renderer::place( $job['location'] ) ) );
		if ( '' !== $job['company'] && '' !== $job['location'] ) {
			/* translators: 1: job title, 2: company, 3: place. */
			$parts[] = sprintf( __( '%1$s at %2$s in %3$s.', 'jobseveryhour-job-listings' ), $job['title'], $job['company'], $job['location'] );
		} elseif ( '' !== $job['company'] ) {
			/* translators: 1: job title, 2: company. */
			$parts[] = sprintf( __( '%1$s at %2$s.', 'jobseveryhour-job-listings' ), $job['title'], $job['company'] );
		} else {
			$parts[] = $job['title'] . '.';
		}
		if ( $job['remote'] ) {
			$parts[] = __( 'Remote position.', 'jobseveryhour-job-listings' );
		}
		if ( '' !== $job['salary'] ) {
			/* translators: %s: salary as published. */
			$parts[] = sprintf( __( 'Salary: %s.', 'jobseveryhour-job-listings' ), $job['salary'] );
		}
		if ( '' !== $job['posted'] ) {
			/* translators: %s: date. */
			$parts[] = sprintf( __( 'Posted %s.', 'jobseveryhour-job-listings' ), wp_date( get_option( 'date_format', 'F j, Y' ), strtotime( $job['posted'] . ' 12:00:00 UTC' ) ) );
		}
		$text = implode( ' ', $parts );
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > self::SNIPPET - 60 ) {
			$text = rtrim( mb_substr( $text, 0, self::SNIPPET - 61 ) ) . '…';
		}
		$link = '<a href="' . esc_url( $job['url'] ) . '">' . esc_html__( 'Full description and how to apply', 'jobseveryhour-job-listings' ) . '</a>';
		return '<p>' . esc_html( $text ) . ' ' . $link . '</p>';
	}

	/**
	 * Adds one listing.
	 *
	 * @param array $job    Job.
	 * @param array $o      Import settings.
	 * @param int   $author Post author.
	 * @return int Post ID or 0.
	 */
	private static function insert( array $job, array $o, $author ) {
		$id = wp_insert_post(
			array(
				'post_type'    => 'job_listing',
				'post_status'  => $o['status'],
				'post_title'   => $job['title'],
				'post_content' => self::snippet( $job ),
				'post_author'  => $author,
				'meta_input'   => array_merge(
					self::meta( $job, $o ),
					array(
						'_jehjl_slug' => $job['slug'],
						'_filled'     => 0,
						'_featured'   => 0,
					)
				),
			),
			true
		);
		return is_wp_error( $id ) ? 0 : (int) $id;
	}

	/**
	 * A job seen again: fresh fields, a new expiry date, and back online if it had expired.
	 *
	 * @param int   $id  Post ID.
	 * @param array $job Job.
	 * @param array $o   Import settings.
	 */
	private static function touch( $id, array $job, array $o ) {
		foreach ( self::meta( $job, $o ) as $key => $value ) {
			update_post_meta( $id, $key, $value );
		}
		if ( 'expired' === get_post_status( $id ) ) {
			wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => 'publish',
				)
			);
		}
	}

	/**
	 * WP Job Manager fields of one job.
	 *
	 * @param array $job Job.
	 * @param array $o   Import settings.
	 * @return array
	 */
	private static function meta( array $job, array $o ) {
		return array(
			'_company_name'    => $job['company'],
			'_job_location'    => JEHJL_Renderer::place( $job['location'] ),
			'_remote_position' => $job['remote'] ? 1 : 0,
			'_job_salary'      => $job['salary'],
			'_application'     => $job['url'],
			'_job_expires'     => gmdate( 'Y-m-d', time() + (int) $o['expire_days'] * DAY_IN_SECONDS ),
			'_jehjl_seen'      => gmdate( 'Y-m-d' ),
			'_jehjl_missed'    => 0,
		);
	}

	/**
	 * Marks imported listings expired after two imports in a row without them.
	 *
	 * @param array $seen Slugs found in this run.
	 * @return int Listings expired.
	 */
	private static function expire_missing( array $seen ) {
		$expired = 0;
		$ids     = get_posts(
			array(
				'post_type'        => 'job_listing',
				'post_status'      => array( 'publish', 'pending' ),
				'fields'           => 'ids',
				'numberposts'      => -1,
				'no_found_rows'    => true,
				'meta_key'         => '_jehjl_slug', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- imported listings only, once a day.
			)
		);
		foreach ( $ids as $id ) {
			$slug = (string) get_post_meta( $id, '_jehjl_slug', true );
			if ( '' === $slug || isset( $seen[ $slug ] ) ) {
				continue;
			}
			$missed = (int) get_post_meta( $id, '_jehjl_missed', true ) + 1;
			update_post_meta( $id, '_jehjl_missed', $missed );
			if ( $missed >= 2 ) {
				wp_update_post(
					array(
						'ID'          => $id,
						'post_status' => 'expired',
					)
				);
				++$expired;
			}
		}
		return $expired;
	}
}
