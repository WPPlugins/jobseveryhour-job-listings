<?php
/**
 * The one renderer behind the shortcode, the block, the classic widget and the Elementor widget.
 *
 * @package JobsEveryHour_Job_Listings
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns arguments into the HTML of a job list.
 */
class JEHJL_Renderer {

	/**
	 * Lists rendered on this request; the second and later ones get their own address parameters.
	 *
	 * @var int
	 */
	private static $instance = 0;

	/**
	 * Whether the place suggestions (datalist) were printed on this page.
	 *
	 * @var bool
	 */
	private static $datalist_done = false;

	/**
	 * The place the list asks for: of a job's several places, the one that matches is shown first.
	 *
	 * @var string
	 */
	private static $place_hint = '';

	/**
	 * Reads a yes/no value written in any usual way ("1", "true", "yes", true).
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	public static function to_bool( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( is_numeric( $value ) ) {
			return (int) $value > 0;
		}
		return in_array( strtolower( trim( (string) $value ) ), array( 'true', 'yes', 'on' ), true );
	}

	/**
	 * Shortcode attributes to arguments. Accepts q or query, location or where, count or limit.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return array
	 */
	public static function from_shortcode( $atts ) {
		$atts = is_array( $atts ) ? $atts : array();
		$map  = array(
			'q'          => 'query',
			'query'      => 'query',
			'keywords'   => 'query',
			'location'   => 'location',
			'where'      => 'location',
			'company'    => 'company',
			'category'   => 'category',
			'remote'     => 'remote',
			'count'      => 'count',
			'limit'      => 'count',
			'layout'     => 'layout',
			'columns'    => 'columns',
			'salary'     => 'salary_only',
			'entry'      => 'entry_level',
			'days'       => 'days',
			'sort'       => 'sort',
			'search'     => 'show_search',
			'pagination' => 'pagination',
			'see_all'    => 'see_all',
		);
		$out  = array();
		foreach ( $atts as $key => $value ) {
			$key = strtolower( (string) $key );
			if ( isset( $map[ $key ] ) ) {
				$out[ $map[ $key ] ] = $value;
			}
		}
		return $out;
	}

	/**
	 * Block attributes (camelCase) to arguments.
	 *
	 * @param array $attributes Block attributes.
	 * @return array
	 */
	public static function from_block( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		$map        = array(
			'query'      => 'query',
			'location'   => 'location',
			'company'    => 'company',
			'category'   => 'category',
			'remote'     => 'remote',
			'count'      => 'count',
			'layout'     => 'layout',
			'columns'    => 'columns',
			'salaryOnly' => 'salary_only',
			'entryLevel' => 'entry_level',
			'days'       => 'days',
			'sort'       => 'sort',
			'showSearch' => 'show_search',
			'pagination' => 'pagination',
			'seeAll'     => 'see_all',
		);
		$out        = array();
		foreach ( $map as $from => $to ) {
			if ( array_key_exists( $from, $attributes ) ) {
				$out[ $to ] = $attributes[ $from ];
			}
		}
		return $out;
	}

