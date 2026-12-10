<?php
/**
 * Badge "Cheaper with a subscription -10 %" on products that offer a subscription.
 *
 * It sits where the sale badge of TASG Smart Pricing sits (between title and price
 * in the shop loop) and uses the same classes, so it looks the same. Text and colours are set in the settings.
 *
 * @package TasgAbo
 */

namespace TasgAbo\Frontend;

use TasgAbo\Pricing;
use TasgAbo\Settings;

defined( 'ABSPATH' ) || exit;

final class AboLabel {

	public function register(): void {
		// Same hook and priority as the sale badge, so both stand together. On the product
		// page the text is the title of the subscribe panel instead (ProductToggle).
		add_action( 'woocommerce_after_shop_loop_item_title', array( $this, 'render' ), 7 );
	}

	/**
	 * The badge text for a product, empty when there is no badge to show.
	 */
	public static function text( \WC_Product $product ): string {
		if ( ! Settings::abo_label() || ! Pricing::is_enabled( $product ) ) {
			return '';
		}

		$percent = self::percent_text( $product );

		return '' === $percent ? '' : str_replace( '{percent}', $percent, Settings::abo_label_text() );
	}

	public function render(): void {
		global $product;

		$text = $product instanceof \WC_Product ? self::text( $product ) : '';

		if ( '' === $text ) {
			return;
		}

		$this->css();

		echo '<div class="tasg-sp-label-row tasg-abo-label-row"><span class="tasg-sp-campaign-label tasg-abo-label" style="background-color:' . esc_attr( Settings::abo_label_bg() ) . ';color:' . esc_attr( Settings::abo_label_fg() ) . '">' . esc_html( $text ) . '</span></div>';
	}

	/**
	 * The saving as "-10 %", or "up to -15 %" when the plans save different amounts.
	 * Test plans count only when the product has no other plan. Empty without a saving.
	 */
	private static function percent_text( \WC_Product $product ): string {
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

	/**
	 * The look of the sale badge, for shops without TASG Smart Pricing. :where() keeps it
	 * at zero weight, so the styles of that plugin and the theme win where they exist.
	 */
	private function css(): void {
		static $printed = false;

		if ( $printed ) {
			return;
		}

		$printed = true;
		echo '<style>:where(.tasg-abo-label-row){display:block;width:100%;box-sizing:border-box;clear:both;margin:12px 0 14px;text-align:center;line-height:1.35}:where(.single-product .summary) :where(.tasg-abo-label-row){text-align:left}:where(.tasg-abo-label){display:inline-block;box-sizing:border-box;max-width:100%;padding:7px 13px;border-radius:5px;font-size:13px;line-height:1.4;font-weight:700;white-space:normal;overflow-wrap:anywhere}</style>';
	}
}
