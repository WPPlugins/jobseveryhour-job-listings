<?php
/**
 * Stored settings: the defaults every block, shortcode and widget falls back to.
 *
 * @package JobsEveryHour_Job_Listings
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and cleans the plugin's options.
 */
class JEHJL_Settings {

	const OPTION = 'jehjl_settings';

	/**
	 * Layouts the renderer knows.
	 *
	 * @return array<string,string> key => label.
	 */
	public static function layouts() {
		return array(
			'list'    => __( 'List', 'jobseveryhour-job-listings' ),
			'cards'   => __( 'Cards (grid)', 'jobseveryhour-job-listings' ),
			'table'   => __( 'Table', 'jobseveryhour-job-listings' ),
			'compact' => __( 'Compact (sidebars)', 'jobseveryhour-job-listings' ),
		);
	}

	/**
	 * Pagination styles.
	 *
	 * @return array<string,string>
	 */
	public static function paginations() {
		return array(
			'none'     => __( 'None', 'jobseveryhour-job-listings' ),
			'links'    => __( 'Previous / next links', 'jobseveryhour-job-listings' ),
			'loadmore' => __( '"Load more" button', 'jobseveryhour-job-listings' ),
		);
	}

	/**
	 * "Posted within" choices, in days (0 = any time).
	 *
	 * @return array<int,string>
	 */
	public static function day_choices() {
		return array(
			0  => __( 'Any time', 'jobseveryhour-job-listings' ),
			1  => __( 'Last 24 hours', 'jobseveryhour-job-listings' ),
			3  => __( 'Last 3 days', 'jobseveryhour-job-listings' ),
			7  => __( 'Last 7 days', 'jobseveryhour-job-listings' ),
			14 => __( 'Last 14 days', 'jobseveryhour-job-listings' ),
			30 => __( 'Last 30 days', 'jobseveryhour-job-listings' ),
		);
	}

	/**
	 * Default values.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'query'       => '',
			'location'    => '',
			'count'       => 10,
			'layout'      => 'list',
			'columns'     => 2,
			'new_tab'     => 1,
			'see_all'     => 1,
			'avatars'     => 1,
			'date_style'  => 'relative',
			'cache_hours' => 1,
			'credit'      => 0,
		);
	}

	/**
	 * Current settings merged over the defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return self::sanitize( is_array( $saved ) ? array_merge( self::defaults(), $saved ) : self::defaults() );
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting name.
	 * @return mixed
	 */
	public static function value( $key ) {
		$all = self::get();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Cleans settings coming from the form (register_setting sanitize callback) or from the database.
	 *
	 * @param mixed $input Raw values.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$d     = self::defaults();
		$out   = array();

		$out['query']       = isset( $input['query'] ) ? self::clean_text( $input['query'], 100 ) : $d['query'];
		$out['location']    = isset( $input['location'] ) ? self::clean_text( $input['location'], 80 ) : $d['location'];
		$out['count']       = isset( $input['count'] ) ? max( 1, min( 50, absint( $input['count'] ) ) ) : $d['count'];
		$out['layout']      = isset( $input['layout'] ) && array_key_exists( $input['layout'], self::layouts() ) ? $input['layout'] : $d['layout'];
		$out['columns']     = isset( $input['columns'] ) ? max( 1, min( 3, absint( $input['columns'] ) ) ) : $d['columns'];
		$out['date_style']  = isset( $input['date_style'] ) && in_array( $input['date_style'], array( 'relative', 'date', 'none' ), true ) ? $input['date_style'] : $d['date_style'];
		$out['cache_hours'] = isset( $input['cache_hours'] ) ? max( 1, min( 24, absint( $input['cache_hours'] ) ) ) : $d['cache_hours'];

		// Checkboxes: a box that is not ticked is not sent at all, so a saved form without the key means "off".
		$from_form = isset( $input['_form'] );
		foreach ( array( 'new_tab', 'see_all', 'avatars', 'credit' ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
			} else {
				$out[ $key ] = $from_form ? 0 : $d[ $key ];
			}
		}
		return $out;
	}

	/**
	 * Plain text of at most $max characters.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $max   Longest length kept.
	 * @return string
	 */
	public static function clean_text( $value, $max = 100 ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = sanitize_text_field( (string) $value );
		if ( function_exists( 'mb_substr' ) ) {
			return trim( mb_substr( $value, 0, $max ) );
		}
		return trim( substr( $value, 0, $max ) );
	}

	/**
	 * How long one answer of the API is kept, in seconds (at least an hour: the feeds change once an hour).
	 *
	 * @return int
	 */
	public static function cache_ttl() {
		$ttl = (int) self::value( 'cache_hours' ) * HOUR_IN_SECONDS;
		/**
		 * Filters how long one answer from jobseveryhour.com is kept before it is asked again.
		 *
		 * @param int $ttl Seconds; values under one hour are raised to one hour.
		 */
		$ttl = (int) apply_filters( 'jehjl_cache_ttl', $ttl );
		return max( HOUR_IN_SECONDS, $ttl );
	}
}
