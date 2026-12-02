<?php
/**
 * Classic widget (Appearance > Widgets, and the Legacy Widget block).
 *
 * @package JobsEveryHour_Job_Listings
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Job Listings widget.
 */
class JEHJL_Widget extends WP_Widget {

	/**
	 * Registers the widget.
	 */
	public function __construct() {
		parent::__construct(
			'jehjl_jobs',
			__( 'Job Listings', 'jobseveryhour-job-listings' ),
			array(
				'classname'                   => 'jehjl-widget',
				'description'                 => __( 'Live job listings from employers’ career pages.', 'jobseveryhour-job-listings' ),
				'customize_selective_refresh' => true,
				'show_instance_in_rest'       => true,
			)
		);
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	private function defaults() {
		return array(
			'title'    => __( 'Latest jobs', 'jobseveryhour-job-listings' ),
			'query'    => '',
			'location' => '',
			'remote'   => 0,
			'count'    => 5,
			'layout'   => 'compact',
			'see_all'  => 1,
		);
	}

	/**
	 * Front end.
	 *
	 * @param array $args     Theme's widget wrappers.
	 * @param array $instance Saved values.
	 */
	public function widget( $args, $instance ) {
		$instance = wp_parse_args( (array) $instance, $this->defaults() );
		$title    = apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base );

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the theme's own wrapper.
		if ( '' !== (string) $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the theme's own wrapper.
		}
		$html = JEHJL_Renderer::render(
			array(
				'query'    => $instance['query'],
				'location' => $instance['location'],
				'remote'   => $instance['remote'],
				'count'    => $instance['count'],
				'layout'   => $instance['layout'],
				'see_all'  => $instance['see_all'],
			)
		);
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the renderer escapes everything it prints.
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the theme's own wrapper.
	}

	/**
	 * Saves the form.
	 *
	 * @param array $new_instance New values.
	 * @param array $old_instance Old values.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		$layout = isset( $new_instance['layout'] ) ? sanitize_key( $new_instance['layout'] ) : 'compact';
		return array(
			'title'    => isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '',
			'query'    => isset( $new_instance['query'] ) ? JEHJL_Settings::clean_text( $new_instance['query'], 100 ) : '',
			'location' => isset( $new_instance['location'] ) ? JEHJL_Settings::clean_text( $new_instance['location'], 80 ) : '',
			'remote'   => empty( $new_instance['remote'] ) ? 0 : 1,
			'count'    => isset( $new_instance['count'] ) ? max( 1, min( 50, absint( $new_instance['count'] ) ) ) : 5,
			'layout'   => array_key_exists( $layout, JEHJL_Settings::layouts() ) ? $layout : 'compact',
			'see_all'  => empty( $new_instance['see_all'] ) ? 0 : 1,
		);
	}

	/**
	 * Admin form.
	 *
	 * @param array $instance Saved values.
	 * @return string
	 */
	public function form( $instance ) {
		$instance = wp_parse_args( (array) $instance, $this->defaults() );
		$text     = array(
			'title'    => __( 'Title:', 'jobseveryhour-job-listings' ),
			'query'    => __( 'Keywords (e.g. nurse, python):', 'jobseveryhour-job-listings' ),
			'location' => __( 'Location (e.g. Austin, TX):', 'jobseveryhour-job-listings' ),
		);
		foreach ( $text as $key => $label ) {
			printf(
				'<p><label for="%1$s">%2$s</label><input class="widefat" type="text" id="%1$s" name="%3$s" value="%4$s"></p>',
				esc_attr( $this->get_field_id( $key ) ),
				esc_html( $label ),
				esc_attr( $this->get_field_name( $key ) ),
				esc_attr( $instance[ $key ] )
			);
		}
		printf(
			'<p><label for="%1$s">%2$s</label> <input class="tiny-text" type="number" min="1" max="50" step="1" id="%1$s" name="%3$s" value="%4$d"></p>',
			esc_attr( $this->get_field_id( 'count' ) ),
			esc_html__( 'Number of jobs:', 'jobseveryhour-job-listings' ),
			esc_attr( $this->get_field_name( 'count' ) ),
			absint( $instance['count'] )
		);
		printf( '<p><label for="%1$s">%2$s</label> <select id="%1$s" name="%3$s">', esc_attr( $this->get_field_id( 'layout' ) ), esc_html__( 'Layout:', 'jobseveryhour-job-listings' ), esc_attr( $this->get_field_name( 'layout' ) ) );
		foreach ( JEHJL_Settings::layouts() as $value => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $value ), selected( $instance['layout'], $value, false ), esc_html( $label ) );
		}
		echo '</select></p>';
		foreach ( array(
			'remote'  => __( 'Remote jobs only', 'jobseveryhour-job-listings' ),
			'see_all' => __( 'Show the "See all jobs" link', 'jobseveryhour-job-listings' ),
		) as $key => $label ) {
			printf(
				'<p><input class="checkbox" type="checkbox" id="%1$s" name="%2$s" value="1"%3$s> <label for="%1$s">%4$s</label></p>',
				esc_attr( $this->get_field_id( $key ) ),
				esc_attr( $this->get_field_name( $key ) ),
				checked( ! empty( $instance[ $key ] ), true, false ),
				esc_html( $label )
			);
		}
		return '';
	}
}
