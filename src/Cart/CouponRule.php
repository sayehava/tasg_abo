<?php
/**
 * Plans with "No coupons" ticked do not take a coupon: the plan discount is not combined
 * with a coupon. The plan is read fresh, so a change in the settings applies to carts
 * that are already filled. WooCommerce removes a coupon that became invalid on the next
 * cart check and shows the message below.
 *
 * Only the cart is checked. A coupon the owner adds to an order in the admin stays allowed.
 *
 * @package TasgAbo
 */

namespace TasgAbo\Cart;

use TasgAbo\Plans\PlanRepository;

defined( 'ABSPATH' ) || exit;

final class CouponRule {

	public function register(): void {
		add_filter( 'woocommerce_coupon_is_valid', array( $this, 'check' ), 20, 3 );
	}

	/**
	 * @param bool          $valid     Result of earlier checks.
	 * @param \WC_Coupon    $coupon    Coupon being checked.
	 * @param \WC_Discounts $discounts What the coupon is applied to.
	 * @throws \Exception With the message for the customer, WooCommerce shows it.
	 */
	public function check( $valid, $coupon, $discounts ) {
		$cart = $this->cart( $discounts );

		if ( ! $valid || ! $cart || ! $this->cart_blocks_coupons( $cart ) ) {
			return $valid;
		}

		throw new \Exception( esc_html__( 'Coupons cannot be combined with the plan discount of your subscription.', 'tasg-abo' ) );
	}

	/**
	 * The cart the coupon is checked for, or null when it is checked for an order.
	 *
	 * @param mixed $discounts What the coupon is applied to.
	 */
	private function cart( $discounts ): ?\WC_Cart {
		$object = $discounts instanceof \WC_Discounts ? $discounts->get_object() : null;

		return $object instanceof \WC_Cart ? $object : null;
	}

	/**
	 * True when a subscription line in the cart has a plan with "No coupons" ticked.
	 */
	private function cart_blocks_coupons( \WC_Cart $cart ): bool {
		$plans = ( new PlanRepository() )->all();

		foreach ( $cart->get_cart() as $item ) {
			$id = isset( $item['tasg_abo_plan']['id'] ) ? (int) $item['tasg_abo_plan']['id'] : 0;

			if ( $id > 0 && isset( $plans[ $id ] ) && $plans[ $id ]->no_coupons ) {
				return true;
			}
		}

		return false;
	}
}
