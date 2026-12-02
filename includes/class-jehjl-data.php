<?php
/**
 * Static lists that match the addresses on jobseveryhour.com: places and job categories.
 *
 * @package JobsEveryHour_Job_Listings
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Places and categories that have their own feed on jobseveryhour.com.
 */
class JEHJL_Data {

	/**
	 * Places with their own feed (/api/v1/locations/<slug>.json) and page.
	 *
	 * Names are proper nouns as the site writes them; they are not translated.
	 *
	 * @return array<string,string> slug => name.
	 */
	public static function locations() {
		return array(
			'united-states'   => 'United States',
			'canada'          => 'Canada',
			'united-kingdom'  => 'United Kingdom',
			'europe'          => 'Europe',
			'germany'         => 'Germany',
			'france'          => 'France',
			'switzerland'     => 'Switzerland',
			'austria'         => 'Austria',
			'poland'          => 'Poland',
			'ireland'         => 'Ireland',
			'netherlands'     => 'Netherlands',
			'spain'           => 'Spain',
			'portugal'        => 'Portugal',
			'sweden'          => 'Sweden',
			'israel'          => 'Israel',
			'asia-pacific'    => 'Asia-Pacific',
			'india'           => 'India',
			'singapore'       => 'Singapore',
			'hong-kong'       => 'Hong Kong',
			'japan'           => 'Japan',
			'south-korea'     => 'South Korea',
			'taiwan'          => 'Taiwan',
			'australia'       => 'Australia',
			'malaysia'        => 'Malaysia',
			'philippines'     => 'Philippines',
			'uae'             => 'Dubai & UAE',
			'turkey'          => 'Turkey',
			'latin-america'   => 'Latin America',
			'brazil'          => 'Brazil',
			'mexico'          => 'Mexico',
			'africa'          => 'Africa',
			'new-york'        => 'New York, NY',
			'san-francisco'   => 'San Francisco Bay Area',
			'california'      => 'California',
			'seattle'         => 'Seattle, WA',
			'austin'          => 'Austin, TX',
			'chicago'         => 'Chicago, IL',
			'boston'          => 'Boston, MA',
			'washington-dc'   => 'Washington, DC',
			'denver'          => 'Denver, CO',
			'los-angeles'     => 'Los Angeles, CA',
			'dallas'          => 'Dallas, TX',
			'atlanta'         => 'Atlanta, GA',
			'san-diego'       => 'San Diego, CA',
			'pittsburgh'      => 'Pittsburgh, PA',
			'portland'        => 'Portland, OR',
			'miami'           => 'Miami, FL',
			'phoenix'         => 'Phoenix, AZ',
			'raleigh-durham'  => 'Raleigh-Durham, NC',
			'houston'         => 'Houston, TX',
			'san-antonio'     => 'San Antonio, TX',
			'philadelphia'    => 'Philadelphia, PA',
			'minneapolis'     => 'Minneapolis-St. Paul, MN',
			'detroit'         => 'Detroit, MI',
			'texas'           => 'Texas',
			'florida'         => 'Florida',
			'toronto'         => 'Toronto',
			'vancouver'       => 'Vancouver',
			'berlin'          => 'Berlin',
			'munich'          => 'Munich',
			'bangalore'       => 'Bangalore',
			'sydney'          => 'Sydney',
			'london'          => 'London',
			'manchester'      => 'Manchester',
			'paris'           => 'Paris',
			'amsterdam'       => 'Amsterdam',
			'dublin'          => 'Dublin',
			'madrid'          => 'Madrid',
			'barcelona'       => 'Barcelona',
			'lisbon'          => 'Lisbon',
			'zurich'          => 'Zurich',
			'stockholm'       => 'Stockholm',
			'warsaw'          => 'Warsaw',
			'tel-aviv'        => 'Tel Aviv',
			'tokyo'           => 'Tokyo',
			'montreal'        => 'Montreal',
			'hyderabad'       => 'Hyderabad',
			'melbourne'       => 'Melbourne',
			'italy'           => 'Italy',
			'denmark'         => 'Denmark',
			'norway'          => 'Norway',
			'finland'         => 'Finland',
			'belgium'         => 'Belgium',
			'czechia'         => 'Czechia',
			'romania'         => 'Romania',
			'ukraine'         => 'Ukraine',
			'estonia'         => 'Estonia',
			'lithuania'       => 'Lithuania',
			'greece'          => 'Greece',
			'bulgaria'        => 'Bulgaria',
			'hungary'         => 'Hungary',
			'serbia'          => 'Serbia',
			'russia'          => 'Russia',
			'belarus'         => 'Belarus',
			'kazakhstan'      => 'Kazakhstan',
			'uzbekistan'      => 'Uzbekistan',
			'kyrgyzstan'      => 'Kyrgyzstan',
			'armenia'         => 'Armenia',
			'georgia-country' => 'Georgia (country)',
			'azerbaijan'      => 'Azerbaijan',
			'cyprus'          => 'Cyprus',
			'montenegro'      => 'Montenegro',
			'latvia'          => 'Latvia',
			'moldova'         => 'Moldova',
			'china'           => 'China',
			'new-zealand'     => 'New Zealand',
			'argentina'       => 'Argentina',
			'colombia'        => 'Colombia',
			'chile'           => 'Chile',
			'saudi-arabia'    => 'Saudi Arabia',
			'indonesia'       => 'Indonesia',
			'thailand'        => 'Thailand',
			'vietnam'         => 'Vietnam',
			'south-africa'    => 'South Africa',
			'nigeria'         => 'Nigeria',
			'kenya'           => 'Kenya',
			'pakistan'        => 'Pakistan',
			'bangladesh'      => 'Bangladesh',
			'egypt'           => 'Egypt',
			'costa-rica'      => 'Costa Rica',
			'puerto-rico'     => 'Puerto Rico',
		);
	}

