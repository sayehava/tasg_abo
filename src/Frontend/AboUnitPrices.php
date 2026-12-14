<?php
/**
 * One compact line with the subscription price per piece and per unit, for example
 * "With a subscription: 0,55 € per capsule / 1,10 € a day · 392,14 € / kg".
 *
 * In the shop loop (and every product grid that uses the loop hooks, like the front
 * page) it comes right under the price, inside one green box with the subscription
 * price and the saving ("With a subscription: 84,92 € (-15 %)"), above the theme's
 * cost per day line. The box uses the badge colours from the settings. On the product page it
 * sits inside the subscribe panel and follows the chosen plan (ProductToggle).
 *
 * Saving in the first year: (one time price - subscription price) times the orders
 * of the first 12 months, counted with the same date maths as the renewals (Period::add).
 * Pieces per pack: product meta _tasg_abo_pieces, else the number at the start of the
 * theme's loop text (_custom_loop_text, for example "180 Kapseln").
 * Days per pack: the theme's "Reicht für (Tage)" field (_my_cost_per_day_days).
 * Unit: the Germanized product units (_unit_product, _unit_base, _unit).
 *
 * @package TasgAbo
 */

namespace TasgAbo\Frontend;

use TasgAbo\Plans\Period;
use TasgAbo\Plans\Plan;
use TasgAbo\Pricing;
use TasgAbo\Settings;

defined( 'ABSPATH' ) || exit;

final class AboUnitPrices {

	public function register(): void {
		// The theme closes the price block at 11 and prints "Reicht für ... am Tag" at 18.
		add_action( 'woocommerce_after_shop_loop_item_title', array( $this, 'render_loop' ), 15 );
	}

	public function render_loop(): void {
		global $product;

		if ( ! $product instanceof \WC_Product || ! Pricing::is_enabled( $product ) ) {
			return;
		}

		$price = self::cheapest_price( $product );
		$from  = self::prices_differ( $product );
		$plan  = self::cheapest_plan( $product );

		if ( $price <= 0 ) {
			return;
		}

		$amount = self::money( $price );
		/* translators: %s: a price, for example "49,41 €" */
		$amount = $from ? sprintf( __( 'from %s', 'tasg-abo' ), $amount ) : $amount;
		/* translators: %s: the subscription price, for example "49,41 €" or "from 49,41 €" */
		$title = sprintf( __( 'With a subscription: %s', 'tasg-abo' ), $amount );
		// The saving follows the price, like on the badge. The badge setting switches it off.
		$percent = Settings::abo_label() ? AboLabel::percent( $product ) : '';
		$title  .= '' !== $percent ? ' (' . $percent . ')' : '';

		// The box already says "With a subscription", so the small line drops its own lead in.
		$line = preg_replace( '/^[^:]{1,40}:\s*/u', '', self::line( $product, $price, $from, $plan ) );

		echo '<div class="tasg-abo-price-box" style="display:block;box-sizing:border-box;max-width:100%;margin:10px auto 8px;padding:7px 10px;border-radius:6px;text-align:center;line-height:1.3;background-color:' . esc_attr( Settings::abo_label_bg() ) . ';color:' . esc_attr( Settings::abo_label_fg() ) . '">';
		echo '<div class="tasg-abo-price-line" style="font-size:15px;font-weight:800">' . esc_html( str_replace( ' %', "\u{00A0}%", $title ) ) . '</div>';

		if ( '' !== $line ) {
			echo '<div class="tasg-abo-unit-line" style="margin-top:2px;font-size:11.5px;font-weight:500;opacity:.92">' . esc_html( $line ) . '</div>';
		}

		echo '</div>';
	}

	/**
	 * The line for one subscriber price. Parts without a value (no piece count, no unit)
	 * are left out. Empty when nothing is left.
	 *
	 * @param bool      $from Prefix the values with "from", when the plans cost different amounts.
	 * @param Plan|null $plan The plan of this price, for the saving in the first year.
	 */
	public static function line( \WC_Product $product, float $price, bool $from = false, ?Plan $plan = null ): string {
		if ( $price <= 0 ) {
			return '';
		}

		$values = array(
			'{piece_price}' => self::per_piece( $product, $price ),
			'{year_saving}' => self::year_saving( $product, $price, $plan ),
			'{day_price}'   => self::per_day( $product, $price ),
			'{unit_price}'  => self::per_unit( $product, $price ),
		);

		// Neither a piece count nor a unit: nothing to show.
		if ( ! array_filter( $values ) ) {
			return '';
		}

		if ( $from ) {
			foreach ( $values as $key => $value ) {
				/* translators: %s: a price, for example "0,49 €" */
				$values[ $key ] = '' !== $value ? sprintf( __( 'from %s', 'tasg-abo' ), $value ) : '';
			}
		}

		// "·" and " / " separate the parts. A part whose placeholder has no value is
		// dropped; where a "·" stood next to it, the "·" is kept.
		$pieces  = preg_split( '/(\s*·\s*|\s+\/\s+)/u', Settings::abo_unit_line_text(), -1, PREG_SPLIT_DELIM_CAPTURE );
		$out     = '';
		$pending = '';

		for ( $i = 0, $n = count( $pieces ); $i < $n; $i += 2 ) {
			$part = $pieces[ $i ];
			$next = false !== strpos( $pieces[ $i + 1 ] ?? '', '·' ) ? ' · ' : ' / ';
			$skip = false;

			foreach ( $values as $key => $value ) {
				$skip = $skip || ( false !== strpos( $part, $key ) && '' === $value );
			}

			if ( $skip || '' === trim( $part ) ) {
				$pending = ' · ' === $next ? ' · ' : $pending;
				continue;
			}

			// A part stays together, the line only wraps at a separator or after a colon.
			$part    = str_replace( ' ', "\u{00A0}", trim( strtr( $part, $values ) ) );
			$out    .= ( '' !== $out ? $pending : '' ) . preg_replace( '/:\x{00A0}/u', ': ', $part );
			$pending = $next;
		}

		return $out;
	}

