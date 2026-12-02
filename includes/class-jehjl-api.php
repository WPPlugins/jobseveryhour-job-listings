<?php
/**
 * Reads jobs from the public jobseveryhour.com API, on the server only, with caching.
 *
 * Endpoints used (all public, no key):
 * - /api/search?q=...&remote=1&limit=50&offset=0   word search over every open job;
 * - /api/v1/latest.json, /api/v1/remote.json       the newest jobs;
 * - /api/v1/locations|categories|companies/<slug>.json   the newest jobs of a place, a category, or all jobs of a company.
 *
 * Every answer is kept in a transient (an hour by default, never less: the feeds change once an hour). An answer that has
 * gone stale keeps being shown while a background (WP-Cron) request refreshes it, and it is still shown when the API cannot
 * be reached, so a page never breaks and never waits on a slow API when a copy exists.
 *
 * @package JobsEveryHour_Job_Listings
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The API client.
 */
class JEHJL_API {

	/** Jobs asked for in one search request (the API's own maximum). */
	const BATCH = 50;

	/** Search requests at most per list (4 x 50 = the best 200 matches), so filters and pages have enough to draw from. */
	const MAX_BATCHES = 4;

	/** Jobs kept from one feed (a company feed holds all of its jobs). */
	const MAX_KEEP = 1000;

	/** How long a copy is kept to fall back on when the API is unreachable: 7 days. */
	const STALE_KEEP = 604800;

	/**
	 * The jobs for one list.
	 *
	 * @param array $a Clean arguments (see JEHJL_Renderer::normalize()).
	 * @return array {
	 *     @type array         $jobs        Jobs of the asked page.
	 *     @type int|null      $total       All matching jobs on jobseveryhour.com, null when filters applied here make it unknown.
	 *     @type bool          $more        Whether a next page exists.
	 *     @type string        $see_all     Address of the same search on jobseveryhour.com.
	 *     @type WP_Error|null $error       Why nothing could be read, when nothing could.
	 * }
	 */
	public static function jobs( array $a ) {
		$plan    = self::plan( $a );
		$needed  = $a['count'] * $a['page'];
		$pool    = array();
		$seen    = array();
		$total   = null;
		$page    = '';
		$error   = null;
		$batches = 'search' === $plan['type'] ? self::MAX_BATCHES : 1;

		for ( $k = 0; $k < $batches; $k++ ) {
			$data = self::get( self::url( $plan, $k ), ! empty( $a['visitor'] ) );
			if ( is_wp_error( $data ) ) {
				if ( 0 === $k ) {
					$error = $data;
				}
				break;
			}
			if ( 0 === $k ) {
				$total = isset( $data['total'] ) ? (int) $data['total'] : null;
				$page  = isset( $data['page'] ) ? (string) $data['page'] : '';
			}
			$batch = array();
			foreach ( $data['jobs'] as $job ) {
				// The same role posted twice (same title, company and place) is shown once.
				$twin = strtolower( $job['title'] . '|' . $job['company'] . '|' . $job['location'] );
				if ( isset( $seen[ $job['slug'] ] ) || isset( $seen[ $twin ] ) || ! self::keep( $job, $a, $plan ) ) {
					continue;
				}
				$seen[ $job['slug'] ] = true;
				$seen[ $twin ]        = true;
				$batch[]              = $job;
			}
			if ( 'search' === $plan['type'] ) {
				if ( 'newest' === $a['sort'] ) {
					$batch = self::newest_first( $batch, $a );
				}
				$batch = self::spread( $batch );
			}
			$pool = array_merge( $pool, $batch );
			// The search answers up to 50 jobs at a time (a few less when it merges reposted copies), so the end is told by the total.
			if ( count( $pool ) > $needed || 0 === (int) $data['raw'] || ( $k + 1 ) * self::BATCH >= (int) $total ) {
				break;
			}
		}

		$filtered = self::has_local_filters( $a, $plan );
		return array(
			'jobs'    => array_slice( $pool, ( $a['page'] - 1 ) * $a['count'], $a['count'] ),
			'total'   => $filtered ? null : $total,
			'more'    => count( $pool ) > $needed,
			'see_all' => self::see_all_url( $a, $plan, $page, $filtered ),
			'error'   => ( empty( $pool ) && $error ) ? $error : null,
		);
	}