	/**
	 * Other ways people write the same places.
	 *
	 * @return array<string,string> lower-case alias => slug.
	 */
	private static function location_aliases() {
		return array(
			'us'                       => 'united-states',
			'usa'                      => 'united-states',
			'u.s.'                     => 'united-states',
			'u.s.a.'                   => 'united-states',
			'america'                  => 'united-states',
			'united states of america' => 'united-states',
			'uk'                       => 'united-kingdom',
			'u.k.'                     => 'united-kingdom',
			'great britain'            => 'united-kingdom',
			'england'                  => 'united-kingdom',
			'nyc'                      => 'new-york',
			'new york city'            => 'new-york',
			'manhattan'                => 'new-york',
			'sf'                       => 'san-francisco',
			'bay area'                 => 'san-francisco',
			'sf bay area'              => 'san-francisco',
			'la'                       => 'los-angeles',
			'dc'                       => 'washington-dc',
			'washington dc'            => 'washington-dc',
			'washington d.c.'          => 'washington-dc',
			'dubai'                    => 'uae',
			'united arab emirates'     => 'uae',
			'bengaluru'                => 'bangalore',
			'tx'                       => 'texas',
			'fl'                       => 'florida',
			'minneapolis'              => 'minneapolis',
			'st. paul'                 => 'minneapolis',
			'raleigh'                  => 'raleigh-durham',
			'durham'                   => 'raleigh-durham',
		);
	}

	/**
	 * The feed slug for a place as a person typed it, or '' when the site has no feed for it.
	 *
	 * "Austin, TX", "austin" and "Austin TX" all give "austin".
	 *
	 * @param string $place Place as typed.
	 * @return string
	 */
	public static function location_slug( $place ) {
		$place = trim( strtolower( (string) $place ) );
		if ( '' === $place ) {
			return '';
		}
		$locations = self::locations();
		if ( isset( $locations[ $place ] ) ) {
			return $place;
		}
		$aliases = self::location_aliases();
		if ( isset( $aliases[ $place ] ) ) {
			return $aliases[ $place ];
		}
		$typed = sanitize_title( $place );
		$first = sanitize_title( strtok( $place, ',' ) );
		foreach ( $locations as $slug => $name ) {
			$name_slug = sanitize_title( $name );
			if ( $typed === $slug || $typed === $name_slug ) {
				return $slug;
			}
			// "Austin" or "Austin, Texas" for "Austin, TX": the city part is enough when the name has a city and a state
			// ("Washington" alone is the state, not the capital).
			if ( 'washington' !== $first && false !== strpos( $name, ',' ) && sanitize_title( strtok( $name, ',' ) ) === $first ) {
				return $slug;
			}
		}
		return '';
	}

