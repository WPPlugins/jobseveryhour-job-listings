<?php
/**
 * Elementor widget. Loaded only when Elementor is active (see JEHJL_Plugin::register_elementor()).
 *
 * @package JobsEveryHour_Job_Listings
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

/**
 * Job Listings for Elementor.
 */
class JEHJL_Elementor_Widget extends Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'jobseveryhour-job-listings';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Job Listings', 'jobseveryhour-job-listings' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-post-list';
	}

	/**
	 * Panel categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Search words in the panel.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'jobs', 'job board', 'careers', 'hiring', 'listings', 'vacancies', 'recruitment' );
	}

	/**
	 * Stylesheet the widget needs.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		return array( 'jehjl-front' );
	}

	/**
	 * The list changes every hour: Elementor must not keep the widget's HTML in its own element cache.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Controls in the Elementor panel.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'jehjl_content',
			array(
				'label' => __( 'Which jobs', 'jobseveryhour-job-listings' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'query',
			array(
				'label'       => __( 'Keywords', 'jobseveryhour-job-listings' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'e.g. nurse, python, teacher', 'jobseveryhour-job-listings' ),
				'description' => __( 'Leave empty for the newest jobs.', 'jobseveryhour-job-listings' ),
				'ai'          => array( 'active' => false ),
			)
		);
		$this->add_control(
			'location',
			array(
				'label'       => __( 'Location', 'jobseveryhour-job-listings' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'e.g. Austin, TX', 'jobseveryhour-job-listings' ),
				'ai'          => array( 'active' => false ),
			)
		);
		$this->add_control(
			'remote',
			array(
				'label'        => __( 'Remote jobs only', 'jobseveryhour-job-listings' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);
		$categories = array( '' => __( 'Any category', 'jobseveryhour-job-listings' ) ) + JEHJL_Data::categories();
		$this->add_control(
			'category',
			array(
				'label'       => __( 'Category', 'jobseveryhour-job-listings' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => $categories,
				'default'     => '',
				'description' => __( 'Used when there are no keywords.', 'jobseveryhour-job-listings' ),
			)
		);
		$this->add_control(
			'company',
			array(
				'label'       => __( 'Only one company', 'jobseveryhour-job-listings' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'e.g. Stripe', 'jobseveryhour-job-listings' ),
				'ai'          => array( 'active' => false ),
			)
		);
		$this->add_control(
			'salary_only',
			array(
				'label'        => __( 'Only jobs that list a salary', 'jobseveryhour-job-listings' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'entry_level',
			array(
				'label'        => __( 'Entry-level (no senior titles)', 'jobseveryhour-job-listings' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'days',
			array(
				'label'   => __( 'Posted', 'jobseveryhour-job-listings' ),
				'type'    => Controls_Manager::SELECT,
				'options' => JEHJL_Settings::day_choices(),
				'default' => '0',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'jehjl_layout',
			array(
				'label' => __( 'Layout', 'jobseveryhour-job-listings' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'jobseveryhour-job-listings' ),
				'type'    => Controls_Manager::SELECT,
				'options' => JEHJL_Settings::layouts(),
				'default' => 'list',
			)
		);
		$this->add_control(
			'columns',
			array(
				'label'     => __( 'Columns', 'jobseveryhour-job-listings' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
				),
				'default'   => '2',
				'condition' => array( 'layout' => 'cards' ),
			)
		);
		$this->add_control(
			'count',
			array(
				'label'   => __( 'Number of jobs', 'jobseveryhour-job-listings' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 50,
				'step'    => 1,
				'default' => 10,
			)
		);
		$this->add_control(
			'show_search',
			array(
				'label'        => __( 'Show a search form', 'jobseveryhour-job-listings' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'pagination',
			array(
				'label'   => __( 'More jobs', 'jobseveryhour-job-listings' ),
				'type'    => Controls_Manager::SELECT,
				'options' => JEHJL_Settings::paginations(),
				'default' => 'none',
			)
		);
		$this->add_control(
			'see_all',
			array(
				'label'        => __( 'Show the "See all jobs" link', 'jobseveryhour-job-listings' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Front end and editor preview.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		$v = static function ( $key ) use ( $s ) {
			return isset( $s[ $key ] ) ? $s[ $key ] : '';
		};
		$html = JEHJL_Renderer::render(
			array(
				'query'       => $v( 'query' ),
				'location'    => $v( 'location' ),
				'remote'      => 'yes' === $v( 'remote' ),
				'category'    => $v( 'category' ),
				'company'     => $v( 'company' ),
				'salary_only' => 'yes' === $v( 'salary_only' ),
				'entry_level' => 'yes' === $v( 'entry_level' ),
				'days'        => $v( 'days' ),
				'layout'      => $v( 'layout' ),
				'columns'     => $v( 'columns' ),
				'count'       => $v( 'count' ),
				'show_search' => 'yes' === $v( 'show_search' ),
				'pagination'  => $v( 'pagination' ),
				'see_all'     => 'yes' === $v( 'see_all' ),
			)
		);
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the renderer escapes everything it prints.
	}
}
