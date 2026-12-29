<?php
/**
 * HVACB Onboarding: pricing region (International or India) and brand name.
 *
 * One setting decides which usage pricing the invitation panel shows on this site.
 * Both price lists are stored, so switching the region never loses the other one.
 * A second setting, the brand name, is what the invitation says to visitors
 * (HVACB on the HVACB.com site, Gatiy on the Gatiy.com site).
 * Admin page: Settings > HVACB Onboarding Pricing.
 *
 * Hooks used (nothing in the other plugins is touched):
 *  - 'hvacb_invite_pricing'  : free amount, rate and cap for the active region.
 *  - 'option_hvacb_onboarding_link_settings' / 'default_option_...' : currency symbol (and the
 *    optional claim email and WhatsApp number) for the active region, front end only.
 *  - 'hvacb_invite_region'   : lets code force a region, for example by domain.
 *  - 'hvacb_invite_brand'    : lets code force the brand name.
 */
if (!defined('ABSPATH')) exit;

final class HVACB_Pricing_Region {
	const OPT   = 'hvacb_onboarding_pricing';
	const GROUP = 'hvacb_onboarding_pricing_group';

	public static function init() {
		add_filter('hvacb_invite_pricing', [__CLASS__, 'pricing_filter'], 10);
		add_filter('option_hvacb_onboarding_link_settings', [__CLASS__, 'link_settings_filter'], 20);
		add_filter('default_option_hvacb_onboarding_link_settings', [__CLASS__, 'link_settings_filter'], 20);
		add_action('admin_menu', [__CLASS__, 'admin_menu']);
		add_action('admin_init', [__CLASS__, 'register']);
		add_action('admin_notices', [__CLASS__, 'notice']);
	}

	/* ---------- data ---------- */

	public static function defaults() {
		return [
			'region'   => 'international',
			'brand'    => 'HVACB',
			'profiles' => [
				'international' => ['currency' => '$', 'free_amount' => 700, 'rate' => 0.8, 'cap' => 39, 'claim_email' => '', 'whatsapp_phone' => ''],
				'india'         => ['currency' => "\u{20B9}", 'free_amount' => 25000, 'rate' => 0.8, 'cap' => 2400, 'claim_email' => '', 'whatsapp_phone' => ''],
			],
		];
	}

	public static function labels() {
		return ['international' => 'International', 'india' => 'India'];
	}

	public static function settings() {
		$d = self::defaults();
		$s = get_option(self::OPT, []);
		$s = is_array($s) ? $s : [];
		$brand = isset($s['brand']) ? trim((string) $s['brand']) : '';
		$out = [
			'region'   => isset($s['region']) ? $s['region'] : $d['region'],
			'brand'    => $brand !== '' ? $brand : $d['brand'],
			'profiles' => [],
		];
		foreach ($d['profiles'] as $key => $profile) {
			$saved = (isset($s['profiles'][$key]) && is_array($s['profiles'][$key])) ? $s['profiles'][$key] : [];
			$out['profiles'][$key] = wp_parse_args($saved, $profile);
		}
		return $out;
	}

	public static function region() {
		$s = self::settings();
		$r = (string) apply_filters('hvacb_invite_region', $s['region']);
		return isset($s['profiles'][$r]) ? $r : 'international';
	}

	public static function profile() {
		$s = self::settings();
		return $s['profiles'][self::region()];
	}

	/** The name the invitation uses for the product and team (for example HVACB or Gatiy). */
	public static function brand() {
		$s = self::settings();
		$b = trim((string) apply_filters('hvacb_invite_brand', $s['brand']));
		return $b !== '' ? $b : 'HVACB';
	}

	/* ---------- front-end filters ---------- */

	public static function pricing_filter($pr) {
		$p  = self::profile();
		$pr = is_array($pr) ? $pr : [];
		return array_merge($pr, [
			'free_amount' => (float) $p['free_amount'],
			'rate'        => (float) $p['rate'],
			'cap'         => (float) $p['cap'],
		]);
	}

