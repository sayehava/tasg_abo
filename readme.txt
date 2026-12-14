=== Tasg Abo ===
Requires at least: 6.4
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.20.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Subscriptions for WooCommerce simple products, charged through the saved Stripe payment method (PayPal is experimental).

== Description ==

Customers tick "Subscribe and save" on a product page and choose an interval. The plugin then creates a standard WooCommerce order on schedule and charges the saved Stripe payment method until the customer cancels.

* Email design is your choice (WooCommerce > Settings > Subscriptions > Settings > Email design): YayMail, the built-in editor, or automatic (YayMail if installed). With YayMail the emails appear under YayMail > Email templates with their own shortcodes.
* WPML: the subscribe settings are copied to product translations (wpml-config.xml), plan names can be translated in WPML > String Translation (context "Tasg Abo"), the customer's language is taken at checkout and emails are sent in that language, with texts per language in the email editor.
* All settings live in one tab, WooCommerce > Settings > Subscriptions, with sub-tabs: Settings, Plans, Subscriptions, Emails, Diagnostics.
* Plans: define periods (minutes up to months) under WooCommerce > Settings > Subscriptions > Plans, each with its own reminder time. Mark short test plans as visible to shop managers only.
* Per product: enable, choose one or more plans, percent or fixed subscriber discount, with an optional discount per plan.
* A reminder email goes out before every charge, as long before as the plan says. Nothing is charged without it. It contains links to skip, pause or cancel without logging in.
* Pause covers the next order. Afterwards the customer is asked up to three times to continue or cancel, then the subscription is cancelled.
* Renewal orders are normal WooCommerce orders. The status after payment is chosen in the settings, so invoice and shipping automations keep working.
* If a payment fails, no order is kept and the subscription is cancelled. The customer is informed.
* Address, shipping method and cost follow the last order of the subscription: the first renewal copies the first order, the second copies the first renewal, and so on. Free shipping can be granted per subscription or for all active subscriptions, with an optional end date.
* Customers manage their subscriptions under My Account > Subscriptions: see plan, next order, address and past orders, and cancel, skip, pause, continue, change the address, change the plan or choose another saved Stripe payment method. The shop owner decides in the settings which of these (except cancelling) customers may do. The reminder email only offers the options that are switched on.
* Test orders: subscriptions made during the test phase or from a test plan are marked, and so are their orders (order meta, private note, optional line in the customer note), so tests with real data and real automation can be told apart.
* Activity log: every step the plugin takes is logged (ids and results only, no card, address or email data) and shown with a filter and a download button under WooCommerce > Settings > Subscriptions > Diagnostics. A fatal PHP error inside the plugin is recorded there too.
* Privacy: subscriptions are included in the WordPress personal data export and erase tools, and suggested privacy policy text is added. The plugin stores no card or bank data.
* An email warns customers whose saved Stripe card expires before the next order, so they can pick another card in time. It can be switched off and the number of days is set in the settings.
* The reminder email shows the address of the next order and a link to correct it before the order is placed.
* Under the subscribe checkbox a short text shows how much the customer saves, calculated from the actual price with placeholders or shortcodes, and the text follows the chosen plan. It can be set globally or per product and translated with WPML.
* The cart is arranged automatically (the newest choice wins) or a message is shown, as the shop owner chooses.
* A subscription must be ordered on its own, for one piece: no other product can be in the cart.
* No card data is stored by the plugin. Payment references stay with the payment plugin on the orders.
* Emails are real WooCommerce emails. A built in editor (WooCommerce > Settings > Subscriptions > Emails) lets you write subject, heading and text per language. Logo and colours come from the WooCommerce email settings. They are sent in the language of the original order (WPML).
* Scheduling uses the Action Scheduler that ships with WooCommerce.

== Installation ==

