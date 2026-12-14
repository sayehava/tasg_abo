<?php
/**
 * Purchase choice on the product page: a toggle "One-time purchase | Subscription",
 * with the plan details below it while the subscription is chosen.
 *
 * The text can be changed in the settings (or per product) and may use these
 * placeholders, which are calculated from the actual price:
 *   {price} {regular_price} {saving} {saving_percent} {plan} {period}
 * The same values exist as shortcodes: [tasg_abo_price] [tasg_abo_regular_price]
 * [tasg_abo_saving] [tasg_abo_saving_percent] [tasg_abo_plan] [tasg_abo_period]
 *
 * @package TasgAbo
 */

namespace TasgAbo\Frontend;

use TasgAbo\Plans\Plan;
use TasgAbo\Plans\PlanRepository;
use TasgAbo\Pricing;
use TasgAbo\Settings;

defined( 'ABSPATH' ) || exit;

final class ProductToggle {

	private const KEYS = array( 'price', 'regular_price', 'saving', 'saving_percent', 'plan', 'period' );

	/**
	 * Front end behaviour of the panel. With "Subscription" chosen:
	 * - the details of the plan show (plan choice, text, minimum term),
	 * - the quantity of the same form is 1, read only and hidden (with the theme's
	 *   +/- buttons, still in the form, so 1 is sent); "One-time purchase" shows it again
	 *   with the number the customer had,
	 * - the big price, the price per kg and the price per day next to the cart button
	 *   show the subscription values of the chosen plan (data-tasg-abo-swap), and the
	 *   one time values come back with "One-time purchase".
	 */
	private const SCRIPT = <<<'JS'
(function(){
function on(b){var r=b.querySelector('input[name="tasg_abo_subscribe"]:checked');return !!(r&&r.value==='1');}
function plan(b){var p=b.querySelector('[name="tasg_abo_plan"]');return p?p.value:'';}
function swap(b,f){
	var d=null;
	try{d=JSON.parse(b.getAttribute('data-tasg-abo-swap')||'{}')[plan(b)]||null;}catch(e){}
	var a=on(b)&&d,o=f.tasgAboOrig=f.tasgAboOrig||{};
	// The one time values are kept on the form: Germanized may replace the unit price element.
	[['.my-atc-price .price','price'],['.my-atc-gz .price-unit','unit'],['.wc-cost-per-day .ppday','day']].forEach(function(t){
		var el=f.querySelector(t[0]);
		if(!el){return;}
		if(!(t[1] in o)){if(a){return;}o[t[1]]=el.innerHTML;}
		var v=a&&d[t[1]]?d[t[1]]:o[t[1]];
		if(el.innerHTML!==v){el.innerHTML=v;}
	});
}
function lock(f,yes){
	var q=f.querySelector('input.qty,input[name="quantity"]');
	if(!q){return;}
	// The whole quantity column of the theme is hidden; the field stays in the form and sends 1.
	var w=q.closest('.my-atc-qty')||q.closest('.quantity')||q;
	if(yes){
		if(!q.hasAttribute('data-tasg-abo-qty')){q.setAttribute('data-tasg-abo-qty',q.value);}
		q.value='1';q.readOnly=true;q.setAttribute('aria-disabled','true');w.classList.add('tasg-abo-qty-locked');
	}else if(q.hasAttribute('data-tasg-abo-qty')){
		q.value=q.getAttribute('data-tasg-abo-qty')||'1';q.removeAttribute('data-tasg-abo-qty');
		q.readOnly=false;q.removeAttribute('aria-disabled');w.classList.remove('tasg-abo-qty-locked');
	}else{return;}
	q.dispatchEvent(new Event('change',{bubbles:true}));
}
function sync(b){
	var f=b.closest('form'),a=on(b),p=plan(b),x=b.querySelector('.tasg-abo-details');
	if(x){x.hidden=!a;}
	b.querySelectorAll('[data-plan]').forEach(function(e){e.hidden=e.getAttribute('data-plan')!==p;});
	if(f){lock(f,a);swap(b,f);}
}
document.addEventListener('change',function(e){
	var t=e.target,b=t&&t.closest?t.closest('.tasg-abo-toggle'):null;
	if(b&&(t.name==='tasg_abo_plan'||t.name==='tasg_abo_subscribe')){sync(b);}
});
function all(){document.querySelectorAll('.tasg-abo-toggle').forEach(sync);}
all();document.addEventListener('DOMContentLoaded',all);window.addEventListener('pageshow',all);
})();
JS;