	/**
	 * Cleans arguments and fills what is missing from the settings.
	 *
	 * @param array $atts Arguments with the internal names.
	 * @return array
	 */
	public static function normalize( array $atts ) {
		$s   = JEHJL_Settings::get();
		$get = static function ( $key, $fallback ) use ( $atts ) {
			return ( isset( $atts[ $key ] ) && '' !== $atts[ $key ] && null !== $atts[ $key ] ) ? $atts[ $key ] : $fallback;
		};

		$category = sanitize_title( (string) $get( 'category', '' ) );
		$a        = array(
			'query'       => JEHJL_Settings::clean_text( $get( 'query', '' ), 100 ),
			'location'    => JEHJL_Settings::clean_text( $get( 'location', '' ), 80 ),
			'company'     => JEHJL_Settings::clean_text( $get( 'company', '' ), 80 ),
			'category'    => array_key_exists( $category, JEHJL_Data::categories() ) ? $category : '',
			'remote'      => self::to_bool( $get( 'remote', false ) ),
			'count'       => max( 1, min( 50, absint( $get( 'count', $s['count'] ) ) ) ),
			'layout'      => (string) $get( 'layout', $s['layout'] ),
			'columns'     => max( 1, min( 3, absint( $get( 'columns', $s['columns'] ) ) ) ),
			'salary_only' => self::to_bool( $get( 'salary_only', false ) ),
			'entry_level' => self::to_bool( $get( 'entry_level', false ) ),
			'days'        => absint( $get( 'days', 0 ) ),
			'sort'        => 'relevance' === $get( 'sort', 'newest' ) ? 'relevance' : 'newest',
			'show_search' => self::to_bool( $get( 'show_search', false ) ),
			'pagination'  => (string) $get( 'pagination', 'none' ),
			'see_all'     => self::to_bool( $get( 'see_all', $s['see_all'] ) ),
			'page'        => max( 1, min( 20, absint( $get( 'page', 1 ) ) ) ),
			'visitor'     => self::to_bool( $get( 'visitor', false ) ),
		);
		if ( ! array_key_exists( $a['layout'], JEHJL_Settings::layouts() ) ) {
			$a['layout'] = $s['layout'];
		}
		if ( ! array_key_exists( $a['pagination'], JEHJL_Settings::paginations() ) ) {
			$a['pagination'] = 'none';
		}
		if ( ! array_key_exists( $a['days'], JEHJL_Settings::day_choices() ) ) {
			$a['days'] = 0;
		}
		// Nothing chosen at all: the default search from Settings > Job Listings.
		if ( '' === $a['query'] && '' === $a['location'] && '' === $a['company'] && '' === $a['category'] && ! $a['remote'] ) {
			$a['query']    = $s['query'];
			$a['location'] = $s['location'];
		}
		self::read_remote_place( $a );
		return $a;
	}

	/**
	 * "Remote" or "Anywhere" typed as a place means remote jobs.
	 *
	 * @param array $a Arguments, changed in place.
	 */
	private static function read_remote_place( array &$a ) {
		if ( in_array( strtolower( $a['location'] ), array( 'remote', 'anywhere', 'worldwide', 'work from home' ), true ) ) {
			$a['remote']   = true;
			$a['location'] = '';
		}
	}

	/**
	 * Names of this list's address parameters (search form and pages).
	 *
	 * @param int $instance Number of the list on the page.
	 * @return array<string,string>
	 */
	private static function param_names( $instance ) {
		$sfx = $instance > 1 ? '_' . $instance : '';
		return array(
			'go'     => 'jeh_go' . $sfx,
			'q'      => 'jeh_q' . $sfx,
			'where'  => 'jeh_where' . $sfx,
			'remote' => 'jeh_remote' . $sfx,
			'page'   => 'jeh_page' . $sfx,
		);
	}

