<?php
/**
 * Event order status — paid ticket orders go straight to Completed.
 *
 * WooCommerce sends a paid order to Completed only when no item "needs
 * processing", and by default only virtual *and* downloadable items qualify.
 * Tickets are virtual but not downloadable, so card-paid ticket orders stopped
 * at Processing ("paid, awaiting fulfilment") although there is nothing to
 * fulfil, and buyers never got the Order complete email.
 *
 * This answers WooCommerce's own question rather than forcing a status
 * afterwards: an Events item needs no processing. WC_Order::needs_processing()
 * then decides as usual, so an order of tickets and/or virtual-downloadable
 * items completes on payment_complete(), and one with a physical item still
 * stops at Processing. Bank-transfer orders are untouched: they sit On hold
 * until an admin marks them paid.
 *
 * @package QHTA_Commerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tell WooCommerce an Events (ticket) item needs no fulfilment.
 *
 * Categories live on the parent, so a variation is checked through it. The
 * category list is read via qhta_commerce_is_event_product(), i.e. the
 * qhta_commerce_offline_gateway_categories filter, not a second 'events'.
 *
 * @param bool       $needs_processing WooCommerce's answer so far.
 * @param WC_Product $product          The item's product or variation.
 * @param int        $order_id         Order ID (unused).
 * @return bool
 */
function qhta_commerce_events_need_no_processing( $needs_processing, $product, $order_id ) {
	unset( $order_id );

	if ( ! $needs_processing || ! $product instanceof WC_Product ) {
		return $needs_processing;
	}

	$product_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();

	if ( qhta_commerce_is_event_product( $product_id ) ) {
		return false;
	}

	return $needs_processing;
}
add_filter( 'woocommerce_order_item_needs_processing', 'qhta_commerce_events_need_no_processing', 10, 3 );