	/**
	 * At most two jobs of one employer in a row of results: the rest of that employer's jobs move to the end of the batch,
	 * so one large hospital or retailer does not fill the whole list.
	 *
	 * @param array $batch Jobs in order.
	 * @return array
	 */
	private static function spread( array $batch ) {
		$per   = array();
		$first = array();
		$later = array();
		foreach ( $batch as $job ) {
			$key         = strtolower( $job['company'] );
			$per[ $key ] = isset( $per[ $key ] ) ? $per[ $key ] + 1 : 1;
			if ( $per[ $key ] <= 2 || '' === $key ) {
				$first[] = $job;
			} else {
				$later[] = $job;
			}
		}
		return array_merge( $first, $later );
	}

	/**
	 * Orders one batch of best matches: jobs whose title has the search words first, then those in the asked place,
	 * newest first within each group. Sorting each batch on its own keeps pages stable when more batches are read.
	 *
	 * @param array $batch Jobs, best match first.
	 * @param array $a     Clean arguments.
	 * @return array
	 */
	private static function newest_first( array $batch, array $a ) {
		$stems = array();
		foreach ( preg_split( '/[\s,]+/', strtolower( $a['query'] ) ) as $word ) {
			if ( strlen( $word ) >= 3 ) {
				$stems[] = substr( $word, 0, strlen( $word ) > 5 ? 5 : max( 3, strlen( $word ) - 1 ) );
			}
		}
		$scored = array();
		foreach ( array_values( $batch ) as $i => $job ) {
			$score = 0;
			$title = strtolower( $job['title'] );
			foreach ( $stems as $stem ) {
				if ( false !== strpos( $title, $stem ) ) {
					$score = 2;
					break;
				}
			}
			if ( '' !== $a['location'] && JEHJL_Data::place_matches( $job['location'], $a['location'] ) ) {
				++$score;
			}
			$scored[] = array( $score, $job['posted'], $i, $job );
		}
		usort(
			$scored,
			static function ( $x, $y ) {
				if ( $x[0] !== $y[0] ) {
					return $y[0] - $x[0];
				}
				$by_date = strcmp( $y[1], $x[1] );
				return 0 !== $by_date ? $by_date : $x[2] - $y[2];
			}
		);
		return array_map(
			static function ( $row ) {
				return $row[3];
			},
			$scored
		);
	}

	/**
	 * Which endpoint answers these arguments, and what is filtered here afterwards.
	 *
	 * @param array $a Clean arguments.
	 * @return array{type:string,path:string,params:array,words:string,place:string,remote:bool}
	 */
	public static function plan( array $a ) {
		$plan = array(
			'type'   => 'feed',
			'path'   => '/api/v1/latest.json',
			'params' => array(),
			'words'  => '',
			'place'  => '',
			'remote' => false,
		);
		$slug = JEHJL_Data::location_slug( $a['location'] );

		if ( '' !== $a['company'] ) {
			$plan['path']   = '/api/v1/companies/' . sanitize_title( $a['company'] ) . '.json';
			$plan['words']  = $a['query'];
			$plan['place']  = $a['location'];
			$plan['remote'] = $a['remote'];
		} elseif ( '' !== $a['query'] ) {
			$plan['type']   = 'search';
			$plan['path']   = '/api/search';
			$plan['params'] = array( 'q' => trim( $a['query'] . ' ' . $a['location'] ) );
			if ( $a['remote'] ) {
				$plan['params']['remote'] = '1';
			}
		} elseif ( '' !== $a['category'] ) {
			$plan['path']   = '/api/v1/categories/' . sanitize_title( $a['category'] ) . '.json';
			$plan['place']  = $a['location'];
			$plan['remote'] = $a['remote'];
		} elseif ( '' !== $slug ) {
			$plan['path']   = '/api/v1/locations/' . $slug . '.json';
			$plan['remote'] = $a['remote'];
		} elseif ( '' !== $a['location'] ) {
			$plan['type']   = 'search';
			$plan['path']   = '/api/search';
			$plan['params'] = array( 'q' => $a['location'] );
			if ( $a['remote'] ) {
				$plan['params']['remote'] = '1';
			}
		} elseif ( $a['remote'] ) {
			$plan['path'] = '/api/v1/remote.json';
		}
		return $plan;
	}