	private static function money( float $value ): string {
		return html_entity_decode( wp_strip_all_tags( wc_price( $value ) ), ENT_QUOTES, 'UTF-8' );
	}

	public static function pieces( \WC_Product $product ): int {
		$pieces = (int) $product->get_meta( '_tasg_abo_pieces' );

		if ( $pieces < 1 && preg_match( '/^\s*(\d+)/', wp_strip_all_tags( (string) $product->get_meta( '_custom_loop_text' ) ), $match ) ) {
			$pieces = (int) $match[1];
		}

		return max( 0, $pieces );
	}

	/**
	 * Subscription price per day, from the theme's "Reicht für (Tage)" field.
	 */
	private static function per_day( \WC_Product $product, float $price ): string {
		$days = absint( $product->get_meta( '_my_cost_per_day_days' ) );

		return $days > 0 ? self::money( $price / $days ) : '';
	}

	/**
	 * Orders of one subscription in its first 12 months: the first order today, then a
	 * renewal every period, as long as it falls before the same day next year.
	 */
	public static function orders_first_year( Plan $plan ): int {
		$start  = time();
		$end    = Period::add( $start, 1, 'year' );
		$anchor = (int) wp_date( 'j', $start );
		$count  = 0;

		// The cap only matters for test plans of minutes or hours.
		for ( $at = $start; $at < $end && $count < 400; $at = Period::add( $at, $plan->value, $plan->unit, $anchor ) ) {
			++$count;
		}

		return $count;
	}

	/**
	 * What a customer saves in the first year compared with buying one time every time.
	 */
	private static function year_saving( \WC_Product $product, float $price, ?Plan $plan ): string {
		$saving = (float) $product->get_price() - $price;

		return $plan && $saving > 0 ? self::money( $saving * self::orders_first_year( $plan ) ) : '';
	}

	private static function per_piece( \WC_Product $product, float $price ): string {
		$pieces = self::pieces( $product );

		return $pieces > 0 ? self::money( $price / $pieces ) : '';
	}

	/**
	 * Price per unit from the Germanized units, as "392,14 € / kg" or "39,21 € / 100 g".
	 */
	private static function per_unit( \WC_Product $product, float $price ): string {
		$amount = (float) wc_format_decimal( (string) $product->get_meta( '_unit_product' ) );
		$base   = (float) wc_format_decimal( (string) $product->get_meta( '_unit_base' ) );
		$unit   = (string) $product->get_meta( '_unit' );

		if ( $amount <= 0 || '' === $unit ) {
			return '';
		}

		$base = $base > 0 ? $base : 1.0;
		$term = get_term_by( 'slug', $unit, 'product_unit' );
		$name = $term && ! is_wp_error( $term ) ? $term->name : $unit;
		$per  = 1.0 === $base ? $name : wc_format_localized_decimal( (string) $base ) . ' ' . $name;

		// Non breaking spaces keep "392,14 € / kg" on one line.
		return self::money( $price / $amount * $base ) . "\u{00A0}/\u{00A0}" . $per;
	}

	/**
	 * Subscriber prices of the plans customers see. Test plans count only when
	 * the product has no other plan, like for the badge.
	 *
	 * @return float[]
	 */
	private static function plan_prices( \WC_Product $product ): array {
		$plans = Pricing::plans( $product );
		$real  = array_filter(
			$plans,
			static function ( $plan ) {
				return ! $plan->test;
			}
		);

		$prices = array();
		foreach ( array_keys( $real ? $real : $plans ) as $id ) {
			$prices[] = Pricing::subscriber_price( $product, (int) $id );
		}

		return $prices;
	}

	/**
	 * The plan with the lowest subscription price, by the same rules as plan_prices().
	 */
	private static function cheapest_plan( \WC_Product $product ): ?Plan {
		$plans = Pricing::plans( $product );
		$real  = array_filter(
			$plans,
			static function ( $plan ) {
				return ! $plan->test;
			}
		);
		$best  = null;
		$price = 0.0;

		foreach ( ( $real ? $real : $plans ) as $id => $plan ) {
			$value = Pricing::subscriber_price( $product, (int) $id );

			if ( null === $best || $value < $price ) {
				$best  = $plan;
				$price = $value;
			}
		}

		return $best;
	}

	private static function cheapest_price( \WC_Product $product ): float {
		$prices = self::plan_prices( $product );

		return $prices ? (float) min( $prices ) : 0.0;
	}

	private static function prices_differ( \WC_Product $product ): bool {
		$prices = self::plan_prices( $product );

		return $prices && min( $prices ) !== max( $prices );
	}
}