	public static function link_settings_filter($value) {
		if (is_admin()) { return $value; } // never write these overrides back from an admin form.
		$value = is_array($value) ? $value : [];
		$p = self::profile();
		if (trim((string) $p['currency']) !== '') { $value['currency_symbol'] = $p['currency']; }
		if (is_email($p['claim_email'])) { $value['claim_email'] = $p['claim_email']; }
		$wa = preg_replace('/[^0-9]/', '', (string) $p['whatsapp_phone']);
		if ($wa !== '') { $value['whatsapp_phone'] = $wa; }
		return $value;
	}

	/* ---------- admin ---------- */

	public static function register() {
		register_setting(self::GROUP, self::OPT, ['sanitize_callback' => [__CLASS__, 'sanitize']]);
	}

	public static function sanitize($in) {
		$in  = is_array($in) ? $in : [];
		$d   = self::defaults();
		$out = ['region' => 'international', 'brand' => $d['brand'], 'profiles' => []];
		$region = isset($in['region']) ? sanitize_key($in['region']) : $d['region'];
		$out['region'] = isset($d['profiles'][$region]) ? $region : $d['region'];
		$brand = sanitize_text_field(isset($in['brand']) ? (string) $in['brand'] : '');
		$out['brand'] = $brand !== '' ? mb_substr($brand, 0, 40) : $d['brand'];
		foreach ($d['profiles'] as $key => $def) {
			$p = (isset($in['profiles'][$key]) && is_array($in['profiles'][$key])) ? $in['profiles'][$key] : [];
			$cur = sanitize_text_field(isset($p['currency']) ? (string) $p['currency'] : '');
			$out['profiles'][$key] = [
				'currency'       => $cur !== '' ? mb_substr($cur, 0, 6) : $def['currency'],
				'free_amount'    => max(0, (float) (isset($p['free_amount']) ? $p['free_amount'] : $def['free_amount'])),
				'rate'           => max(0, min(100, (float) (isset($p['rate']) ? $p['rate'] : $def['rate']))),
				'cap'            => max(0, (float) (isset($p['cap']) ? $p['cap'] : $def['cap'])),
				'claim_email'    => sanitize_email(isset($p['claim_email']) ? (string) $p['claim_email'] : ''),
				'whatsapp_phone' => preg_replace('/[^0-9]/', '', isset($p['whatsapp_phone']) ? (string) $p['whatsapp_phone'] : ''),
			];
		}
		return $out;
	}

	public static function admin_menu() {
		add_options_page('HVACB Onboarding Pricing', 'HVACB Onboarding Pricing', 'manage_options', 'hvacb-onboarding-pricing', [__CLASS__, 'page']);
	}

	public static function notice() {
		if (!current_user_can('manage_options') || !isset($_GET['page']) || $_GET['page'] !== 'hvacb-salon-claim') { return; }
		$labels = self::labels();
		echo '<div class="notice notice-info"><p>Invitation pricing region: <strong>' . esc_html($labels[self::region()]) . '</strong>, brand name: <strong>' . esc_html(self::brand()) . '</strong>. Change them, and edit the price lists, under <a href="' . esc_url(admin_url('options-general.php?page=hvacb-onboarding-pricing')) . '">Settings &gt; HVACB Onboarding Pricing</a>.</p></div>';
	}

	private static function summary($p) {
		$cur  = (string) $p['currency'];
		$fmt  = function ($v) use ($cur) { return $cur . number_format((float) $v, 0, '.', ','); };
		$rate = rtrim(rtrim(number_format((float) $p['rate'], 2, '.', ''), '0'), '.') . '%';
		$line = $fmt(0) . ' on the first ' . $fmt($p['free_amount']) . ' a month, then ' . $rate . ' of the rest';
		if ((float) $p['cap'] > 0) {
			$line .= ', never more than ' . $fmt($p['cap']) . ' a month';
			if ((float) $p['rate'] > 0) {
				$line .= ' (the cap is reached at ' . $fmt((float) $p['free_amount'] + (float) $p['cap'] / ((float) $p['rate'] / 100)) . ' of monthly business)';
			}
		}
		return $line . '.';
	}

