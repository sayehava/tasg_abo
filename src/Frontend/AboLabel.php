<?php
/**
 * The text "Cheaper with a subscription -10 %" for products that offer a subscription.
 *
 * It is the title of the subscribe panel on the product page (ProductToggle). In the
 * product tiles the saving is part of the green subscription price box (AboUnitPrices).
 * Text and colours are set in the settings.
 *
 * @package TasgAbo
 */

namespace TasgAbo\Frontend;

use TasgAbo\Pricing;
use TasgAbo\Settings;

defined( 'ABSPATH' ) || exit;

final class AboLabel {

	/**
	 * The badge text for a product, empty when there is no badge to show.
	 */
	public static function text( \WC_Product $product ): string {
		if ( ! Settings::abo_label() || ! Pricing::is_enabled( $product ) ) {
			return '';
		}

		$percent = self::percent( $product );

		return '' === $percent ? '' : str_replace( '{percent}', $percent, Settings::abo_label_text() );
	}

	/**
	 * The saving as "-10 %", or "up to -15 %" when the plans save different amounts.
	 * Test plans count only when the product has no other plan. Empty without a saving.
	 */
	public static function percent( \WC_Product $product ): string {
		$price = (float) $product->get_price();

		if ( $price <= 0 ) {
			return '';
		}

		$plans = Pricing::plans( $product );
		$real  = array_filter(
			$plans,
			static function ( $plan ) {
				return ! $plan->test;
			}
		);
		$plans = $real ? $real : $plans;

		$percents = array();
		foreach ( $plans as $id => $plan ) {
			$percents[] = (int) round( ( $price - Pricing::subscriber_price( $product, (int) $id ) ) / $price * 100 );
		}

		$max = $percents ? max( $percents ) : 0;

		if ( $max <= 0 ) {
			return '';
		}

		$value = '-' . number_format_i18n( $max ) . ' %';

		/* translators: %s: the biggest saving, for example "-15 %" */
		return min( $percents ) === $max ? $value : sprintf( __( 'up to %s', 'tasg-abo' ), $value );
	}
}
