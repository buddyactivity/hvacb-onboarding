<?php
/**
 * HVACB Onboarding invitation panel.
 *
 * Consolto owns the communication experience (chat, scheduling and contact
 * form). This file only renders the onboarding invitation UI and the three
 * communication CTAs.
 * v0.39: one-screen premium design (approved 22 Dec 2026).
 */
if (!defined('ABSPATH')) exit;

final class HVACB_Invite_Panel {

    public static function init() {
        // Communication actions are handled by Consolto; no legacy AJAX/chat/
        // booking/contact handlers are registered here.
    }

    private static function icon($name, $size = 22) {
        $p = [
            'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
            'receipt' => '<path d="M5 2h14v20l-3-2-2 2-2-2-2 2-2-2-3 2z"/><path d="M9 7h6M9 11h6M9 15h3"/>',
            'calendar' => '<rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18M9 16l2 2 4-4"/>',
            'megaphone'=> '<path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M15 9a4 4 0 0 1 0 6M18 6a8 8 0 0 1 0 12"/>',
            'star' => '<path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/>',
            'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
            'chat' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/><path d="M8.5 11h7M8.5 14h4"/>',
            'mail' => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="m3.5 7 8.5 6 8.5-6"/>',
            'repeat' => '<path d="M17 2l4 4-4 4"/><path d="M3 11V9a3 3 0 0 1 3-3h15"/><path d="M7 22l-4-4 4-4"/><path d="M21 13v2a3 3 0 0 1-3 3H3"/>',
            'bell' => '<path d="M6 17V11a6 6 0 1 1 12 0v6l1.5 2h-15z"/><path d="M10 21h4"/>',
            'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
            'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
            'gift' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M5 12v8a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-8M7.5 8a2.5 2.5 0 1 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 1 1 0 5"/>',
            'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
            'unlock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 7.5-1.9"/>',
            'tap' => '<path d="M9 11V5a2 2 0 0 1 4 0v6"/><path d="M13 10a2 2 0 0 1 4 1v2a6 6 0 0 1-6 6h-1a6 6 0 0 1-5-3l-2-3a2 2 0 0 1 3-2l1 1.5"/>',
            'scissors' => '<circle cx="6" cy="6" r="3"/><path d="M8.1 8.1 12 12M20 4 8.1 15.9"/><circle cx="6" cy="18" r="3"/><path d="M14.8 14.8 20 20"/>',
            'therm' => '<path d="M14 14.76V3.5a2.5 2.5 0 0 0-5 0v11.26a4.5 4.5 0 1 0 5 0z"/>',
            'truck' => '<path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
            'brief' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/>',
        ];
        return '<svg width="' . (int)$size . '" height="' . (int)$size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($p[$name] ?? '') . '</svg>';
    }

    private static function seal_path() {
        $pts = [];
        for ($i = 0; $i < 36; $i++) {
            $a = M_PI * $i / 18 - M_PI / 2;
            $r = $i % 2 ? 44 : 50;
            $pts[] = round(50 + $r * cos($a), 1) . ',' . round(50 + $r * sin($a), 1);
        }
        return 'M' . implode('L', $pts) . 'Z';
    }