1. Upload the plugin folder to wp-content/plugins and activate it.
2. Make sure WooCommerce and the WooCommerce Stripe Gateway are active and Stripe is configured. For PayPal also install WooCommerce PayPal Payments with saving of payment methods enabled, then switch PayPal on in the subscription settings.
3. Open WooCommerce > Settings > Subscriptions and choose the renewal order status.
4. Create your plans under WooCommerce > Settings > Subscriptions > Plans.
5. Edit a product and enable the subscription fields on the General tab, then tick the plans it offers.

== Changelog ==

= 0.20.0 =
* New placeholder {year_saving} for the subscription price line: what a customer saves in the first year compared with buying one time (saving per order times the orders of the first 12 months, counted with the renewal date maths of the plan).
* The default line is now "With a subscription: {year_saving} saved in the first year / {day_price} a day · {unit_price}" instead of the price per capsule. {piece_price} still works in a custom line.

= 0.19.4 =
* Product page: the hidden quantity now also hides with the theme layout, whose rule for the quantity column was stronger.

= 0.19.3 =
* Product page: while the subscription is chosen the quantity field is hidden instead of greyed out. It stays in the form and sends 1.

= 0.19.2 =
* Product page: switching back to the one time purchase always brings back the original prices, also after Germanized has refreshed the price per kg.

= 0.19.1 =
* Product page: the toggle says "Subscription every 80 days", and the big subscription price next to the cart button has the same dark colour as the one time price.

= 0.19.0 =
* Product page: the "Subscribe and save" checkbox is now a toggle "One-time purchase | Subscription every N days", each with its price, the subscription with the saving. Real radio buttons underneath: keyboard (arrow keys), screen readers and Windows high contrast work, and it looks the same in every browser (no system checkbox, no color-mix()).
* Product page: the big price, the price per kg and the price per day next to the cart button switch to the subscription values while the subscription is chosen.
* Product page: plan details (plan list, text, minimum term, free shipping, one piece note) only show while the subscription is chosen.
* Default panel text is now "Subscriptions are ordered separately from other items." instead of "Only this product stays in your cart.".

= 0.18.1 =
* Shop and front page: the saving in the green box is in brackets, "84,92 € (-15 %)".

= 0.18.0 =
* Shop and front page: the "Cheaper with a subscription" badge under the title is gone. The subscription price, the saving and the small line of prices per capsule, per day and per kg are now one green box under the price ("With a subscription: 84,92 € (-15 %)"). The product page panel is unchanged.

= 0.17.0 =
* Shop and front page: a bold line "With a subscription: 49,41 €" right under the price, with the small line of prices per capsule, per day and per kg under it. Both now sit above the cost per day line of the theme.

= 0.16.1 =
* Product page: the minimum term note says that the subscription can be cancelled any time after it.

= 0.16.0 =
* Product page: while "Subscribe and save" is ticked the quantity is 1, greyed out and cannot be changed, with a note in the panel. Unticking brings back the previous quantity.

= 0.15.3 =
* Unit price line wraps only between its parts.

= 0.15.2 =
* Unit price line also shows the subscription price per day ({day_price}, from "Reicht für (Tage)").

= 0.15.1 =
* Unit price line centred in the shop, the price per unit no longer breaks in two lines.

= 0.15.0 =
* Subscription price per piece and per unit ("With a subscription: 0,55 € per capsule · 392,14 € / kg") in the shop under the cost per day and in the subscribe panel. Text in the settings, pieces per pack on the product.
* A product with one plan shows the plan name instead of a choice.

= 0.14.1 =
* Product page: badge and subscribe controls form one panel in the badge colours, with the badge text as its title.

= 0.14.0 =
* Subscription badge: products that offer a subscription show a badge like "Cheaper with a subscription -10 %" in the shop and on the product page, in the place and style of the sale badge. Text and colours are set in the settings.

= 0.13.0 =
* Plans: new option No coupons. Coupons do not work on such a plan, the customer is told that coupons cannot be combined with the plan discount.

= 0.12.3 =
* Subscriptions list: Payment method column (Stripe or PayPal, with the method chosen at checkout).

