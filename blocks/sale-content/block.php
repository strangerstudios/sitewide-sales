<?php
/**
 * Sets up the Sale Content block, does not format frontend.
 *
 * @package blocks/sale-content
 **/

namespace SWSales\blocks\sale_content;

defined( 'ABSPATH' ) || die( 'File cannot be accessed directly' );

// Only load if Gutenberg is available.
if ( ! function_exists( 'register_block_type' ) ) {
	return;
}

add_action( 'init', __NAMESPACE__ . '\register_dynamic_block' );
/**
 * Register the dynamic block.
 *
 * @return void
 */
function register_dynamic_block() {
	// Hook server side rendering into render callback.
	register_block_type( 'swsales/sale-content', [
		'render_callback' => __NAMESPACE__ . '\render_dynamic_block',
	] );
}

/**
 * Server rendering for the sale content block.
 *
 * @param array $attributes.
 * @return string
 **/
function render_dynamic_block( $attributes, $content ) {
	// Is this post a sale landing page? If so, load the sale.
	$sitewide_sale_id = \Sitewide_Sales\classes\SWSales_Sitewide_Sale::get_sitewide_sale_id_for_landing_page( get_queried_object_id() );

	// Set 'Always' period to empty string.
	if ( empty( $attributes['period'] ) ) {
		$attributes['period'] = '';
	}

	if ( ! empty( $sitewide_sale_id ) ) {
		$sitewide_sale = new \Sitewide_Sales\classes\SWSales_Sitewide_Sale();
		$sale_found = $sitewide_sale->get_sitewide_sale( $sitewide_sale_id );
		$sitewide_sale = $sale_found;
	}

	// Or, try to load the active sale.
	if ( empty( $sale_found ) ) {
		$sitewide_sale = new \Sitewide_Sales\classes\SWSales_Sitewide_Sale();
		$sale_found = $sitewide_sale->get_active_sitewide_sale();
		$sitewide_sale = $sale_found;
	}

	// Still no sale? Return nothing and don't render the inner blocks.
	if ( ! $sale_found ) {
		return;
	}

	// Get the time period for the sale based on sale settings and current date.
	$sale_period = $sitewide_sale->get_time_period();

	// Allow admins to preview the sale period using a URL attribute.
	if ( current_user_can( 'administrator' ) && isset( $_REQUEST['swsales_preview_time_period'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin preview flag; gated by the capability check on this line.
		$sale_period = sanitize_text_field( wp_unslash( $_REQUEST['swsales_preview_time_period'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin preview flag.
	}

	/**
	 * If the block attributes period matches the sale period, output the contents.
	 * Otherwise, output nothing.
	 */
	if ( empty( $attributes['period'] ) || $sale_period === $attributes['period'] ) {
		return do_blocks( $content );
	}
}