	/**
	 * Values of the plan being rendered, for the shortcodes.
	 *
	 * @var array<string,string>|null
	 */
	private static $context = null;

	public function register(): void {
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'render' ) );

		foreach ( self::KEYS as $key ) {
			add_shortcode(
				'tasg_abo_' . $key,
				static function () use ( $key ) {
					return self::$context[ $key ] ?? '';
				}
			);
		}
	}

	/**
	 * Prices and savings for one plan of a product, as plain text.
	 *
	 * @return array<string,mixed>
	 */
	private function values( \WC_Product $product, Plan $plan ): array {
		$regular    = (float) $product->get_price();
		$subscriber = Pricing::subscriber_price( $product, $plan->id );
		$saving     = max( 0.0, $regular - $subscriber );
		$percent    = $regular > 0 ? (int) round( $saving / $regular * 100 ) : 0;
		$money      = static function ( float $value ): string {
			return html_entity_decode( wp_strip_all_tags( wc_price( $value ) ), ENT_QUOTES, 'UTF-8' );
		};

		return array(
			'price'          => $money( $subscriber ),
			'regular_price'  => $money( $regular ),
			'saving'         => $money( $saving ),
			'saving_percent' => number_format_i18n( $percent ) . ' %',
			'plan'           => $plan->title(),
			'period'         => $plan->period_label(),
			'_saving'        => $saving,
		);
	}

	/**
	 * The text under the checkbox for one plan: the product's own text, else the text
	 * from the settings (translatable with WPML String Translation), else the default.
	 */
	private function text( \WC_Product $product, Plan $plan ): string {
		$values   = $this->values( $product, $plan );
		$template = trim( (string) $product->get_meta( '_tasg_abo_box_text' ) );

		if ( '' === $template ) {
			$template = Settings::box_text_raw();

			if ( '' !== $template ) {
				$template = (string) apply_filters( 'wpml_translate_single_string', $template, PlanRepository::WPML_CONTEXT, 'subscribe-box-text' );
			}
		}

		if ( '' === $template ) {
			// The saving is already part of the toggle. A subscription cannot share the
			// cart with other items (SingleItemRule), which is what customers need to know.
			$template = __( 'Subscriptions are ordered separately from other items.', 'tasg-abo' );
		}

		foreach ( self::KEYS as $key ) {
			$template = str_replace( '{' . $key . '}', (string) $values[ $key ], $template );
		}

		self::$context = $values;
		$output        = do_shortcode( $template );
		self::$context = null;

		return wp_kses_post( $output );
	}

	/**
	 * Always shown for a plan with a minimum term, it is not part of the editable text.
	 */
	private function term_note( Plan $plan ): string {
		if ( '' === $plan->term_label() ) {
			return '';
		}

		/* translators: %s: length of the minimum term, for example "3 months" */
		return '<span class="tasg-abo-panel-note">' . esc_html( sprintf( __( 'Minimum term: %s. Cancel any time after that!', 'tasg-abo' ), $plan->term_label() ) ) . '</span>';
	}

	/**
	 * Subscription price per piece and per unit for one plan, empty without the data.
	 */
	private function unit_line( \WC_Product $product, int $plan_id, ?Plan $plan = null ): string {
		$line = AboUnitPrices::line( $product, Pricing::subscriber_price( $product, $plan_id ), false, $plan );

		return '' !== $line ? '<div class="tasg-abo-panel-unit">' . esc_html( $line ) . '</div>' : '';
	}

	/**
	 * Shown under the plan text when the plan includes free shipping.
	 */
	private function shipping_note( Plan $plan ): string {
		return $plan->free_shipping ? '<span class="tasg-abo-panel-note">' . esc_html__( 'Free shipping included.', 'tasg-abo' ) . '</span>' : '';
	}

	/**
	 * A colour from the settings with transparency, for example "rgba(255,255,255,.18)".
	 * Plain rgba instead of color-mix(), so older Safari and every other browser show the same.
	 */
	private static function alpha( string $hex, float $alpha ): string {
		$hex = ltrim( $hex, '#' );
		$hex = 3 === strlen( $hex ) ? $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2] : str_pad( substr( $hex, 0, 6 ), 6, 'f' );

		return sprintf( 'rgba(%d,%d,%d,%s)', hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ), rtrim( rtrim( number_format( $alpha, 2, '.', '' ), '0' ), '.' ) );
	}

	/**
	 * The panel look. Colours come from the badge settings, and the text colour is forced,
	 * so theme styles for labels and paragraphs do not win. The choice between one time
	 * purchase and subscription is a pair of real radio buttons drawn as a toggle: arrow
	 * keys, screen readers and forms work as usual, and every browser shows the same.
	 */
	private function css(): void {
		static $printed = false;

		if ( $printed ) {
			return;
		}

		$printed = true;
		$fg      = Settings::abo_label_fg();
		$soft    = self::alpha( $fg, .18 );
		$line    = self::alpha( $fg, .8 );
		$seg     = '.tasg-abo-panel .tasg-abo-seg';
		echo '<style>'
			. '.tasg-abo-panel{background:var(--tasg-abo-bg);border-radius:10px;padding:14px 16px;margin:8px 0 14px;font-size:14px;line-height:1.4;text-align:left;box-shadow:0 4px 14px rgba(0,0,0,.12)}'
			. '.tasg-abo-panel,.tasg-abo-panel *{color:var(--tasg-abo-fg)!important}'
			. '.tasg-abo-panel-title{font-size:17px;font-weight:700;margin:0 0 10px;padding-bottom:9px;border-bottom:1px solid ' . $soft . '}'
			. '.tasg-abo-sr{position:absolute!important;width:1px!important;height:1px!important;padding:0!important;margin:-1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;white-space:nowrap!important;border:0!important}'
			. '.tasg-abo-panel fieldset.tasg-abo-choice{display:flex;flex-wrap:wrap;gap:8px;min-width:0;margin:0!important;padding:0!important;border:0!important;background:none!important}'
			. $seg . '{position:relative;display:flex;flex:1 1 130px;min-width:0;margin:0!important;padding:0!important;cursor:pointer;font-weight:400;-webkit-tap-highlight-color:transparent}'
			. $seg . ' input{position:absolute;opacity:0;width:1px;height:1px;margin:0;padding:0;pointer-events:none;-webkit-appearance:none;appearance:none}'
			. $seg . '-box{position:relative;display:flex;flex-direction:column;justify-content:center;gap:1px;width:100%;box-sizing:border-box;min-height:48px;padding:8px 10px 8px 36px;border:2px solid ' . $line . ';border-radius:8px;background:transparent;font-size:13px;line-height:1.3;transition:background-color .15s,color .15s}'
			. $seg . '-check{position:absolute;left:11px;top:50%;width:16px;height:16px;margin-top:-8px;box-sizing:border-box;border:2px solid currentColor;border-radius:50%;background:transparent}'
			. $seg . ':hover input:not(:checked)+.tasg-abo-seg-box{background:' . $soft . '}'
			. $seg . ' input:checked+.tasg-abo-seg-box{background:var(--tasg-abo-fg);border-color:var(--tasg-abo-fg)}'
			. $seg . ' input:checked+.tasg-abo-seg-box,' . $seg . ' input:checked+.tasg-abo-seg-box *{color:var(--tasg-abo-bg)!important}'
			. $seg . ' input:checked+.tasg-abo-seg-box .tasg-abo-seg-check{border-width:5px}'
			. $seg . ' input:focus-visible+.tasg-abo-seg-box{outline:3px solid var(--tasg-abo-fg);outline-offset:2px}'
			. $seg . '-name{font-weight:700;font-size:13.5px}'
			. $seg . '-price{font-weight:800;font-size:15px}'
			. $seg . '-save{font-weight:600;font-size:12px}'
			. '.tasg-abo-panel [data-plan][hidden],.tasg-abo-details[hidden]{display:none!important}'
			. '.tasg-abo-details{margin-top:10px}'
			. '.tasg-abo-panel select{width:auto!important;max-width:100%;height:auto!important;min-height:0!important;margin:0 0 4px!important;padding:6px 26px 6px 10px!important;font-size:13px!important;line-height:1.3!important;background-color:' . $soft . '!important;border:1px solid ' . $line . '!important;border-radius:6px!important}'
			. '.tasg-abo-panel select option{color:#222!important;background:#fff}'
			. '.tasg-abo-panel .tasg-abo-text{margin-top:6px;font-size:13.5px}'
			. '.tasg-abo-panel .tasg-abo-text[hidden]{display:none}'
			. '.tasg-abo-panel-note{display:inline-block;margin:8px 6px 0 0;padding:3px 10px;border-radius:999px;background:' . $soft . ';font-weight:700;font-size:12.5px}'
			. '.tasg-abo-panel-unit{margin-top:6px;font-weight:700;font-size:13px}'
			. '.tasg-abo-panel-qty{margin-top:8px;font-size:12.5px;font-weight:700}'
			. 'form.cart .tasg-abo-qty-locked,form.cart.my-atc-form .my-atc-qty.tasg-abo-qty-locked{display:none!important}'
			. '.tasg-abo-panel-test{display:block;margin-top:8px;font-size:12px;opacity:.85}'
			. '.my-atc-gz .price-unit del{margin-right:6px;color:#888}.my-atc-gz .price-unit ins{background:none;text-decoration:none}'
			. '.tasg-abo-main-price,.tasg-abo-main-price .amount,.tasg-abo-main-price bdi{font-weight:800!important;color:#101010!important}'
			. '@media (forced-colors:active){' . $seg . '-box{border-color:ButtonText}' . $seg . ' input:checked+.tasg-abo-seg-box{border-width:4px}' . $seg . ' input:focus-visible+.tasg-abo-seg-box{outline-color:Highlight}}'
			. '@media (prefers-reduced-motion:reduce){' . $seg . '-box{transition:none}}'
			. '</style>';
	}

	/**
	 * What the price area next to the cart button shows with this subscription price:
	 * the big price, the price per unit in Germanized's own format and the price per day
	 * for the theme's "Reicht für" line. Empty values leave the one time value in place.
	 *
	 * @return array<string,string>
	 */
	private function swap_values( \WC_Product $product, float $price ): array {
		$values = array(
			'price' => '<span class="tasg-abo-main-price">' . wc_price( $price ) . '</span>',
			'unit'  => '',
			'day'   => '',
		);

		$gzd = function_exists( 'wc_gzd_get_product' ) && function_exists( 'wc_gzd_format_unit_price' ) ? wc_gzd_get_product( $product ) : null;

		if ( is_object( $gzd ) && is_callable( array( $gzd, 'get_unit_product' ) ) && is_callable( array( $gzd, 'get_unit_html' ) ) && is_callable( array( $gzd, 'get_unit_base_html' ) ) ) {
			$amount = (float) $gzd->get_unit_product();
			$base   = (float) $gzd->get_unit_base();
			$base   = $base > 0 ? $base : 1.0;

			if ( $amount > 0 ) {
				$values['unit'] = wc_gzd_format_unit_price( wc_price( $price / $amount * $base ), $gzd->get_unit_html(), $gzd->get_unit_base_html() );
			}
		}

		$days = absint( $product->get_meta( '_my_cost_per_day_days' ) );

		if ( $days > 0 ) {
			$values['day'] = ' ' . wc_price( $price / $days ) . ' ';
		}

		return $values;
	}

	public function render(): void {
		global $product;

		if ( ! $product instanceof \WC_Product || ! Pricing::is_enabled( $product ) ) {
			return;
		}

		$plans      = Pricing::plans( $product );
		$default_id = Pricing::default_plan_id( $plans, $product );
		$title      = AboLabel::text( $product );

		$this->css();
		$swap = array();
		foreach ( array_keys( $plans ) as $id ) {
			$swap[ $id ] = $this->swap_values( $product, Pricing::subscriber_price( $product, (int) $id ) );
		}

		echo '<div class="tasg-abo-toggle tasg-abo-panel" data-tasg-abo-swap="' . esc_attr( (string) wp_json_encode( $swap ) ) . '" style="--tasg-abo-bg:' . esc_attr( Settings::abo_label_bg() ) . ';--tasg-abo-fg:' . esc_attr( Settings::abo_label_fg() ) . '">';

		if ( '' !== $title ) {
			echo '<div class="tasg-abo-panel-title">' . esc_html( $title ) . '</div>';
		}

		$money = static function ( float $value ): string {
			return html_entity_decode( wp_strip_all_tags( wc_price( $value ) ), ENT_QUOTES, 'UTF-8' );
		};

		echo '<fieldset class="tasg-abo-choice"><legend class="tasg-abo-sr">' . esc_html__( 'How would you like to buy?', 'tasg-abo' ) . '</legend>';
		echo '<label class="tasg-abo-seg"><input type="radio" name="tasg_abo_subscribe" value="" checked><span class="tasg-abo-seg-box"><span class="tasg-abo-seg-check" aria-hidden="true"></span>';
		echo '<span class="tasg-abo-seg-name">' . esc_html__( 'One-time purchase', 'tasg-abo' ) . '</span><span class="tasg-abo-seg-price">' . esc_html( $money( (float) wc_get_price_to_display( $product ) ) ) . '</span></span></label>';
		echo '<label class="tasg-abo-seg"><input type="radio" name="tasg_abo_subscribe" value="1"><span class="tasg-abo-seg-box"><span class="tasg-abo-seg-check" aria-hidden="true"></span>';

		foreach ( $plans as $id => $plan ) {
			$values = $this->values( $product, $plan );
			$hidden = (int) $id === $default_id ? '' : ' hidden';

			/* translators: %s: the delivery interval, for example "45 days" */
			echo '<span class="tasg-abo-seg-name" data-plan="' . esc_attr( (string) $id ) . '"' . $hidden . '>' . esc_html( sprintf( __( 'Subscription every %s', 'tasg-abo' ), $plan->period_label() ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<span class="tasg-abo-seg-price" data-plan="' . esc_attr( (string) $id ) . '"' . $hidden . '>' . esc_html( $values['price'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

			if ( $values['_saving'] > 0 ) {
				/* translators: %s: the saving per order, for example "5,49 €" */
				echo '<span class="tasg-abo-seg-save" data-plan="' . esc_attr( (string) $id ) . '"' . $hidden . '>' . esc_html( sprintf( __( 'You save %s', 'tasg-abo' ), $values['saving'] ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}

		echo '</span></label></fieldset>';

		// One plan needs no choice: it is sent along hidden. Several plans get a list.
		if ( 1 === count( $plans ) ) {
			echo '<input type="hidden" name="tasg_abo_plan" value="' . esc_attr( (string) $default_id ) . '">';
		}

		echo '<div class="tasg-abo-details">';

		if ( count( $plans ) > 1 ) {
			echo '<select name="tasg_abo_plan" aria-label="' . esc_attr__( 'Plan', 'tasg-abo' ) . '">';
			foreach ( $plans as $id => $plan ) {
				$label = $plan->display_name();
				$name  = ( '' !== $label ? $label . ' (' . $plan->period_label() . ')' : $plan->period_label() ) . ': ' . $money( Pricing::subscriber_price( $product, (int) $id ) );
				echo '<option value="' . esc_attr( (string) $id ) . '"' . selected( (int) $id === $default_id, true, false ) . '>' . esc_html( $name ) . '</option>';
			}
			echo '</select>';
		}

		foreach ( $plans as $id => $plan ) {
			echo '<div class="tasg-abo-text" data-plan="' . esc_attr( (string) $id ) . '"' . ( (int) $id === $default_id ? '' : ' hidden' ) . '><div>' . $this->text( $product, $plan ) . '</div>' . $this->unit_line( $product, (int) $id, $plan ) . $this->term_note( $plan ) . $this->shipping_note( $plan ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo '<div class="tasg-abo-panel-qty">' . esc_html__( 'A subscription is always for one piece per delivery.', 'tasg-abo' ) . '</div>';
		echo '</div>';

		if ( Settings::admin_only() ) {
			echo '<small class="tasg-abo-panel-test">' . esc_html__( 'Test phase: only shop managers can see this option.', 'tasg-abo' ) . '</small>';
		}

		echo '</div>';

		// Shows the text of the chosen plan, and locks the quantity at 1 while the
		// subscription is ticked. Small, plain and only printed once.
		static $script = false;
		if ( ! $script ) {
			$script = true;
			echo '<script>' . self::SCRIPT . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
}