	/**
	 * The address of one request.
	 *
	 * @param array $plan  From plan().
	 * @param int   $batch Which batch of 50 (search only).
	 * @return string
	 */
	private static function url( array $plan, $batch ) {
		$url = JEHJL_SITE . $plan['path'];
		if ( 'search' !== $plan['type'] ) {
			return $url;
		}
		$params = array_merge(
			$plan['params'],
			array(
				'limit'  => self::BATCH,
				'offset' => $batch * self::BATCH,
			)
		);
		return add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $params ) ), $url );
	}

	/**
	 * Does a job pass the filters applied here (those the endpoint cannot apply)?
	 *
	 * @param array $job  Normalized job.
	 * @param array $a    Clean arguments.
	 * @param array $plan From plan().
	 * @return bool
	 */
	private static function keep( array $job, array $a, array $plan ) {
		if ( $plan['remote'] && ! $job['remote'] ) {
			return false;
		}
		if ( '' !== $plan['words'] ) {
			$title = strtolower( $job['title'] );
			foreach ( preg_split( '/\s+/', strtolower( $plan['words'] ) ) as $word ) {
				if ( '' !== $word && false === strpos( $title, $word ) ) {
					return false;
				}
			}
		}
		if ( '' !== $plan['place'] && ! JEHJL_Data::place_matches( $job['location'], $plan['place'] ) ) {
			return false;
		}
		if ( $a['salary_only'] && '' === $job['salary'] ) {
			return false;
		}
		if ( $a['days'] > 0 ) {
			if ( '' === $job['posted'] ) {
				return false;
			}
			$since = gmdate( 'Y-m-d', time() - $a['days'] * DAY_IN_SECONDS );
			if ( strcmp( $job['posted'], $since ) < 0 ) {
				return false;
			}
		}
		if ( $a['entry_level'] && self::is_senior( $job['title'] ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Whether a title names a senior role (used by the entry-level filter).
	 *
	 * @param string $title Job title.
	 * @return bool
	 */
	public static function is_senior( $title ) {
		$pattern = '/\b(senior|sr\.?|lead|principal|staff|manager|director|head|vp|vice president|chief|executive|architect|supervisor|iii|iv|expert)\b/i';
		/**
		 * Filters the pattern that marks a job title as senior; the entry-level filter leaves such titles out.
		 *
		 * @param string $pattern Regular expression.
		 */
		$pattern = apply_filters( 'jehjl_senior_title_pattern', $pattern );
		return (bool) preg_match( $pattern, $title );
	}

	/**
	 * Whether this plugin filters the answer itself (then the API's total does not describe the list).
	 *
	 * @param array $a    Clean arguments.
	 * @param array $plan From plan().
	 * @return bool
	 */
	private static function has_local_filters( array $a, array $plan ) {
		return $a['salary_only'] || $a['entry_level'] || $a['days'] > 0 || $plan['remote'] || '' !== $plan['words'] || '' !== $plan['place'];
	}

	/**
	 * The same search on jobseveryhour.com, for the "See all" link.
	 *
	 * @param array  $a         Clean arguments.
	 * @param array  $plan      From plan().
	 * @param string $feed_page The page address the feed gave, if any.
	 * @param bool   $filtered  Whether filters were applied here.
	 * @return string
	 */
	public static function see_all_url( array $a, array $plan, $feed_page = '', $filtered = false ) {
		if ( '' !== $a['company'] ) {
			return '' !== $feed_page ? $feed_page : JEHJL_SITE . '/companies/' . sanitize_title( $a['company'] ) . '/';
		}
		if ( 'feed' === $plan['type'] && ! $filtered && '' !== $feed_page ) {
			return $feed_page;
		}
		$params = array();
		$words  = $a['query'];
		if ( '' !== $a['location'] ) {
			$slug = JEHJL_Data::location_slug( $a['location'] );
			if ( '' !== $slug ) {
				$params['loc'] = $slug;
			} else {
				// A place without its own page on the site: searched as words, as this plugin does.
				$words = trim( $words . ' ' . $a['location'] );
			}
		}
		if ( '' !== $words ) {
			$params = array( 'q' => $words ) + $params;
		}
		if ( '' !== $a['category'] && '' === $a['query'] ) {
			$params['cat'] = sanitize_title( $a['category'] );
		}
		if ( $a['remote'] ) {
			$params['remote'] = '1';
		}
		if ( $a['entry_level'] ) {
			$params['entry'] = '1';
		}
		if ( $a['salary_only'] ) {
			$params['sal'] = '1';
		}
		if ( $a['days'] > 0 ) {
			$params['age'] = (string) $a['days'];
		}
		return add_query_arg( array_map( 'rawurlencode', $params ), JEHJL_SITE . '/jobs/' );
	}

	/**
	 * One answer, from the cache when it is there.
	 *
	 * @param string $url     Request address.
	 * @param bool   $visitor Whether a visitor typed this search (kept only for the cache time, and rate limited harder).
	 * @return array|WP_Error Compact answer (see compact()).
	 */
	public static function get( $url, $visitor = false ) {
		$key   = self::key( $url );
		$ttl   = JEHJL_Settings::cache_ttl();
		$entry = get_transient( $key );

		if ( is_array( $entry ) && isset( $entry['t'], $entry['d'] ) && is_array( $entry['d'] ) ) {
			$age = time() - (int) $entry['t'];
			if ( $age < $ttl ) {
				return $entry['d'];
			}
			// Stale: show it now and refresh it in the background. Only a copy far past its time is refreshed in place
			// (a site whose WP-Cron does not run); if that fails, the old copy is still shown.
			if ( $age < 4 * $ttl ) {
				self::refresh_later( $url );
				return $entry['d'];
			}
			$fresh = self::fetch_and_store( $url, $visitor );
			return is_wp_error( $fresh ) ? $entry['d'] : $fresh;
		}
		return self::fetch_and_store( $url, $visitor );
	}

	/**
	 * Asks the API and keeps the answer.
	 *
	 * @param string $url     Request address.
	 * @param bool   $visitor Visitor search.
	 * @return array|WP_Error
	 */
	private static function fetch_and_store( $url, $visitor ) {
		$key  = self::key( $url );
		$fail = 'jehjl_f_' . md5( $url );
		if ( get_transient( $fail ) ) {
			return new WP_Error( 'jehjl_backoff', __( 'Jobs could not be loaded a moment ago; the next try is in a few minutes.', 'jobseveryhour-job-listings' ) );
		}
		if ( ! self::allow_request( $visitor ) ) {
			return new WP_Error( 'jehjl_busy', __( 'Too many new job searches in the last minute; please try again shortly.', 'jobseveryhour-job-listings' ) );
		}
		$data = self::fetch( $url );
		if ( is_wp_error( $data ) && 'jehjl_not_found' === $data->get_error_code() ) {
			// A company or place without a feed: remember "no jobs" like any answer, so it is not asked again and again.
			$data = array(
				'total' => 0,
				'page'  => '',
				'raw'   => 0,
				'jobs'  => array(),
			);
		}
		if ( is_wp_error( $data ) ) {
			set_transient( $fail, 1, 5 * MINUTE_IN_SECONDS );
			return $data;
		}
		$ttl = JEHJL_Settings::cache_ttl();
		set_transient(
			$key,
			array(
				't' => time(),
				'd' => $data,
			),
			$visitor ? $ttl : max( self::STALE_KEEP, 4 * $ttl )
		);
		return $data;
	}

	/**
	 * A site-wide cap on requests that are not answered from the cache, so a burst of visitor searches cannot flood the API.
	 *
	 * @param bool $visitor Visitor search.
	 * @return bool
	 */
	private static function allow_request( $visitor ) {
		$limit = $visitor ? 20 : 60;
		/**
		 * Filters how many uncached requests may be sent to jobseveryhour.com per minute.
		 *
		 * @param int  $limit   Requests per minute.
		 * @param bool $visitor Whether the request comes from a visitor's search.
		 */
		$limit  = (int) apply_filters( 'jehjl_requests_per_minute', $limit, $visitor );
		$bucket = 'jehjl_rate_' . ( $visitor ? 'v' : 'a' );
		$minute = (int) floor( time() / 60 );
		$state  = get_transient( $bucket );
		if ( ! is_array( $state ) || ! isset( $state['m'], $state['n'] ) || (int) $state['m'] !== $minute ) {
			$state = array(
				'm' => $minute,
				'n' => 0,
			);
		}
		if ( $state['n'] >= $limit ) {
			return false;
		}
		++$state['n'];
		set_transient( $bucket, $state, 2 * MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * Refreshes a stale answer on the next WP-Cron run, once.
	 *
	 * @param string $url Request address.
	 */
	private static function refresh_later( $url ) {
		$lock = 'jehjl_l_' . md5( $url );
		if ( get_transient( $lock ) ) {
			return;
		}
		set_transient( $lock, 1, 10 * MINUTE_IN_SECONDS );
		if ( ! wp_next_scheduled( 'jehjl_refresh', array( $url ) ) ) {
			wp_schedule_single_event( time(), 'jehjl_refresh', array( $url ) );
		}
	}

	/**
	 * WP-Cron: refreshes one answer.
	 *
	 * @param string $url Request address.
	 */
	public static function refresh( $url ) {
		$url = (string) $url;
		if ( 0 !== strpos( $url, JEHJL_SITE . '/api/' ) ) {
			return;
		}
		// On failure the lock stays until it runs out (10 minutes), so a down API is not asked again on every page view.
		if ( ! is_wp_error( self::fetch_and_store( $url, false ) ) ) {
			delete_transient( 'jehjl_l_' . md5( $url ) );
		}
	}

	/**
	 * One HTTP request to the API.
	 *
	 * @param string $url Request address.
	 * @return array|WP_Error Compact answer.
	 */
	private static function fetch( $url ) {
		$response = wp_safe_remote_get(
			$url,
			array(
				/**
				 * Filters how many seconds a request to jobseveryhour.com may take.
				 *
				 * @param int $seconds Timeout.
				 */
				'timeout'             => (int) apply_filters( 'jehjl_request_timeout', 8 ),
				'redirection'         => 2,
				'limit_response_size' => 8 * MB_IN_BYTES,
				'user-agent'          => 'JobsEveryHour-Job-Listings/' . JEHJL_VERSION . ' (WordPress; ' . home_url( '/' ) . ')',
				'headers'             => array( 'Accept' => 'application/json' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 404 === $code ) {
			return new WP_Error( 'jehjl_not_found', __( 'No such list on jobseveryhour.com.', 'jobseveryhour-job-listings' ) );
		}
		if ( 200 !== $code ) {
			/* translators: %d: HTTP status code. */
			return new WP_Error( 'jehjl_http', sprintf( __( 'jobseveryhour.com answered with status %d.', 'jobseveryhour-job-listings' ), $code ) );
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || ! isset( $body['jobs'] ) || ! is_array( $body['jobs'] ) ) {
			return new WP_Error( 'jehjl_bad_answer', __( 'jobseveryhour.com sent an answer that could not be read.', 'jobseveryhour-job-listings' ) );
		}
		return self::compact( $body );
	}

	/**
	 * Keeps only what is shown, already cleaned, so the cache stays small.
	 *
	 * @param array $body Decoded answer.
	 * @return array{total:int,page:string,raw:int,jobs:array}
	 */
	public static function compact( array $body ) {
		$jobs = array();
		foreach ( array_slice( $body['jobs'], 0, self::MAX_KEEP ) as $raw ) {
			$job = self::normalize_job( $raw );
			if ( $job ) {
				$jobs[] = $job;
			}
		}
		$page = isset( $body['url'] ) && is_string( $body['url'] ) && 0 === strpos( $body['url'], JEHJL_SITE . '/' ) ? esc_url_raw( $body['url'] ) : '';
		return array(
			'total' => isset( $body['total'] ) ? absint( $body['total'] ) : count( $jobs ),
			'page'  => $page,
			'raw'   => count( $body['jobs'] ),
			'jobs'  => $jobs,
		);
	}

	/**
	 * One job as this plugin shows it, or null when it cannot be linked to its page.
	 *
	 * @param mixed $raw Job from the API.
	 * @return array|null
	 */
	public static function normalize_job( $raw ) {
		if ( ! is_array( $raw ) ) {
			return null;
		}
		$slug = '';
		if ( isset( $raw['url'] ) && is_string( $raw['url'] ) && preg_match( '#^https://jobseveryhour\.com/job/([a-z0-9][a-z0-9-]{0,199})/?$#', $raw['url'], $m ) ) {
			$slug = $m[1];
		} elseif ( isset( $raw['slug'] ) && is_string( $raw['slug'] ) && preg_match( '/^[a-z0-9][a-z0-9-]{0,199}$/', $raw['slug'] ) ) {
			$slug = $raw['slug'];
		}
		$title = self::text( isset( $raw['title'] ) ? $raw['title'] : '', 200 );
		if ( '' === $slug || '' === $title ) {
			return null;
		}
		$posted = isset( $raw['posted'] ) && is_string( $raw['posted'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}/', $raw['posted'] ) ? substr( $raw['posted'], 0, 10 ) : '';
		return array(
			'slug'     => $slug,
			'url'      => JEHJL_SITE . '/job/' . $slug . '/',
			'title'    => $title,
			'company'  => self::text( isset( $raw['company'] ) ? $raw['company'] : '', 120 ),
			'location' => self::text( isset( $raw['location'] ) ? $raw['location'] : '', 300 ),
			'remote'   => ! empty( $raw['remote'] ),
			'salary'   => self::text( isset( $raw['salary'] ) ? $raw['salary'] : '', 60 ),
			'posted'   => $posted,
			'category' => self::text( isset( $raw['category'] ) ? $raw['category'] : '', 60 ),
		);
	}

	/**
	 * Plain one-line text.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $max   Longest length kept.
	 * @return string
	 */
	private static function text( $value, $max ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $value ) ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
	}

	/**
	 * A direct request, for the "Test connection" button: no cache.
	 *
	 * @return array{ok:bool,ms:int,total:int,message:string}
	 */
	public static function test() {
		$start = microtime( true );
		$data  = self::fetch( JEHJL_SITE . '/api/v1/latest.json' );
		$ms    = (int) round( ( microtime( true ) - $start ) * 1000 );
		if ( is_wp_error( $data ) ) {
			return array(
				'ok'      => false,
				'ms'      => $ms,
				'total'   => 0,
				'message' => $data->get_error_message(),
			);
		}
		return array(
			'ok'      => true,
			'ms'      => $ms,
			'total'   => (int) $data['total'],
			'message' => '',
		);
	}

	/**
	 * Deletes every cached answer (the "Clear cache" button, and uninstall).
	 */
	public static function clear_cache() {
		global $wpdb;
		// Transients have no "delete by prefix" function; this is the documented way to remove a plugin's own.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_jehjl_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_jehjl_' ) . '%'
			)
		);
		// With a persistent object cache the transients are not in the table: a new generation makes every old key unused.
		update_option( 'jehjl_cache_gen', (int) get_option( 'jehjl_cache_gen', 0 ) + 1 );
	}

	/**
	 * The cache key of one request address.
	 *
	 * @param string $url Request address.
	 * @return string
	 */
	private static function key( $url ) {
		return 'jehjl_c_' . md5( (int) get_option( 'jehjl_cache_gen', 0 ) . '|' . $url );
	}
}