= 0.12.2 =
* Subscriptions list: the column is now Payments and counts the first order too (paid = first order + paid renewals).

= 0.12.1 =
* Renewal counts: renewals that were paid and refunded later count as paid when the past is counted.

= 0.12.0 =
* Subscriptions list: a Renewals column with the paid renewals and the failed renewal tries of each subscription, the customer name next to the email and the plan under the product. Paid renewals made before are counted from their orders; failed tries count from this version on (declined tries leave no order). Stripe or PayPal not reachable is not counted as failed.

= 0.11.2 =
* Fix: logged-in customers could not pay a subscription by card ("savePaymentMethod cannot be used unless the Checkout Session was created with saved_payment_method_options[payment_method_save]=enabled"). 0.10.3 removed the save option of the Stripe plugin from the checkout session, but its checkout script still asks to save. The option stays now; saving for renewals is still forced.

= 0.11.1 =
* The Stripe sandbox of 0.11.0 is replaced by a renewal test (Subscriptions > Renewal test). It creates nothing in WooCommerce: a Stripe test customer gets a Stripe test card, the same code as a real renewal charges it, and the page shows what the subscription would do. Cases: normal card, card not saved at the first payment, bank declines, bank asks for 3D Secure. It only runs with a Stripe test secret key, and the test customer is deleted afterwards.
* The renewal charge is one function (StripeCharger::charge_method), used by renewals and by the test.
* Stripe subscription orders still note their Stripe mode at checkout.

= 0.11.0 =
* Personal Stripe sandbox: a switch in the admin bar for shop managers. With it on, only that shop manager pays with the Stripe test keys and test cards. All other visitors and all live orders keep the live keys, and Stripe test webhooks are recognised by livemode false. While it is on, only Stripe is offered.
* Sandbox orders run like real ones (subscription, emails, reminder, renewal) but get the order status "Sandbox". They are hidden from the normal order list and analytics, take no stock, get no Germanized Pro invoice and start no shipment or packing slip automation. Every email about them has [SANDBOX] in the subject. Renewals of a sandbox subscription stay in the sandbox.
* Every Stripe subscription order now notes its Stripe mode at checkout, so renewals use the right keys also after an Adaptive Pricing payment.

= 0.10.3 =
* Stripe with Adaptive Pricing pays through a Stripe Checkout Session, which Stripe turns into the payment itself. A session for a subscription cart now asks Stripe to keep the payment method for renewals (payment_intent_data setup_future_usage). A session made before the subscription came into the cart is replaced, because Stripe cannot change this later.
* Later updates of a finished Stripe payment are no longer touched.

= 0.10.2 =
* Stripe: the save for renewals setting is now also added on the last step before a payment request goes to Stripe, because Optimized Checkout can create the payment without the intent request filter. Every decision is logged ("saving for renewals ...").
* Payment method page: choose which saved method pays, make one the default or delete one (not while a running subscription still pays with it), and a button in the shop's add to cart style to add a new method. After adding, the customer comes back to this page.
* Cancel form: the input fields get a light border.

= 0.10.1 =
* Plan switching is removed (setting, My Account button, page, email line, {plan_url}). Customers cancel and subscribe to the new plan; during a minimum term the new subscription is possible once the old one has ended.

= 0.10.0 =
* Plans can include free shipping (Plans > Free shipping), alone (product discount 0) or together with a discount. It applies to the first order and every renewal. The shipping method stays the same for label and invoice automation, only its price is 0; at checkout it reads "(free with your subscription)" and the product page says "Free shipping included."

= 0.9.1 =
* The customer pages use the theme's normal page header (not the transparent front page header) and the summary stacks on phones.
* The page stylesheet carries its file time in the version, so the server cache serves every change at once.
* YayMail: the skip and pause link texts follow the customer's language.