	/**
	 * One address parameter, cleaned.
	 *
	 * @param string $name Parameter.
	 * @param int    $max  Longest length kept.
	 * @return string|null Null when the parameter is not in the address.
	 */
	private static function param( $name, $max = 100 ) {
		// A public, read-only search: the values only choose which public jobs are shown, so there is no nonce to check.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET[ $name ] ) || ! is_string( $_GET[ $name ] ) ) {
			return null;
		}
		return JEHJL_Settings::clean_text( sanitize_text_field( wp_unslash( $_GET[ $name ] ) ), $max );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * The HTML of one job list.
	 *
	 * @param array  $atts    Arguments with the internal names (see normalize()).
	 * @param string $wrapper Extra attributes for the outer element (the block's wrapper attributes), already escaped.
	 * @return string
	 */
	public static function render( array $atts, $wrapper = '' ) {
		++self::$instance;
		$n     = self::$instance;
		$a     = self::normalize( $atts );
		$names = self::param_names( $n );
		$s     = JEHJL_Settings::get();
		$rest  = defined( 'REST_REQUEST' ) && REST_REQUEST;

		if ( $a['show_search'] && ! $rest && null !== self::param( $names['go'] ) ) {
			$a['query']    = (string) self::param( $names['q'] );
			$a['location'] = (string) self::param( $names['where'], 80 );
			$a['remote']   = null !== self::param( $names['remote'] );
			$a['visitor']  = true;
			self::read_remote_place( $a );
		}
		if ( 'none' !== $a['pagination'] && ! $rest ) {
			$page      = self::param( $names['page'], 3 );
			$a['page'] = null !== $page ? max( 1, min( 20, absint( $page ) ) ) : 1;
		}

		wp_enqueue_style( 'jehjl-front' );
		if ( 'loadmore' === $a['pagination'] ) {
			wp_enqueue_script( 'jehjl-front' );
		}

		$result  = JEHJL_API::jobs( $a );
		$classes = array( 'jehjl', 'jehjl--' . $a['layout'] );
		if ( 'cards' === $a['layout'] ) {
			$classes[] = 'jehjl--cols-' . $a['columns'];
		}
		if ( ! $s['avatars'] ) {
			$classes[] = 'jehjl--no-avatars';
		}

		$args_for_more = array_intersect_key( $a, array_flip( array( 'query', 'location', 'company', 'category', 'remote', 'count', 'layout', 'salary_only', 'entry_level', 'days', 'sort', 'visitor' ) ) );

		ob_start();
		if ( '' !== $wrapper ) {
			echo '<div ' . $wrapper . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() output, escaped by core.
		}
		$json = (string) wp_json_encode( $args_for_more );
		if ( 'loadmore' === $a['pagination'] ) {
			// The "Load more" request may only ask for the list rendered here: its arguments are signed with the site's salt.
			printf(
				'<div class="%1$s" id="jehjl-%2$d" data-jehjl-args="%3$s" data-jehjl-sig="%4$s">',
				esc_attr( implode( ' ', $classes ) ),
				(int) $n,
				esc_attr( $json ),
				esc_attr( self::sign( $json ) )
			);
		} else {
			printf( '<div class="%1$s" id="jehjl-%2$d">', esc_attr( implode( ' ', $classes ) ), (int) $n );
		}

		if ( $a['show_search'] ) {
			self::search_form( $a, $names, $n );
		}

		if ( $a['show_search'] && empty( $result['error'] ) ) {
			echo '<p class="jehjl-summary" role="status">' . esc_html( self::summary( $a, $result ) ) . '</p>';
		}

		if ( ! empty( $result['jobs'] ) ) {
			self::items( $result['jobs'], $a, true );
		} elseif ( ! empty( $result['error'] ) ) {
			echo '<p class="jehjl-notice">' . esc_html__( 'Job listings are not available at the moment. Please check back soon.', 'jobseveryhour-job-listings' );
			if ( current_user_can( 'edit_posts' ) ) {
				/* translators: %s: error message. Shown to editors only. */
				echo ' <small class="jehjl-admin-note">' . esc_html( sprintf( __( '(Editors only: %s)', 'jobseveryhour-job-listings' ), $result['error']->get_error_message() ) ) . '</small>';
			}
			echo '</p>';
		} elseif ( $a['page'] > 1 ) {
			echo '<p class="jehjl-notice">' . esc_html__( 'No more jobs on this page. The full list is on Jobs Every Hour.', 'jobseveryhour-job-listings' ) . '</p>';
		} else {
			echo '<p class="jehjl-notice">' . esc_html__( 'No open jobs match this search right now. Try fewer words or another place.', 'jobseveryhour-job-listings' ) . '</p>';
		}

		if ( ! empty( $result['jobs'] ) && 'none' !== $a['pagination'] ) {
			self::pagination( $a, $result, $names );
		}

		$footer = '';
		if ( $a['see_all'] && empty( $result['error'] ) ) {
			$footer .= sprintf(
				'<a class="jehjl-see-all" href="%1$s"%2$s>%3$s<span aria-hidden="true"> &rarr;</span>%4$s</a>',
				esc_url( $result['see_all'] ),
				$s['new_tab'] ? ' target="_blank" rel="noopener"' : '',
				esc_html( self::see_all_text( $a, $result ) ),
				$s['new_tab'] ? '<span class="jehjl-sr"> ' . esc_html__( '(opens in a new tab)', 'jobseveryhour-job-listings' ) . '</span>' : ''
			);
		}
		if ( $s['credit'] ) {
			$footer .= sprintf(
				'<span class="jehjl-credit">%s</span>',
				sprintf(
					/* translators: %s: link to Jobs Every Hour. */
					esc_html__( 'Jobs by %s', 'jobseveryhour-job-listings' ),
					'<a href="' . esc_url( JEHJL_SITE . '/' ) . '">Jobs Every Hour</a>'
				)
			);
		}
		if ( '' !== $footer ) {
			echo '<p class="jehjl-footer">' . $footer . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts.
		}

		echo '</div>';
		if ( '' !== $wrapper ) {
			echo '</div>';
		}
		return (string) ob_get_clean();
	}

	/**
	 * Signature of a list's arguments, so "Load more" cannot be used to send arbitrary searches.
	 *
	 * @param string $json Arguments as JSON.
	 * @return string
	 */
	public static function sign( $json ) {
		return substr( wp_hash( 'jehjl|' . $json, 'nonce' ), 0, 20 );
	}

	/**
	 * Only the jobs of one page (for "Load more").
	 *
	 * @param array $atts Arguments.
	 * @param int   $page Page number.
	 * @return array{html:string,more:bool,count:int}
	 */
	public static function render_page( array $atts, $page ) {
		$atts['page'] = $page;
		$a            = self::normalize( $atts );
		$result = JEHJL_API::jobs( $a );
		ob_start();
		self::items( $result['jobs'], $a, false );
		return array(
			'html'  => (string) ob_get_clean(),
			'more'  => (bool) $result['more'],
			'count' => count( $result['jobs'] ),
		);
	}

	/**
	 * The search form: a plain GET form, answered on the server, no JavaScript.
	 *
	 * @param array $a     Arguments.
	 * @param array $names Address parameter names.
	 * @param int   $n     Number of the list on the page.
	 */
	private static function search_form( array $a, array $names, $n ) {
		$request = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$action  = strtok( $request, '?' );
		$id      = 'jehjl-' . $n;

		echo '<form class="jehjl-search" role="search" method="get" action="' . esc_url( $action ) . '">';
		// A GET form drops the query string of its action, so the page's own parameters (?page_id=2 and the like) go along.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only public search, see param().
		$current = map_deep( wp_unslash( $_GET ), 'sanitize_text_field' );
		foreach ( array_slice( $current, 0, 12, true ) as $key => $value ) {
			if ( ! is_string( $key ) || ! is_string( $value ) || in_array( $key, $names, true ) || ! preg_match( '/^[A-Za-z0-9_-]{1,40}$/', $key ) || strlen( $value ) > 200 ) {
				continue;
			}
			echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '">';
		}
		echo '<input type="hidden" name="' . esc_attr( $names['go'] ) . '" value="1">';

		echo '<div class="jehjl-field jehjl-field--q"><label for="' . esc_attr( $id . '-q' ) . '">' . esc_html__( 'What', 'jobseveryhour-job-listings' ) . '</label>';
		echo '<input type="search" id="' . esc_attr( $id . '-q' ) . '" name="' . esc_attr( $names['q'] ) . '" value="' . esc_attr( $a['query'] ) . '" placeholder="' . esc_attr__( 'Job title, skill or company', 'jobseveryhour-job-listings' ) . '" maxlength="100" autocomplete="off"></div>';

		echo '<div class="jehjl-field jehjl-field--where"><label for="' . esc_attr( $id . '-where' ) . '">' . esc_html__( 'Where', 'jobseveryhour-job-listings' ) . '</label>';
		echo '<input type="text" id="' . esc_attr( $id . '-where' ) . '" name="' . esc_attr( $names['where'] ) . '" value="' . esc_attr( $a['location'] ) . '" placeholder="' . esc_attr__( 'City, state or country', 'jobseveryhour-job-listings' ) . '" maxlength="80" list="jehjl-places" autocomplete="off"></div>';

		echo '<div class="jehjl-field jehjl-field--remote"><label class="jehjl-check"><input type="checkbox" name="' . esc_attr( $names['remote'] ) . '" value="1"' . checked( $a['remote'], true, false ) . '> ' . esc_html__( 'Remote only', 'jobseveryhour-job-listings' ) . '</label></div>';

		echo '<div class="jehjl-field jehjl-field--submit"><button type="submit" class="jehjl-button wp-element-button">' . esc_html__( 'Search jobs', 'jobseveryhour-job-listings' ) . '</button></div>';
		echo '</form>';

		if ( ! self::$datalist_done ) {
			self::$datalist_done = true;
			echo '<datalist id="jehjl-places">';
			foreach ( JEHJL_Data::locations() as $name ) {
				echo '<option value="' . esc_attr( $name ) . '"></option>';
			}
			echo '</datalist>';
		}
	}

	/**
	 * What the list holds, in words: "remote “nurse” jobs at Stripe in Texas".
	 *
	 * @param array $a Arguments.
	 * @return string
	 */
	private static function phrase( array $a ) {
		$what = $a['query'];
		if ( '' === $what && '' === $a['company'] && '' !== $a['category'] ) {
			$categories = JEHJL_Data::categories();
			$what       = isset( $categories[ $a['category'] ] ) ? $categories[ $a['category'] ] : '';
		}
		if ( '' !== $what ) {
			/* translators: %s: search words or category. */
			$phrase = $a['remote'] ? sprintf( __( 'remote “%s” jobs', 'jobseveryhour-job-listings' ), $what ) : sprintf( __( '“%s” jobs', 'jobseveryhour-job-listings' ), $what );
		} else {
			$phrase = $a['remote'] ? __( 'remote jobs', 'jobseveryhour-job-listings' ) : __( 'jobs', 'jobseveryhour-job-listings' );
		}
		if ( '' !== $a['company'] ) {
			/* translators: 1: "jobs" phrase, 2: company. */
			$phrase = sprintf( __( '%1$s at %2$s', 'jobseveryhour-job-listings' ), $phrase, $a['company'] );
		}
		if ( '' !== $a['location'] ) {
			/* translators: 1: "jobs" phrase, 2: place. */
			$phrase = sprintf( __( '%1$s in %2$s', 'jobseveryhour-job-listings' ), $phrase, $a['location'] );
		}
		return $phrase;
	}

	/**
	 * The line above the results when the search form is on.
	 *
	 * @param array $a      Arguments.
	 * @param array $result From JEHJL_API::jobs().
	 * @return string
	 */
	private static function summary( array $a, array $result ) {
		if ( empty( $result['jobs'] ) ) {
			return __( 'No matching jobs', 'jobseveryhour-job-listings' );
		}
		if ( null !== $result['total'] && $result['total'] > 0 ) {
			/* translators: 1: number of jobs, 2: what they are, e.g. "“nurse” jobs in Texas". */
			return sprintf( __( '%1$s open %2$s', 'jobseveryhour-job-listings' ), number_format_i18n( $result['total'] ), self::phrase( $a ) );
		}
		/* translators: %s: what the jobs are, e.g. "“nurse” jobs in Texas". */
		return sprintf( __( 'Newest %s', 'jobseveryhour-job-listings' ), self::phrase( $a ) );
	}

	/**
	 * Words of the "See all" link.
	 *
	 * @param array $a      Arguments.
	 * @param array $result From JEHJL_API::jobs().
	 * @return string
	 */
	private static function see_all_text( array $a, array $result ) {
		if ( null !== $result['total'] && $result['total'] > count( $result['jobs'] ) ) {
			/* translators: 1: number of jobs, 2: what they are, e.g. "“nurse” jobs in Texas". */
			return sprintf( __( 'See all %1$s %2$s', 'jobseveryhour-job-listings' ), number_format_i18n( $result['total'] ), self::phrase( $a ) );
		}
		/* translators: %s: what the jobs are, e.g. "“nurse” jobs in Texas". */
		return sprintf( __( 'See all %s', 'jobseveryhour-job-listings' ), self::phrase( $a ) );
	}

	/**
	 * The jobs themselves, in the chosen layout.
	 *
	 * @param array $jobs      Jobs.
	 * @param array $a         Arguments.
	 * @param bool  $container Whether to print the list element around the jobs.
	 */
	private static function items( array $jobs, array $a, $container ) {
		$s                = JEHJL_Settings::get();
		self::$place_hint = $a['location'];
		if ( 'table' === $a['layout'] ) {
			if ( $container ) {
				echo '<div class="jehjl-table-wrap"><table class="jehjl-table"><thead><tr>';
				echo '<th scope="col">' . esc_html__( 'Job', 'jobseveryhour-job-listings' ) . '</th>';
				echo '<th scope="col">' . esc_html__( 'Location', 'jobseveryhour-job-listings' ) . '</th>';
				echo '<th scope="col">' . esc_html__( 'Salary', 'jobseveryhour-job-listings' ) . '</th>';
				if ( 'none' !== $s['date_style'] ) {
					echo '<th scope="col">' . esc_html__( 'Posted', 'jobseveryhour-job-listings' ) . '</th>';
				}
				echo '</tr></thead><tbody class="jehjl-items">';
			}
			foreach ( $jobs as $job ) {
				self::table_row( $job, $s );
			}
			if ( $container ) {
				echo '</tbody></table></div>';
			}
			return;
		}
		if ( $container ) {
			echo '<ul class="jehjl-items" role="list">';
		}
		foreach ( $jobs as $job ) {
			if ( 'compact' === $a['layout'] ) {
				self::compact_item( $job, $s );
			} else {
				self::item( $job, $s );
			}
		}
		if ( $container ) {
			echo '</ul>';
		}
	}

	/**
	 * One job in the list and card layouts.
	 *
	 * @param array $job Job.
	 * @param array $s   Settings.
	 */
	private static function item( array $job, array $s ) {
		$date = self::date_label( $job['posted'], $s['date_style'] );
		echo '<li class="jehjl-job">';
		if ( $s['avatars'] ) {
			// Ten colors that all carry white text at 4.5:1 or more; the company name picks one, so it keeps its color.
			$colors = array( '#15803d', '#2563eb', '#7c3aed', '#be185d', '#c2410c', '#0e7490', '#4f46e5', '#b45309', '#0f766e', '#475569' );
			printf(
				'<span class="jehjl-avatar" aria-hidden="true" style="--jehjl-avatar:%1$s">%2$s</span>',
				esc_attr( $colors[ absint( crc32( strtolower( $job['company'] ) ) ) % count( $colors ) ] ),
				esc_html( self::initial( $job['company'] ) )
			);
		}
		echo '<div class="jehjl-body">';
		self::title_link( $job, $s );
		$meta = array();
		if ( '' !== $job['company'] ) {
			$meta[] = '<span class="jehjl-company">' . esc_html( $job['company'] ) . '</span>';
		}
		if ( '' !== $job['location'] ) {
			$meta[] = '<span class="jehjl-location">' . esc_html( self::place( $job['location'] ) ) . '</span>';
		}
		if ( $meta ) {
			echo '<p class="jehjl-meta">' . implode( '<span class="jehjl-dot" aria-hidden="true"> · </span>', $meta ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}
		$tags = self::badges( $job );
		if ( '' !== $date ) {
			$tags .= '<time class="jehjl-date" datetime="' . esc_attr( $job['posted'] ) . '"><span class="jehjl-sr">' . esc_html__( 'Posted', 'jobseveryhour-job-listings' ) . ' </span>' . esc_html( $date ) . '</time>';
		}
		if ( '' !== $tags ) {
			echo '<p class="jehjl-tags">' . $tags . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in badges() and above.
		}
		echo '</div></li>';
	}

	/**
	 * One job in the compact layout.
	 *
	 * @param array $job Job.
	 * @param array $s   Settings.
	 */
	private static function compact_item( array $job, array $s ) {
		echo '<li class="jehjl-job">';
		self::title_link( $job, $s );
		$meta = array_filter( array( $job['company'], '' !== $job['location'] ? self::place( $job['location'] ) : '' ) );
		if ( $job['remote'] && false === stripos( $job['location'], 'remote' ) ) {
			$meta[] = __( 'Remote', 'jobseveryhour-job-listings' );
		}
		if ( $meta ) {
			echo '<span class="jehjl-meta">' . esc_html( implode( ' · ', $meta ) ) . '</span>';
		}
		echo '</li>';
	}

	/**
	 * One job in the table layout.
	 *
	 * @param array $job Job.
	 * @param array $s   Settings.
	 */
	private static function table_row( array $job, array $s ) {
		echo '<tr class="jehjl-job"><td class="jehjl-cell-title" data-label="' . esc_attr__( 'Job', 'jobseveryhour-job-listings' ) . '">';
		self::title_link( $job, $s );
		if ( $job['remote'] ) {
			echo ' <span class="jehjl-badge jehjl-badge--remote">' . esc_html__( 'Remote', 'jobseveryhour-job-listings' ) . '</span>';
		}
		if ( '' !== $job['company'] ) {
			echo '<span class="jehjl-meta jehjl-company">' . esc_html( $job['company'] ) . '</span>';
		}
		echo '</td>';
		echo '<td data-label="' . esc_attr__( 'Location', 'jobseveryhour-job-listings' ) . '">' . esc_html( self::place( $job['location'] ) ) . '</td>';
		echo '<td class="jehjl-cell-salary" data-label="' . esc_attr__( 'Salary', 'jobseveryhour-job-listings' ) . '">' . ( '' !== $job['salary'] ? esc_html( $job['salary'] ) : '<span title="' . esc_attr__( 'Not listed', 'jobseveryhour-job-listings' ) . '">&mdash;</span>' ) . '</td>';
		if ( 'none' !== $s['date_style'] ) {
			$date = self::date_label( $job['posted'], $s['date_style'] );
			echo '<td class="jehjl-cell-date" data-label="' . esc_attr__( 'Posted', 'jobseveryhour-job-listings' ) . '">' . ( '' !== $date ? '<time datetime="' . esc_attr( $job['posted'] ) . '">' . esc_html( $date ) . '</time>' : '&mdash;' ) . '</td>';
		}
		echo '</tr>';
	}

	/**
	 * The link to the job's page on jobseveryhour.com.
	 *
	 * @param array $job Job.
	 * @param array $s   Settings.
	 */
	private static function title_link( array $job, array $s ) {
		printf(
			'<a class="jehjl-title" href="%1$s"%2$s>%3$s%4$s</a>',
			esc_url( $job['url'] ),
			$s['new_tab'] ? ' target="_blank" rel="noopener"' : '',
			esc_html( $job['title'] ),
			$s['new_tab'] ? '<span class="jehjl-sr"> ' . esc_html__( '(opens in a new tab)', 'jobseveryhour-job-listings' ) . '</span>' : ''
		);
	}

	/**
	 * Remote, salary and "new" badges.
	 *
	 * @param array $job Job.
	 * @return string Escaped HTML.
	 */
	private static function badges( array $job ) {
		$html = '';
		if ( '' !== $job['posted'] && strcmp( $job['posted'], gmdate( 'Y-m-d', time() - 2 * DAY_IN_SECONDS ) ) >= 0 ) {
			$html .= '<span class="jehjl-badge jehjl-badge--new">' . esc_html__( 'New', 'jobseveryhour-job-listings' ) . '</span>';
		}
		if ( $job['remote'] ) {
			$html .= '<span class="jehjl-badge jehjl-badge--remote">' . esc_html__( 'Remote', 'jobseveryhour-job-listings' ) . '</span>';
		}
		if ( '' !== $job['salary'] ) {
			$html .= '<span class="jehjl-badge jehjl-badge--salary"><span class="jehjl-sr">' . esc_html__( 'Salary:', 'jobseveryhour-job-listings' ) . ' </span>' . esc_html( $job['salary'] ) . '</span>';
		}
		return $html;
	}

	/**
	 * Pages: previous / next links, or a "Load more" link that works without JavaScript too.
	 *
	 * @param array $a      Arguments.
	 * @param array $result From JEHJL_API::jobs().
	 * @param array $names  Address parameter names.
	 */
	private static function pagination( array $a, array $result, array $names ) {
		$page = $a['page'];
		if ( 'loadmore' === $a['pagination'] ) {
			if ( $result['more'] ) {
				printf(
					'<p class="jehjl-more-wrap"><a class="jehjl-more" href="%1$s" data-jehjl-next="%2$d">%3$s</a></p>',
					esc_url( add_query_arg( $names['page'], $page + 1 ) ),
					(int) ( $page + 1 ),
					esc_html__( 'Load more jobs', 'jobseveryhour-job-listings' )
				);
			}
			return;
		}
		if ( 1 === $page && ! $result['more'] ) {
			return;
		}
		echo '<nav class="jehjl-pages" aria-label="' . esc_attr__( 'Job list pages', 'jobseveryhour-job-listings' ) . '">';
		if ( $page > 1 ) {
			$prev = 2 === $page ? remove_query_arg( $names['page'] ) : add_query_arg( $names['page'], $page - 1 );
			echo '<a class="jehjl-prev" href="' . esc_url( $prev ) . '" rel="prev"><span aria-hidden="true">&larr; </span>' . esc_html__( 'Previous', 'jobseveryhour-job-listings' ) . '</a>';
		}
		/* translators: %s: page number. */
		echo '<span class="jehjl-page-no" aria-current="page">' . esc_html( sprintf( __( 'Page %s', 'jobseveryhour-job-listings' ), number_format_i18n( $page ) ) ) . '</span>';
		if ( $result['more'] ) {
			echo '<a class="jehjl-next" href="' . esc_url( add_query_arg( $names['page'], $page + 1 ) ) . '" rel="next">' . esc_html__( 'Next', 'jobseveryhour-job-listings' ) . '<span aria-hidden="true">&rarr;</span></a>';
		}
		echo '</nav>';
	}

	/**
	 * First place of a list of places, with how many more there are, written to be read.
	 *
	 * @param string $location Location as published ("Houston, TX; Dallas, TX").
	 * @return string
	 */
	public static function place( $location ) {
		$parts = array_values( array_filter( array_map( 'trim', explode( ';', $location ) ) ) );
		if ( count( $parts ) <= 1 ) {
			return self::tidy_place( $location );
		}
		if ( '' !== self::$place_hint ) {
			foreach ( $parts as $i => $part ) {
				if ( JEHJL_Data::place_matches( $part, self::$place_hint ) ) {
					array_splice( $parts, $i, 1 );
					array_unshift( $parts, $part );
					break;
				}
			}
		}
		/* translators: 1: first place, 2: number of other places. */
		return sprintf( __( '%1$s + %2$s more', 'jobseveryhour-job-listings' ), self::tidy_place( $parts[0] ), number_format_i18n( count( $parts ) - 1 ) );
	}

	/**
	 * A place as some employers write it ("7 RUE DU FOSSE BLANC, GENNEVILLIERS, 92230, France") made readable
	 * ("Gennevilliers, France"): street lines and postal codes dropped, capitals softened.
	 *
	 * @param string $place One place.
	 * @return string
	 */
	private static function tidy_place( $place ) {
		// "Lowville, NY | Full Time | $40-$50": only the place.
		$place = trim( (string) strtok( $place, '|' ) );
		$parts = array_map( 'trim', explode( ',', $place ) );
		if ( count( $parts ) > 2 ) {
			$kept = array_values(
				array_filter(
					$parts,
					static function ( $part ) {
						return '' !== $part && ! preg_match( '/\d/', $part );
					}
				)
			);
			if ( $kept ) {
				$parts = $kept;
			}
		}
		foreach ( $parts as $i => $part ) {
			// A part written all in capitals ("ST. LOUIS"), but not a code ("MO", "USA").
			if ( preg_match( '/[a-z]/', $part ) || ! preg_match( '/[A-Z]{4}|[A-Z]+\s+[A-Z]/', $part ) ) {
				continue;
			}
			$parts[ $i ] = preg_replace_callback(
				'/\b([A-Z])([A-Z]+)\b/',
				static function ( $m ) {
					return in_array( $m[0], array( 'USA', 'UAE', 'NYC', 'DC', 'UK', 'US' ), true ) ? $m[0] : $m[1] . strtolower( $m[2] );
				},
				$part
			);
		}
		return implode( ', ', $parts );
	}

	/**
	 * The company's first letter, for the avatar.
	 *
	 * @param string $company Company name.
	 * @return string
	 */
	private static function initial( $company ) {
		$company = trim( $company );
		if ( '' === $company ) {
			return '?';
		}
		$first = function_exists( 'mb_substr' ) ? mb_substr( $company, 0, 1 ) : substr( $company, 0, 1 );
		return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $first ) : strtoupper( $first );
	}

	/**
	 * When the job was posted, in words or as a date.
	 *
	 * @param string $posted Y-m-d.
	 * @param string $style  relative, date or none.
	 * @return string
	 */
	private static function date_label( $posted, $style ) {
		if ( '' === $posted || 'none' === $style ) {
			return '';
		}
		$time = strtotime( $posted . ' 12:00:00 UTC' );
		if ( ! $time ) {
			return '';
		}
		if ( 'date' === $style ) {
			return wp_date( (string) get_option( 'date_format', 'F j, Y' ), $time );
		}
		$days = (int) floor( ( strtotime( gmdate( 'Y-m-d' ) . ' 12:00:00 UTC' ) - $time ) / DAY_IN_SECONDS );
		if ( $days <= 0 ) {
			return __( 'Today', 'jobseveryhour-job-listings' );
		}
		if ( 1 === $days ) {
			return __( 'Yesterday', 'jobseveryhour-job-listings' );
		}
		if ( $days < 31 ) {
			/* translators: %s: number of days. */
			return sprintf( _n( '%s day ago', '%s days ago', $days, 'jobseveryhour-job-listings' ), number_format_i18n( $days ) );
		}
		if ( $days < 365 ) {
			$months = (int) floor( $days / 30 );
			/* translators: %s: number of months. */
			return sprintf( _n( '%s month ago', '%s months ago', $months, 'jobseveryhour-job-listings' ), number_format_i18n( $months ) );
		}
		$years = (int) floor( $days / 365 );
		/* translators: %s: number of years. */
		return sprintf( _n( '%s year ago', '%s years ago', $years, 'jobseveryhour-job-listings' ), number_format_i18n( $years ) );
	}
}