	public static function page() {
		if (!current_user_can('manage_options')) { return; }
		$s = self::settings();
		$labels = self::labels();
		$name = self::OPT;
		echo '<div class="wrap"><h1>HVACB Onboarding Pricing</h1>';
		settings_errors();
		echo '<p>Choose the brand name and which price list the invitation panel shows on this site. Free months are set separately under HVACB Onboarding &gt; Claim &amp; More Features Links.</p>';
		echo '<form method="post" action="options.php">';
		settings_fields(self::GROUP);
		echo '<table class="form-table" role="presentation">';
		echo '<tr><th scope="row"><label for="hvacb_pricing_brand">Brand name for this site</label></th><td><input type="text" id="hvacb_pricing_brand" class="regular-text" maxlength="40" name="' . esc_attr($name) . '[brand]" value="' . esc_attr($s['brand']) . '"><p class="description">What the invitation calls the product and team in the Book a call and Chat windows, the claim email and the WhatsApp message (for example HVACB on the HVACB.com site, Gatiy on the Gatiy.com site). Use the claim email and WhatsApp number below to send claims to the matching team.</p></td></tr>';
		echo '<tr><th scope="row"><label for="hvacb_pricing_region">Pricing region for this site</label></th><td><select id="hvacb_pricing_region" name="' . esc_attr($name) . '[region]">';
		foreach ($labels as $key => $label) {
			echo '<option value="' . esc_attr($key) . '" ' . selected($s['region'], $key, false) . '>' . esc_html($label) . '</option>';
		}
		echo '</select><p class="description">International shows dollars. India shows rupees. The region and the brand are separate, so either brand can use either price list.</p></td></tr></table>';
		foreach ($labels as $key => $label) {
			$p = $s['profiles'][$key];
			$n = esc_attr($name) . '[profiles][' . esc_attr($key) . ']';
			echo '<h2>' . esc_html($label) . ' pricing</h2><table class="form-table" role="presentation">';
			echo '<tr><th scope="row">Currency symbol</th><td><input type="text" class="small-text" maxlength="6" name="' . $n . '[currency]" value="' . esc_attr($p['currency']) . '"></td></tr>';
			echo '<tr><th scope="row">No charge on the first</th><td><input type="number" min="0" step="1" class="regular-text" name="' . $n . '[free_amount]" value="' . esc_attr($p['free_amount']) . '"> <span class="description">of monthly business run through the system</span></td></tr>';
			echo '<tr><th scope="row">Then this percentage</th><td><input type="number" min="0" max="100" step="0.01" class="small-text" name="' . $n . '[rate]" value="' . esc_attr($p['rate']) . '"> % <span class="description">of the amount above that</span></td></tr>';
			echo '<tr><th scope="row">Never more than (per month)</th><td><input type="number" min="0" step="1" class="regular-text" name="' . $n . '[cap]" value="' . esc_attr($p['cap']) . '"> <span class="description">0 means no cap (the seal is hidden)</span></td></tr>';
			echo '<tr><th scope="row">Claim email (optional)</th><td><input type="email" class="regular-text" name="' . $n . '[claim_email]" value="' . esc_attr($p['claim_email']) . '"> <span class="description">Leave blank to use the address in Claim &amp; More Features Links.</span></td></tr>';
			echo '<tr><th scope="row">WhatsApp number (optional)</th><td><input type="text" class="regular-text" name="' . $n . '[whatsapp_phone]" value="' . esc_attr($p['whatsapp_phone']) . '"> <span class="description">Digits only, with country code. Leave blank to use the number in Claim &amp; More Features Links.</span></td></tr>';
			echo '<tr><th scope="row">Reads as</th><td><em>' . esc_html(self::summary($p)) . '</em></td></tr>';
			echo '</table>';
		}
		submit_button('Save Pricing');
		echo '</form></div>';
	}
}
HVACB_Pricing_Region::init();