= 0.9.0 =
* The pages behind the email links (skip, pause, continue, address, plan, payment method) are shown inside the shop theme with its header and footer, a summary of the next order and forms that work on phones.
* Skip explains which order is left out and when the next one comes. Pause now offers the lengths set under Settings > Pause lengths (default 1, 2 and 3 months), shows the date of the next order for each, and the subscription continues by itself when the pause ends.
* The payment method page shows the login form on the page instead of the WordPress login screen.
* YayMail: links can be clickable text, for example [yaymail_tasg_abo_address_url text="Change address"]; the skip and pause lines are clickable.
* My Account shows "Paused until" and the real date of the next order.
* German texts for the new pages and the PayPal texts.

= 0.8.0 =
* A declined renewal payment no longer cancels the subscription at once. It stays active, the customer gets the new email "Subscription payment will be retried" (with {retry_date} and the link to change the payment method), and the same order is tried again 1, 3 and 5 days after it was due. Only when the last try fails is the subscription cancelled with the "Subscription payment failed" email. Plans shorter than a day retry after 5, 15 and 25 minutes.
* Choosing another payment method during the retries tries again at once.
* The subscription list shows a waiting retry.

= 0.7.0 =
* Emails go to the billing email of the order, like the WooCommerce order emails, also when the email was changed at checkout. The name comes from the order too.
* YayMail: sent subscription emails now use the template designed in YayMail (before, only the preview did), in the language of the subscription.
* Skip and pause links are empty during the minimum term. New placeholders {skip_line} and {pause_line} (YayMail [yaymail_tasg_abo_skip_line] and [yaymail_tasg_abo_pause_line]) print the whole line or nothing.
* Stripe: the first payment now saves the payment method on the Stripe customer, so renewals can be charged. Renewals use the Stripe mode (live or test) of the first payment.
* PayPal: test orders can pay in the PayPal sandbox with their own sandbox credentials, renewals stay in the sandbox, customers always pay live.

= 0.6.0 =
* New email "Subscription confirmation", sent to the customer when a subscription starts (product, plan, next order, links to manage it). Editable in WooCommerce > Settings > Emails and in YayMail, with German translation.
* YayMail: the placeholders now work in the cancellation confirmation template, where they showed as raw codes.

= 0.5.3 =
* YayMail: the default templates of the subscription emails no longer contain their own logo and footer blocks, so the global header and footer of YayMail are used. Reset a template in YayMail to get the new default.

= 0.5.2 =
* YayMail preview: an order without a subscription now shows its own customer, product, shipping address and total.

= 0.5.1 =
* YayMail preview: when an order of a subscription is picked, the placeholders show that subscription (customer, product, next date, amount, address and the real links). Orders without a subscription show their own customer and product. Sample links now differ from each other.

= 0.5.0 =
* PayPal now uses its own connection to PayPal (client ID and secret in the settings, with a test mode) instead of the WooCommerce PayPal Payments plugin. The customer approves the payment and later charges at PayPal during checkout, so PayPal works for recurring payments in Germany.

= 0.4.0 =
* Elementor widgets "Cancellation form" and "Cancel contracts button" with style controls, to build the cancel page in the site's own design.

= 0.3.1 =
* WPML: the cancel page gets a language, so it is no longer redirected to the home page. Other languages use the translated page.

= 0.3.0 =
* One cancel page for everyone: My Account button, reminder email link, the shortcode [tasg_abo_cancel_button] and the short link /?tasg-abo-cancel=1 all lead to it. Logged in customers see their subscriptions, others enter the order number and questions chosen in the settings.
* Cancellation confirmation email with content, date and time of receipt and the end of the contract.
* The text of the cancel button is editable.

= 0.2.1 =
* The one subscription per product rule is also checked at checkout, by the account behind the billing email.
* Reminder emails with an older custom text get the minimum term note added at the end.

= 0.2.0 =
* Minimum term per plan. A cancellation inside the term ends with the term, skip and pause are not possible during it.
* One running subscription per product and customer.
* The term is shown on the product page, in the cart, on the order and in the reminder email.
* German translation of the new texts.

= 0.1.0 =
* First version.