    public static function render(array $c) {
        $ref = trim((string)($c['referred_by'] ?? ''));
        $months = max(1, (int)($c['free_months'] ?? 1));
        $money = isset($c['money']) && is_callable($c['money']) ? $c['money'] : function($v) { return '$' . number_format((float)$v, 0, '.', ','); };
        $brand = class_exists('HVACB_Pricing_Region') ? HVACB_Pricing_Region::brand() : 'HVACB';
        $pr = wp_parse_args((array)apply_filters('hvacb_invite_pricing', []), ['free_amount' => 700, 'rate' => 0.8, 'cap' => 39]);
        $free_amt = max(0, (float)$pr['free_amount']);
        $rate = max(0, (float)$pr['rate']);
        $cap = max(0, (float)$pr['cap']);
        $rate_lbl = rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.') . '%';
        $after_tx = $money(0) . ' on your first ' . $money($free_amt) . ' of business each month, then ' . $rate_lbl . ' of the rest' . ($cap > 0 ? ' and never more than ' . $money($cap) : '');
        $cap_txt = $money($cap);
        $seal_cls = strlen($cap_txt) > 4 ? ' hvx2-seal--long' : '';
        $expiry = (int)($c['expiry'] ?? 0);
        $months_title = $months . ' ' . ($months === 1 ? 'Month' : 'Months');
        $offer_big = $months . ($months === 1 ? ' MONTH' : ' MONTHS') . ' FREE';
        $cta_label = $months === 1 ? 'Claim my free month' : 'Claim my ' . $months . ' free months';
        $has_exp = $expiry > time();
        $ends_long = $has_exp ? ' · ENDS ' . strtoupper(wp_date('j F Y', $expiry)) : '';
        $ends_short = $has_exp ? ' · ENDS ' . strtoupper(wp_date('j M Y', $expiry)) : '';

        $industry_key = strtolower(sanitize_text_field((string)($c['industry'] ?? '')));
        $business_name = sanitize_text_field((string)($c['business_name'] ?? ''));
        if ($business_name === '') $business_name = 'Your Business';
        $vertical = 'other';
        if (preg_match('/salon|beauty|spa|barber|hair|nail/', $industry_key)) $vertical = 'salon';
        elseif (preg_match('/pack|mov|relocat|logistic|transport/', $industry_key)) $vertical = 'moving';
        elseif (preg_match('/hvac|heating|cooling|air.condition|ac.repair/', $industry_key)) $vertical = 'hvac';
        if ($vertical === 'other' && $industry_key === '' && preg_match('/hvac|heating|cooling|air.cond|furnace|refrigerat/i', $business_name)) $vertical = 'hvac';

        $heads = [
            'hvac' => 'Run your whole HVAC business from ',
            'salon' => 'Run your whole salon from ',
            'moving' => 'Run your whole moving business from ',
            'other' => 'Run your whole business from ',
        ];
        $badges = ['hvac' => 'therm', 'salon' => 'scissors', 'moving' => 'truck', 'other' => 'brief'];
        $sets = [
            'hvac' => [
                ['calendar', 'Online booking', 'Booked 24/7'],
                ['receipt', 'Quotes & invoices', 'Get paid online'],
                ['repeat', 'Maintenance plans', 'Repeat revenue'],
                ['users', 'Customer history', 'Every unit, every visit'],
                ['bell', 'Reminders', 'Tune-ups sent for you'],
                ['star', 'Reviews & rewards', 'More 5-star reviews'],
            ],
            'salon' => [
                ['calendar', 'Online booking', 'Booked 24/7'],
                ['receipt', 'Invoices', 'Get paid in a tap'],
                ['gift', 'Loyalty rewards', 'Win repeat clients'],
                ['users', 'Client history', 'Every client, every visit'],
                ['bell', 'Reminders', 'Fewer no-shows'],
                ['star', 'Reviews', 'More 5-star reviews'],
            ],
            'moving' => [
                ['calendar', 'Move bookings', 'Booked 24/7'],
                ['receipt', 'Quotes & invoices', 'Get paid online'],
                ['gift', 'Loyalty rewards', 'Win repeat moves'],
                ['users', 'Customer history', 'Every customer, every move'],
                ['bell', 'Reminders', 'Follow-ups sent for you'],
                ['star', 'Reviews', 'More 5-star reviews'],
            ],
            'other' => [
                ['calendar', 'Online booking', 'Booked 24/7'],
                ['receipt', 'Invoices', 'Get paid online'],
                ['gift', 'Loyalty rewards', 'Win repeat customers'],
                ['users', 'Customer history', 'Every customer, every visit'],
                ['bell', 'Reminders', 'Follow-ups sent for you'],
                ['star', 'Reviews', 'More 5-star reviews'],
            ],
        ];
        $tools = $sets[$vertical];
        $badge = $badges[$vertical];
        $logo_url = esc_url((string)apply_filters('hvacb_invite_logo_url', '', $business_name, $c));

        $mail_to = is_email($c['claim_email'] ?? '') ? $c['claim_email'] : 'support@hvacb.com';
        $subject = 'Claim My ' . $months_title . ' Free CRM Offer';
        $body = 'Hello ' . $brand . " Team,\n\nI would like to claim my " . $months . '-month free CRM offer for my business. Please guide me through the next steps.' . "\n\nThank you!";
        if ($business_name !== 'Your Business') $body .= "\n\nBusiness: " . $business_name;
        $body = (string)apply_filters('hvacb_invite_mail_body', $body, $business_name);
        $q = 'rawurlencode';
        $mailto = 'mailto:' . $mail_to . '?subject=' . $q($subject) . '&body=' . $q($body);
        $gmail = 'https://mail.google.com/mail/?view=cm&fs=1&to=' . $q($mail_to) . '&su=' . $q($subject) . '&body=' . $q($body);
        $outlook = 'https://outlook.live.com/mail/0/deeplink/compose?to=' . $q($mail_to) . '&subject=' . $q($subject) . '&body=' . $q($body);
        $copy = "To: " . $mail_to . "\nSubject: " . $subject . "\n\n" . $body;
        $use_url = (($c['claim_action'] ?? '') === 'url') && !empty($c['claim_url']);
        $claim_href = $use_url ? $c['claim_url'] : $mailto;
        // Claim buttons open the Consolto contact form straight away (handled by consolto-bridge.js).
        $claim_attr = 'data-hvx-claim' . ($use_url ? '' : ' data-hvx-open="contact"');
        $claim_h = $use_url ? esc_url($claim_href) : esc_attr($claim_href);
        $grads = [
            ['#22D3EE', '#3B82F6', 'rgba(59,130,246,.7)'],
            ['#A78BFA', '#7C3AED', 'rgba(124,58,237,.7)'],
            ['#FFB347', '#FF6A3D', 'rgba(255,106,61,.7)'],
            ['#34D399', '#059669', 'rgba(5,150,105,.7)'],
            ['#FB7185', '#E11D8F', 'rgba(225,29,143,.7)'],
            ['#FDE047', '#F59E0B', 'rgba(245,158,11,.7)'],
        ];
        ?>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;display=swap">
        <div class="hvx hvx2" id="hvacb-claimbar-expanded" role="dialog" aria-modal="true" aria-labelledby="hvx-title" hidden
            data-free="<?php echo esc_attr($months); ?>"
            data-brand="<?php echo esc_attr($brand); ?>"
            data-after="<?php echo esc_attr($after_tx); ?>">
            <div class="hvx-bg" aria-hidden="true"></div>
            <h2 class="hvx-sr" id="hvx-title">Your invitation from <?php echo esc_html($ref); ?></h2>
            <div class="hvx-stage hvx2-stage" data-s="open">
              <div class="hvx2-scroll">
                <div class="hvx2-canvas">
                    <div class="hvx2-rib">
                        <div class="hvx2-rt"><i class="hvx2-dot" aria-hidden="true"></i>
                            <span class="hvx2-rt-d">PRIVATE INVITATION · <?php echo esc_html($offer_big . $ends_long); ?></span>
                            <span class="hvx2-rt-t">PRIVATE INVITATION · <?php echo esc_html($offer_big . $ends_short); ?></span>
                            <span class="hvx2-rt-m">PRIVATE INVITATION<?php echo esc_html($ends_short); ?></span>
                        </div>
                        <div class="hvx2-ra">
                            <a class="hvx2-rb" <?php echo $claim_attr; ?> href="<?php echo $claim_h; ?>">Claim my offer →</a>
                            <button type="button" class="hvx2-x" data-hvx-close aria-label="Close invitation"><?php echo self::icon('close', 15); ?></button>
                        </div>
                    </div>

                    <div class="hvx2-card">
                        <div class="hvx2-cols">
                            <div class="hvx2-left">
                                <div class="hvx2-id">
                                    <div class="hvx2-logo"><?php if ($logo_url !== '') : ?><img src="<?php echo $logo_url; ?>" alt="<?php echo esc_attr($business_name); ?> logo"><?php else : ?><span><?php echo self::icon($badge, 34); ?></span><?php endif; ?></div>
                                    <div class="hvx2-who"><b><?php echo esc_html($business_name); ?></b><small>Personally invited by <?php echo esc_html($ref); ?></small></div>
                                </div>
                                <?php if ($has_exp) : ?>
                                <div class="hvx2-clock" data-claim-expiry="<?php echo esc_attr($expiry); ?>" role="timer">
                                    <div class="hvx2-ch"><span><i class="hvx2-dot" aria-hidden="true"></i>OFFER EXPIRES IN</span><small>Claim before <?php echo esc_html(wp_date('j F Y', $expiry)); ?></small></div>
                                    <div class="hvx2-tiles">
                                        <div><b data-claim-unit="d">00</b><span>DAYS</span></div>
                                        <div><b data-claim-unit="h">00</b><span>HOURS</span></div>
                                        <div><b data-claim-unit="m">00</b><span>MINUTES</span></div>
                                        <div><b data-claim-unit="s">00</b><span>SECONDS</span></div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <div class="hvx2-lo">
                                <div class="hvx2-offer">
                                    <em>YOUR INVITATION OFFER</em>
                                    <div class="hvx2-big" data-hvx-n6-wrap><?php echo esc_html($offer_big); ?></div>
                                    <p>Then <b><?php echo esc_html($money(0) . ' on your first ' . $money($free_amt)); ?></b> each month<?php echo $rate > 0 ? ', ' . esc_html($rate_lbl) . ' above that' : ''; ?><?php echo $cap > 0 ? ', never more than <b>' . esc_html($cap_txt) . '</b>' : ''; ?>.</p>
                                    <?php if ($cap > 0) : ?>
                                    <div class="hvx2-seal<?php echo esc_attr($seal_cls); ?>"><svg viewBox="0 0 100 100" aria-hidden="true" focusable="false"><path d="<?php echo esc_attr(self::seal_path()); ?>" fill="#FFD23F"/><circle cx="50" cy="50" r="38" fill="none" stroke="#2A0A33" stroke-opacity=".35" stroke-width="1.2" stroke-dasharray="2.5 3.3"/></svg><div><em>CAPPED AT</em><b><?php echo esc_html($cap_txt); ?></b><em>PER MONTH</em></div></div>
                                    <?php endif; ?>
                                </div>
                                <div class="hvx2-cw">
                                    <a class="hvx2-cta" <?php echo $claim_attr; ?> href="<?php echo $claim_h; ?>"><?php echo esc_html($cta_label); ?><span><?php echo self::icon('arrow', 20); ?></span></a>
                                    <div class="hvx2-ticks"><span><?php echo self::icon('check', 18); ?>No card needed</span><span><?php echo self::icon('check', 18); ?>About 2 minutes</span><span><?php echo self::icon('check', 18); ?>Stop any time</span></div>
                                </div>
                                </div>
                            </div>

                            <div class="hvx2-right">
                                <h1 class="hvx2-h1"><?php echo esc_html($heads[$vertical]); ?><span>one place.</span></h1>
                                <div class="hvx2-grid">
                                    <?php foreach ($tools as $i => $t) : $g = $grads[$i % 6]; ?>
                                    <div class="hvx2-f">
                                        <i style="background:linear-gradient(135deg,<?php echo esc_attr($g[0]); ?>,<?php echo esc_attr($g[1]); ?>);box-shadow:0 10px 18px -8px <?php echo esc_attr($g[2]); ?>"><?php echo self::icon($t[0], 22); ?></i>
                                        <b><?php echo esc_html($t[1]); ?></b>
                                        <span><?php echo esc_html($t[2]); ?></span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="hvx2-talk">
                            <div class="hvx2-tl"><em>NOT SURE YET?</em><b>Talk to us first</b><span>We will help you decide.</span></div>
                            <div class="hvx2-tbs">
                                <button type="button" class="hvx2-tb hvx2-tb--p" data-hvx-open="chat"><i><?php echo self::icon('chat', 22); ?></i><span><b>Chat with us</b><small>Ask anything now</small></span><u><?php echo self::icon('arrow', 18); ?></u></button>
                                <button type="button" class="hvx2-tb" data-hvx-open="call"><i><?php echo self::icon('phone', 22); ?></i><span><b>Book a call</b><small>Pick a date and time</small></span><u><?php echo self::icon('arrow', 18); ?></u></button>
                                <button type="button" class="hvx2-tb" data-hvx-open="contact"><i><?php echo self::icon('receipt', 22); ?></i><span><b>Fill a form</b><small>Send us your details</small></span><u><?php echo self::icon('arrow', 18); ?></u></button>
                            </div>
                        </div>
                    </div>
                </div>
              </div>
            </div>

            <div class="hvx-sheet" data-hvx-sheet hidden>
                <div class="hvx-sheet__scrim" data-hvx-sheet-close></div>
                <div class="hvx-sh hvx-esh" role="dialog" aria-modal="true" aria-labelledby="hvx-es-t">
                    <h3 id="hvx-es-t">Your email is ready</h3>
                    <p>Check it, then press <b>Send</b> in your email app. Nothing is sent until you do.</p>
                    <div class="hvx-mail"><div><span>To</span><?php echo esc_html($mail_to); ?></div><div><span>Subject</span><b><?php echo esc_html($subject); ?></b></div><div class="hvx-mb"><?php echo esc_html($body); ?></div></div>
                    <div class="hvx-mrow"><a target="_blank" rel="noopener" href="<?php echo esc_url($gmail); ?>">Open in Gmail</a><a target="_blank" rel="noopener" href="<?php echo esc_url($outlook); ?>">Open in Outlook</a><button type="button" data-hvx-copy="<?php echo esc_attr($copy); ?>">Copy details</button></div>
                    <small data-hvx-copymsg>Email didn’t open? Use one of the options above. Our team replies with your next steps.</small>
                    <button type="button" class="hvx-mx" data-hvx-sheet-close>Close</button>
                </div>
            </div>
        </div>
        <?php
    }
}

