<?php
/**
 * Server-side render of the Job Listings block.
 *
 * @package JobsEveryHour_Job_Listings
 *
 * @var array $attributes Block attributes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo JEHJL_Renderer::render( JEHJL_Renderer::from_block( $attributes ), get_block_wrapper_attributes() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the renderer escapes everything it prints.