	/**
	 * US states and their postal codes, to match "Texas" with "Dallas, TX".
	 *
	 * @return array<string,string> lower-case name => code.
	 */
	private static function us_states() {
		return array(
			'alabama'              => 'AL',
			'alaska'               => 'AK',
			'arizona'              => 'AZ',
			'arkansas'             => 'AR',
			'california'           => 'CA',
			'colorado'             => 'CO',
			'connecticut'          => 'CT',
			'delaware'             => 'DE',
			'district of columbia' => 'DC',
			'florida'              => 'FL',
			'georgia'              => 'GA',
			'hawaii'               => 'HI',
			'idaho'                => 'ID',
			'illinois'             => 'IL',
			'indiana'              => 'IN',
			'iowa'                 => 'IA',
			'kansas'               => 'KS',
			'kentucky'             => 'KY',
			'louisiana'            => 'LA',
			'maine'                => 'ME',
			'maryland'             => 'MD',
			'massachusetts'        => 'MA',
			'michigan'             => 'MI',
			'minnesota'            => 'MN',
			'mississippi'          => 'MS',
			'missouri'             => 'MO',
			'montana'              => 'MT',
			'nebraska'             => 'NE',
			'nevada'               => 'NV',
			'new hampshire'        => 'NH',
			'new jersey'           => 'NJ',
			'new mexico'           => 'NM',
			'new york'             => 'NY',
			'north carolina'       => 'NC',
			'north dakota'         => 'ND',
			'ohio'                 => 'OH',
			'oklahoma'             => 'OK',
			'oregon'               => 'OR',
			'pennsylvania'         => 'PA',
			'rhode island'         => 'RI',
			'south carolina'       => 'SC',
			'south dakota'         => 'SD',
			'tennessee'            => 'TN',
			'texas'                => 'TX',
			'utah'                 => 'UT',
			'vermont'              => 'VT',
			'virginia'             => 'VA',
			'washington'           => 'WA',
			'west virginia'        => 'WV',
			'wisconsin'            => 'WI',
			'wyoming'              => 'WY',
		);
	}

	/**
	 * Whether a job's place is in the place a person typed ("Dallas, TX" is in "Texas" and in "Dallas").
	 *
	 * @param string $job_place Place as the job lists it.
	 * @param string $typed     Place as typed.
	 * @return bool
	 */
	public static function place_matches( $job_place, $typed ) {
		$job_place = strtolower( $job_place );
		$typed     = strtolower( trim( $typed ) );
		$first     = trim( (string) strtok( $typed, ',' ) );
		if ( '' === $first ) {
			return true;
		}
		$states = self::us_states();
		if ( ! isset( $states[ $first ] ) ) {
			return false !== strpos( $job_place, $first );
		}
		// A state: "Dallas, TX" is in Texas; "California, MD" (a town in Maryland) is not in California.
		$code = strtolower( $states[ $first ] );
		if ( preg_match( '/(^|[,;(\s-])' . $code . '($|[,;)\s])/', $job_place ) ) {
			return true;
		}
		if ( false === strpos( $job_place, $first ) ) {
			return false;
		}
		preg_match_all( '/,\s*([a-z]{2})(?=$|[,;)\s])/', $job_place, $m );
		$codes = array_map( 'strtolower', array_values( $states ) );
		foreach ( $m[1] as $other ) {
			if ( $other !== $code && in_array( $other, $codes, true ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Job categories with their own feed (/api/v1/categories/<slug>.json).
	 *
	 * @return array<string,string> slug => translated label.
	 */
	public static function categories() {
		return array(
			'healthcare'       => __( 'Healthcare', 'jobseveryhour-job-listings' ),
			'engineering'      => __( 'Engineering', 'jobseveryhour-job-listings' ),
			'manufacturing'    => __( 'Manufacturing & Trades', 'jobseveryhour-job-listings' ),
			'sales-bd'         => __( 'Sales & Business Development', 'jobseveryhour-job-listings' ),
			'retail'           => __( 'Retail & Hospitality', 'jobseveryhour-job-listings' ),
			'operations'       => __( 'Operations', 'jobseveryhour-job-listings' ),
			'finance'          => __( 'Finance', 'jobseveryhour-job-listings' ),
			'supply-chain'     => __( 'Supply Chain & Logistics', 'jobseveryhour-job-listings' ),
			'data-research'    => __( 'Data & Research', 'jobseveryhour-job-listings' ),
			'education'        => __( 'Education & Training', 'jobseveryhour-job-listings' ),
			'marketing'        => __( 'Marketing & Community', 'jobseveryhour-job-listings' ),
			'support'          => __( 'Customer Service & Support', 'jobseveryhour-job-listings' ),
			'compliance-legal' => __( 'Compliance & Legal', 'jobseveryhour-job-listings' ),
			'security'         => __( 'Security', 'jobseveryhour-job-listings' ),
			'people'           => __( 'HR & Recruiting', 'jobseveryhour-job-listings' ),
			'consulting'       => __( 'Consulting', 'jobseveryhour-job-listings' ),
			'design'           => __( 'Design', 'jobseveryhour-job-listings' ),
			'product'          => __( 'Product', 'jobseveryhour-job-listings' ),
			'other'            => __( 'Other', 'jobseveryhour-job-listings' ),
		);
	}
}
