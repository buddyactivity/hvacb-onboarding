<?php
/**
 * Plugin Name: HVACB Onboarding
 * Description: Business claim and onboarding experience for HVACB websites.
 * Version: 0.13.3
 * Author: HVACB
 */
if (!defined('ABSPATH')) exit;

define( 'HVACB_ONBOARDING_VERSION', '0.13.3' );

// Composer carries one runtime dependency: the GitHub update checker. vendor/ is built at
// release time rather than committed, so a plain checkout of the repository has no vendor
// directory and the plugin still has to load.
if ( is_readable( __DIR__ . '/vendor/autoload.php' ) ) {
	require_once __DIR__ . '/vendor/autoload.php';

	// wpb-updater-checker-github 0.0.1 imports
	// YahnisElsts\PluginUpdateChecker\v5\PucFactory but pins plugin-update-checker to
	// dev-master, which ships only v6 and v6p0. The class it calls does not exist, and its
	// admin_init hook would fatal on every wp-admin request. v6's factory takes the same
	// arguments and carries the three methods the package uses, so aliasing it is enough.
	if ( ! class_exists( 'YahnisElsts\\PluginUpdateChecker\\v5\\PucFactory' )
		&& class_exists( 'YahnisElsts\\PluginUpdateChecker\\v6\\PucFactory' ) ) {
		class_alias( 'YahnisElsts\\PluginUpdateChecker\\v6\\PucFactory', 'YahnisElsts\\PluginUpdateChecker\\v5\\PucFactory' );
	}
} elseif ( is_admin() ) {
	// Without vendor/ there is no update checker, and the plugin otherwise works perfectly
	// while never mentioning an update again. Say it out loud rather than going quiet.
	add_action( 'admin_notices', function () {
		if ( ! current_user_can( 'update_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'HVACB Onboarding is not receiving updates.', 'hvacb-onboarding' ) . '</strong> '
			. esc_html__( 'This copy has no vendor directory, so it was installed from a source archive rather than a release build. The plugin works, but it cannot see new versions.', 'hvacb-onboarding' )
			. ' <a href="' . esc_url( 'https://github.com/buddyactivity/hvacb-onboarding/releases/latest' ) . '" target="_blank" rel="noopener">'
			. esc_html__( 'Install hvacb-onboarding.zip from the latest release to restore updates.', 'hvacb-onboarding' )
			. '</a></p></div>';
	} );
}

if ( class_exists( 'WPBoilerplate_Updater_Checker_Github' ) ) {
	new WPBoilerplate_Updater_Checker_Github(
		array(
			'repo'           => 'https://github.com/buddyactivity/hvacb-onboarding',
			'file_path'      => __FILE__,
			'name_slug'      => 'hvacb-onboarding',
			'release_branch' => 'main',
			// Update from the zip attached to the release, not GitHub's source archive: the
			// archive is generated from the repository, where vendor/ is not committed, so
			// updating through it would strip the update checker itself.
			'release-assets' => true,
		)
	);

	// Only a published GitHub release may offer an update.
	//
	// With release_branch 'main', plugin-update-checker tries the latest release, then the
	// highest-numbered tag, then the branch itself -- and the last simply reads the Version:
	// header off main. A tag pushed without a release, or a plain commit, would otherwise be
	// offered as an update, from the source archive, which carries no vendor/. Restricting the
	// list to the release strategy means no release, no update.
	add_filter( 'puc_vcs_update_detection_strategies-hvacb-onboarding', static function ( $strategies ) {
		// 'latest_release' is Api::STRATEGY_LATEST_RELEASE, spelled out because the class name
		// carries the library's version (v6p0) and this must not follow it.
		return array_intersect_key( (array) $strategies, array( 'latest_release' => true ) );
	} );

	// Refuse any update that is not a GitHub release asset. plugin-update-checker is told to
	// PREFER release assets, not require them, and with that preference it falls back silently
	// to the source archive when a release carries no matching asset -- which would delete this
	// update checker and leave a plugin that never sees another version. The package exposes no
	// way to pass REQUIRE_RELEASE_ASSETS, so the entry is dropped from the transient instead:
	// "offer no update" is the safe way to fail.
	add_filter( 'site_transient_update_plugins', function ( $value ) {
		if ( ! is_object( $value ) || empty( $value->response ) || ! is_array( $value->response ) ) {
			return $value;
		}

		$file = plugin_basename( __FILE__ );
		if ( ! isset( $value->response[ $file ] ) ) {
			return $value;
		}

		$package = isset( $value->response[ $file ]->package ) ? (string) $value->response[ $file ]->package : '';

		$is_release_asset = (bool) preg_match(
			'#^https://(github\.com/[^/]+/[^/]+/releases/download/|api\.github\.com/repos/[^/]+/[^/]+/releases/assets/)#',
			$package
		);

		if ( ! $is_release_asset ) {
			unset( $value->response[ $file ] );
		}

		return $value;
	}, 100 );
}

require_once plugin_dir_path(__FILE__).'includes/invite-panel.php';
HVACB_Invite_Panel::init();
register_activation_hook(__FILE__, ['HVACB_Salon_Claim', 'activate']);
final class HVACB_Salon_Claim {
	const CLAIM_WINDOW_DAYS=30;
	private static function stage_file(){ return plugin_dir_path(__FILE__).'claim-stage-config.php'; }
	private static function stages(){ return ['open'=>['admin'=>'Open for Claim','public'=>'Open for Claim','message'=>'Is this your business? Verify your ownership and take control of your business profile.','button'=>'Claim This Business'],'verification'=>['admin'=>'Verification in Progress','public'=>'Verification in Progress','message'=>'Your business claim is currently under review. You can continue the verification process to establish ownership.','button'=>'Continue Claim Verification'],'verified'=>['admin'=>'Claim Verified','public'=>'Claim Verified','message'=>'This business has been claimed and ownership has been verified.','button'=>''],'rejected'=>['admin'=>'Verification Rejected','public'=>'Verification Rejected','message'=>'We couldn’t verify your ownership with the information provided. You can submit your claim again with the required details.','button'=>'Resubmit Claim for Verification'],'declined'=>['admin'=>'Owner Declined to Claim','public'=>'Owner Declined to Claim','message'=>'This business has not been claimed yet. If you’re the rightful owner, you can still submit a claim for verification.','button'=>'Submit Claim for Review'],'closed'=>['admin'=>'Claim Closed','public'=>'Claim Closed','message'=>'The initial claim window has expired, but ownership verification is still available. Submit your claim to begin the verification process.','button'=>'Submit Claim for Verification']]; }
	private function stage(){ $file=self::stage_file(); if(!is_readable($file)) return 'open'; $value=include $file; return isset(self::stages()[$value])?$value:'open'; }
	private function stage_data(){ $stages=self::stages(); $key=$this->stage(); return ['key'=>$key]+$stages[$key]; }
	private static function timestamp_file(){ $u=wp_upload_dir(); return trailingslashit($u['basedir']).'hvacb-onboarding-activation.timestamp'; }
	public static function activate(){ $file=self::timestamp_file(); if(!file_exists($file)){ $dir=dirname($file); if(!is_dir($dir)||!is_writable($dir)) return; @file_put_contents($file,(string)time(),LOCK_EX); } }
	private function activation_time(){ $file=self::timestamp_file(); if(!is_readable($file)) return 0; $value=trim((string)@file_get_contents($file)); return ctype_digit($value)?(int)$value:0; }
	private function expiry_time(){ $start=$this->activation_time(); return $start>0?$start+(self::CLAIM_WINDOW_DAYS*DAY_IN_SECONDS):0; }
	private function claim_is_open(){ return $this->stage()!=='verified'; }
	private function business_context(){
		if(!class_exists('\\HVACB\\Core\\BusinessContext')) return null;
		try { return \HVACB\Core\BusinessContext::get(); } catch(\Throwable $e) { return null; }
	}
	private function core_services(){
		if(!class_exists('\HVACB\Catalog\ServiceRepository')) return [];
		try { $repo=new \HVACB\Catalog\ServiceRepository(); $rows=$repo->services(true); $out=[]; foreach((array)$rows as $row){$get=function($key,$fallback='')use($row){return is_array($row)?($row[$key]??$fallback):(is_object($row)?($row->$key??$fallback):$fallback);};$out[]=['name'=>(string)$get('name'),'category'=>(string)$get('category_name'),'type'=>(string)$get('item_type','service')];} return $out; } catch(\Throwable $e){ return []; }
	}
	private function core_categories(){
		if(!class_exists('\HVACB\Catalog\CategoryRepository')) return [];
		try { $repo=new \HVACB\Catalog\CategoryRepository(); $rows=$repo->all(true); $out=[]; foreach((array)$rows as $row){$get=function($key)use($row){return is_array($row)?($row[$key]??''):(is_object($row)?($row->$key??''):'');};$out[]=['name'=>(string)$get('name'),'slug'=>(string)$get('slug')];} return $out; } catch(\Throwable $e){ return []; }
	}
	private function business_values(){
		$s=$this->settings(); $b=$this->business_context();
		if(!$b) return $s;
		try {
			$parts=array_filter([$b->getAddress(),$b->getAddressLine2(),$b->getArea(),$b->getCity(),$b->getState(),$b->getPostalCode(),$b->getCountry()]);
			$name=(string)$b->getName(); $phone=(string)$b->getPhone();
			if($name!=='') $s['business_name']=$name;
			if($parts) $s['business_address']=implode(', ',$parts);
			if($phone!=='') $s['phone']=$phone;
			$s['industry']=(string)$b->getIndustry();
			$s['google_business_profile_url']=(string)$b->getGoogleBusinessProfileUrl();
		} catch(\Throwable $e) { return $s; }
		return $s;
	}
	const OPT='hvacb_salon_claim_settings'; const SHORTCODE='hvacb_claim_business';
	public function __construct(){
		add_shortcode(self::SHORTCODE,[$this,'legacy_shortcode']);
		add_action('wp_enqueue_scripts',[$this,'assets']);
		add_action('wp_body_open',[$this,'back_home_button']);
		add_action('wp_footer',[$this,'footer_extras']);
		add_action('wp_footer',[$this,'public_claim_bar'],20);
		add_action('wp',[$this,'strip_theme_chrome']);
		add_action('admin_menu',[$this,'admin_menu']);
		add_action('admin_init',[$this,'register_settings']);
			}
	private function defaults(){return[
		'enabled'=>1, // Legacy setting retained for backwards compatibility; availability is controlled in code.
		'business_name'=>get_bloginfo('name'),
		'business_address'=>'',
		'phone'=>'',
		'video_url'=>'',
		'hvacb_phone'=>'',
		'referred_by'=>'ABC Technologies',
		'claim_title'=>'Next Gen Digital System for Your Business Is Ready',
		'claim_subtitle'=>'Every screen, every message, every reminder — built-in for you.',
		'proof_salons'=>'',
		'claim_bar_desktop_position'=>'footer',
		'claim_bar_mobile_position'=>'footer',
	];}
	private function settings(){return wp_parse_args(get_option(self::OPT,[]),$this->defaults());}
	private function is_claim_page(){return is_page('claim-this-business')||is_page(141);}

	private function proof_salons(){ return []; }

	public function assets(){
		$is_claim_page=$this->is_claim_page();
		$is_panel_page=(is_front_page() || is_page('hvacb-business-system-v2'));
		if(!$is_claim_page && !$is_panel_page)return;
		if($is_panel_page){
			$panel_css=plugin_dir_path(__FILE__).'assets/css/claim-panel.css';
			wp_enqueue_style('hvacb-claim-panel',plugins_url('assets/css/claim-panel.css',__FILE__),[],file_exists($panel_css)?filemtime($panel_css):'1.0.0');
			wp_enqueue_style('hvacb-claim-bar-fonts','https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Manrope:wght@500;600;700;800&display=swap',[],null);
			$bar_css=plugin_dir_path(__FILE__).'assets/css/claim-bar-v2.css';
			wp_enqueue_style('hvacb-claim-bar-v2',plugins_url('assets/css/claim-bar-v2.css',__FILE__),['hvacb-claim-panel','hvacb-claim-bar-fonts'],file_exists($bar_css)?filemtime($bar_css):'1.0.0');
			wp_enqueue_style('hvacb-invite-fonts','https://fonts.googleapis.com/css2?family=Inter:wght@800&family=Nunito+Sans:opsz,wght@6..12,400;6..12,600;6..12,700;6..12,800&family=Sora:wght@600;700;800&display=swap',[],null);
			$invite_css=plugin_dir_path(__FILE__).'assets/css/invite-panel.css';
			wp_enqueue_style('hvacb-invite-panel',plugins_url('assets/css/invite-panel.css',__FILE__),['hvacb-claim-bar-v2','hvacb-invite-fonts'],file_exists($invite_css)?filemtime($invite_css):'1.0.0');
			$panel_js=plugin_dir_path(__FILE__).'assets/js/claim-panel.js';
			wp_enqueue_script('hvacb-claim-panel',plugins_url('assets/js/claim-panel.js',__FILE__),[],file_exists($panel_js)?filemtime($panel_js):'1.0.0',true);
			$invite_js=plugin_dir_path(__FILE__).'assets/js/invite-panel.js';
			wp_enqueue_script('hvacb-invite-panel',plugins_url('assets/js/invite-panel.js',__FILE__),['hvacb-claim-panel'],file_exists($invite_js)?filemtime($invite_js):'1.0.0',true);
		}
		if(!$is_claim_page)return;
		$css_path=plugin_dir_path(__FILE__).'assets/css/claim.css';
		$js_path=plugin_dir_path(__FILE__).'assets/js/claim.js';
		$css_ver=file_exists($css_path)?filemtime($css_path):'0.7.0';
		$js_ver=file_exists($js_path)?filemtime($js_path):'0.7.0';
		$s=$this->business_values();
		wp_enqueue_style('hvacb-salon-claim',plugins_url('assets/css/claim.css',__FILE__),[],$css_ver);
		wp_enqueue_script('hvacb-salon-claim',plugins_url('assets/js/claim.js',__FILE__),[],$js_ver,true);
		wp_localize_script('hvacb-salon-claim','HVACBSalonClaim',[
			'expiry'=>$this->expiry_time(),
			'enabled'=>$this->claim_is_open(),
			'stage'=>$this->stage_data(),
			'businessName'=>$s['business_name'],
			'businessAddress'=>$s['business_address'],
			'phone'=>$s['phone'],
			'hvacbPhone'=>$s['hvacb_phone'],
			'videoUrl'=>$s['video_url'],
			'homeUrl'=>home_url('/'),
			'proofLogos'=>$this->proof_salons(),
			'industry'=>$s['industry']??'',
			'googleBusinessProfileUrl'=>$s['google_business_profile_url']??'',
			'services'=>$this->core_services(),
			'categories'=>$this->core_categories(),
		]);
	}

	/**
	 * This page is a dedicated, full-screen claim experience: no site header,
	 * no page-title banner, no site footer — just the hero straight away, with
	 * a small Home button standing in for navigation. Removing the theme's own
	 * hooks (rather than hiding them with CSS) is what actually closes the gap
	 * above the hero, since Kadence's header/title markup never renders at all.
	 */
	public function strip_theme_chrome(){
		if(!$this->is_claim_page())return;
		remove_action('kadence_header','Kadence\header_markup');
		remove_action('kadence_entry_header','Kadence\kadence_entry_header',10);
		remove_action('kadence_entry_hero','Kadence\kadence_entry_header',10);
		remove_action('kadence_footer','Kadence\footer_markup');
	}

	public function back_home_button(){
		if(!$this->is_claim_page())return;
		echo '<a href="'.esc_url(home_url('/')).'" class="hvacb-home-btn" aria-label="Back to home">&larr; Home</a>';
	}

	public function admin_menu(){add_options_page('HVACB Onboarding','HVACB Onboarding','manage_options','hvacb-salon-claim',[$this,'settings_page']);}
	public function register_settings(){
register_setting('hvacb_salon_claim',self::OPT,['sanitize_callback'=>function($i){$d=wp_parse_args(get_option(self::OPT,[]),$this->defaults());$o=$d;foreach(['hvacb_phone','referred_by','claim_title','claim_subtitle'] as $k)$o[$k]=sanitize_text_field($i[$k]??$d[$k]);foreach(['claim_bar_desktop_position','claim_bar_mobile_position'] as $k)$o[$k]=in_array(($i[$k]??''),['header','footer'],true)?$i[$k]:$d[$k];$o['video_url']=esc_url_raw($i['video_url']??$d['video_url']);return$o;}]);
if(isset($_POST['hvacb_claim_stage_submit']) && current_user_can('manage_options')){
check_admin_referer('hvacb_claim_stage_action','hvacb_claim_stage_nonce');
$stage=sanitize_key(wp_unslash($_POST['hvacb_claim_stage']??'open'));
if(isset(self::stages()[$stage])){
$file=self::stage_file();
if(is_dir(dirname($file)) && is_writable(dirname($file))){
$content="<?php\n// Claim stage configuration; stored outside the WordPress database.\nreturn ".var_export($stage,true).";\n";
if(@file_put_contents($file,$content,LOCK_EX)!==false) add_settings_error('hvacb_claim_stage','saved','Claim stage saved.','updated');
else add_settings_error('hvacb_claim_stage','write_error','Could not save the claim stage file.','error');
}else add_settings_error('hvacb_claim_stage','not_writable','The plugin directory is not writable; the stage was not saved.','error');
}
}
}
	public function settings_page(){
if(!current_user_can('manage_options'))return;
$s=$this->settings(); $stage=$this->stage(); $stages=self::stages();
echo '<div class="wrap"><h1>HVACB Onboarding</h1>'; settings_errors('hvacb_claim_stage');
echo '<h2>Claim Availability</h2><form method="post">'; wp_nonce_field('hvacb_claim_stage_action','hvacb_claim_stage_nonce');
echo '<table class="form-table"><tr><th><label for="hvacb_claim_stage">Claim stage</label></th><td><select id="hvacb_claim_stage" name="hvacb_claim_stage">';
foreach($stages as $key=>$data) echo '<option value="'.esc_attr($key).'" '.selected($stage,$key,false).'>'.esc_html($data['admin']).'</option>';
echo '</select><p class="description">This stage is stored in a PHP configuration file, not the WordPress database.</p></td></tr></table><p><button type="submit" name="hvacb_claim_stage_submit" value="1" class="button button-primary">Save Claim Stage</button></p></form><hr>';
echo '<h2>Claim Bar Display</h2><form method="post" action="options.php">'; settings_fields('hvacb_salon_claim'); echo '<table class="form-table">'; foreach(['claim_bar_desktop_position'=>'Desktop position','claim_bar_mobile_position'=>'Mobile &amp; Tablet position'] as $k=>$label){echo '<tr><th><label for="'.esc_attr($k).'">'.$label.'</label></th><td><select id="'.esc_attr($k).'" name="'.esc_attr(self::OPT).'['.esc_attr($k).']"><option value="header" '.selected($s[$k],'header',false).'>Header (top)</option><option value="footer" '.selected($s[$k],'footer',false).'>Footer (bottom)</option></select></td></tr>'; } echo '</table>'; submit_button('Save Display Settings'); echo '</form><hr><h2>Onboarding Settings</h2><form method="post" action="options.php">'; settings_fields('hvacb_salon_claim'); echo '<table class="form-table">';
foreach(['hvacb_phone'=>'HVACB WhatsApp phone','referred_by'=>'Referred by','video_url'=>'Video call URL','claim_title'=>'Headline','claim_subtitle'=>'Subheadline'] as $k=>$label) echo '<tr><th>'.esc_html($label).'</th><td><input class="large-text" name="'.esc_attr(self::OPT).'['.esc_attr($k).']" value="'.esc_attr($s[$k]).'"></td></tr>';
echo '</table>'; submit_button('Save Onboarding Settings'); echo '</form><p>Business details are read from HVACB Core.</p><p><strong>Legacy shortcode:</strong> <code>[hvacb_claim_business]</code></p></div>';
}
	public function legacy_shortcode(){return'<div class="hvacb-claim-form-host" aria-hidden="true"></div>';}
	private function terms_url(){$pages=get_pages(['post_status'=>'publish','number'=>100]);foreach($pages as $p){$t=strtolower(wp_strip_all_tags($p->post_title));if(strpos($t,'terms')!==false||strpos($t,'conditions')!==false)return get_permalink($p->ID);}return'';}

	public function append_business_claim_panel($content){ return $content; }
	public function public_claim_bar(){
		if($this->is_claim_page() || !(is_front_page() || is_page('hvacb-business-system-v2'))) return;
		$stage=$this->stage_data(); if($stage['key']==='verified') return;
		$s=$this->settings();
		$expiry=$this->expiry_time();
		$referred_by=trim((string)($s['referred_by']??''));
		if($referred_by==='') $referred_by='Someone';
		$desktop=in_array($s['claim_bar_desktop_position']??'footer',['header','footer'],true)?$s['claim_bar_desktop_position']:'footer';
		$mobile=in_array($s['claim_bar_mobile_position']??'footer',['header','footer'],true)?$s['claim_bar_mobile_position']:'footer';
		$link_settings=hvacb_onboarding_link_settings();
		$claim_url=$link_settings['claim_url']??home_url('/claim-this-business/');
		$claim_action=$link_settings['claim_action']??'form';
		$whatsapp_phone=preg_replace('/[^0-9]/','',(string)($link_settings['whatsapp_phone']??'918097681128'));
		$features_url=$link_settings['features_url']??home_url('/hvacb-business-system-v2/#features');
		$free_months=max(1,min(24,(int)($link_settings['free_months']??6)));
		$regular_price=max(0,(float)($link_settings['regular_price']??99));
		$special_price=max(0,(float)($link_settings['special_price']??39));
		$discount=$regular_price>0?max(0,(int)round((1-($special_price/$regular_price))*100)):0;
		$currency=trim((string)($link_settings['currency_symbol']??'$')) ?: '$';
		$money=function($value)use($currency){return $currency.number_format((float)$value,0,'.',',');};
		?>
		<section class="hvacb-claimbar hvacb-claimbar--v2" data-desktop-position="<?php echo esc_attr($desktop); ?>" data-mobile-position="<?php echo esc_attr($mobile); ?>" aria-label="Business invitation" data-stage="<?php echo esc_attr($stage['key']); ?>">
			<div class="hvacb-claimbar__collapsed">
				<div class="hvacb-claimbar__gloss" aria-hidden="true"></div>
				<div class="hvacb-claimbar__fx" aria-hidden="true">
					<svg class="hvacb-claimbar__spark hvacb-claimbar__spark--1" viewBox="-12 -12 24 24" focusable="false"><path d="M0-10C1-3 3-1 10 0 3 1 1 3 0 10-1 3-3 1-10 0-3-1-1-3 0-10Z"/></svg>
					<svg class="hvacb-claimbar__spark hvacb-claimbar__spark--2" viewBox="-12 -12 24 24" focusable="false"><path d="M0-10C1-3 3-1 10 0 3 1 1 3 0 10-1 3-3 1-10 0-3-1-1-3 0-10Z"/></svg>
					<svg class="hvacb-claimbar__spark hvacb-claimbar__spark--3" viewBox="-12 -12 24 24" focusable="false"><path d="M0-10C1-3 3-1 10 0 3 1 1 3 0 10-1 3-3 1-10 0-3-1-1-3 0-10Z"/></svg>
				</div>
				<div class="hvacb-claimbar__gift" aria-hidden="true">
					<svg viewBox="0 0 80 80" role="presentation" focusable="false">
						<defs>
							<linearGradient id="hvacb-gift-body" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#F8D45F"/><stop offset="1" stop-color="#EBAF3E"/></linearGradient>
							<linearGradient id="hvacb-gift-lid" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FADB72"/><stop offset="1" stop-color="#F0B94A"/></linearGradient>
							<linearGradient id="hvacb-gift-rib" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#EA5B4D"/><stop offset="1" stop-color="#C5372F"/></linearGradient>
						</defs>
						<rect x="14" y="36" width="52" height="38" rx="6" fill="url(#hvacb-gift-body)"/>
						<rect x="14" y="36" width="52" height="6" fill="#B87A10" opacity=".35"/>
						<rect x="33" y="42" width="14" height="32" rx="2" fill="url(#hvacb-gift-rib)"/>
						<g class="hvacb-claimbar__lid">
							<rect x="8" y="28" width="64" height="14" rx="5" fill="url(#hvacb-gift-lid)"/>
							<rect x="8" y="36" width="64" height="5" fill="#E9B040" opacity=".6"/>
							<rect x="33" y="28" width="14" height="14" rx="2" fill="url(#hvacb-gift-rib)"/>
							<path d="M40 28C28 10 12 12 18 22C21 27 33 27 40 28Z" fill="#E5564A"/>
							<path d="M40 28C52 10 68 12 62 22C59 27 47 27 40 28Z" fill="#E5564A"/>
							<path d="M30 21C26 17 21 17 21 20C23 23 28 23 31 22Z" fill="#F9A394" opacity=".7"/>
							<path d="M50 21C54 17 59 17 59 20C57 23 52 23 49 22Z" fill="#F9A394" opacity=".7"/>
							<rect x="34" y="24" width="12" height="8" rx="3" fill="#D6433A"/>
						</g>
					</svg>
				</div>
				<div class="hvacb-claimbar__pitch">
					<div class="hvacb-claimbar__main">
						<div class="hvacb-claimbar__from"><i aria-hidden="true"></i><div><b><?php echo esc_html($referred_by); ?></b> invited you</div></div>
						<div class="hvacb-claimbar__headline"><div>Get your whole business organized.</div><div class="hvacb-claimbar__offer"><?php echo esc_html($free_months.' '.($free_months===1?'month':'months')); ?> <b class="hvacb-claimbar__free">FREE</b></div></div>
					</div>
					<div class="hvacb-claimbar__sub">Customers, bookings, invoices, marketing and rewards in one place, tailored to your business.</div>
				</div>
				<button type="button" class="hvacb-claimbar__toggle" aria-expanded="false" aria-controls="hvacb-claimbar-expanded"><b class="hvacb-claimbar__cta-text">Open Your Invitation</b><i class="hvacb-claimbar__arrow" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></i></button>
			</div>
		</section>
		<?php
		$business_data=$this->business_values();
		$catalog_services=$this->core_services();
		HVACB_Invite_Panel::render([
			'referred_by'=>$referred_by,
			'business_name'=>(string)($business_data['business_name']??''),
			'industry'=>(string)($business_data['industry']??''),
			'services'=>$catalog_services,
			'free_months'=>$free_months,
			'regular_price'=>$regular_price,
			'special_price'=>$special_price,
			'discount'=>$discount,
			'money'=>$money,
			'expiry'=>$expiry,
			'claim_action'=>$claim_action,
			'claim_url'=>$claim_url,
			'features_url'=>$features_url,
			'whatsapp_phone'=>$whatsapp_phone,
			'claim_email'=>sanitize_email((string)apply_filters('hvacb_invite_claim_email',$link_settings['claim_email']??'support@hvacb.com')),
		]);
	}
	public function footer_extras(){
		if(!$this->is_claim_page())return;
		$s=$this->business_values();
		$expiry=$this->expiry_time();
		$phone=trim($s['hvacb_phone']);
		$referred_by=trim((string)($s['referred_by']??''));
		$privacy=get_privacy_policy_url();
		$terms=$this->terms_url();
		?><div class="hvacb-sticky-claim" role="region" aria-label="Claim offer" <?php echo $this->claim_is_open() ? '' : 'hidden'; ?>>
			<div class="hvacb-sticky-claim__inner">
				<div class="hvacb-sticky-claim__copy">
					<?php if($referred_by!==''): ?><span class="hvacb-sticky-claim__referrer">Referred by: <?php echo esc_html($referred_by); ?></span><?php endif; ?>
					<span class="hvacb-sticky-claim__label">Offer ends in</span>
					<div class="hvacb-sticky-claim__cd">
						<span class="hvacb-sticky-claim__cdbox"><b data-unit="sticky-d">00</b><i>d</i></span>
						<span class="hvacb-sticky-claim__cdbox"><b data-unit="sticky-h">00</b><i>h</i></span>
						<span class="hvacb-sticky-claim__cdbox"><b data-unit="sticky-m">00</b><i>m</i></span>
						<span class="hvacb-sticky-claim__cdbox"><b data-unit="sticky-s">00</b><i>s</i></span>
					</div>
				</div>
				<button type="button" class="hvacb-sticky-claim__button hvacb-open-claim">Claim Now</button>
			</div>
		</div>
		<footer class="hvacb-site-footer"><div class="hvacb-site-footer__inner"><div><strong>HVACB</strong><p>Free for a limited time. Full details in our terms.</p></div><div class="hvacb-site-footer__contact"><?php if($phone):?><a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/','',$phone));?>"><?php echo esc_html($phone);?></a><?php endif;?><?php if($terms):?><a href="<?php echo esc_url($terms);?>">Rules of this offer <span>(Terms)</span></a><?php endif;?><?php if($privacy):?><a href="<?php echo esc_url($privacy);?>">How we protect your data <span>(Privacy)</span></a><?php endif;?></div></div></footer><?php
	}
}
new HVACB_Salon_Claim();


/**
 * Configurable destinations for the public claim bar.
 * Defaults intentionally match the URLs previously hard-coded in public_claim_bar().
 */
function hvacb_onboarding_link_defaults() {
    return [
        'claim_action' => 'form',
        'claim_url' => home_url('/claim-this-business/'),
        'features_url' => home_url('/hvacb-business-system-v2/#features'),
        'whatsapp_phone' => '918097681128',
        'free_months' => 6,
        'regular_price' => 99,
        'special_price' => 39,
        'currency_symbol' => '$',
        'claim_email' => 'support@hvacb.com',
    ];
}

function hvacb_onboarding_link_settings() {
    return wp_parse_args(get_option('hvacb_onboarding_link_settings', []), hvacb_onboarding_link_defaults());
}

add_action('admin_init', function () {
    register_setting('hvacb_onboarding_links_group', 'hvacb_onboarding_link_settings', [
        'sanitize_callback' => function ($input) {
            $defaults = hvacb_onboarding_link_defaults();
            $input = is_array($input) ? $input : [];
            $out = [];
            $action = $input['claim_action'] ?? $defaults['claim_action'];
            $out['claim_action'] = in_array($action, ['url', 'form'], true) ? $action : $defaults['claim_action'];
            foreach (['claim_url', 'features_url'] as $key) {
                $value = isset($input[$key]) ? esc_url_raw(trim((string) $input[$key])) : '';
                $out[$key] = $value !== '' ? $value : $defaults[$key];
            }
            $phone = preg_replace('/[^0-9]/', '', (string) ($input['whatsapp_phone'] ?? $defaults['whatsapp_phone']));
            $out['whatsapp_phone'] = $phone !== '' ? $phone : $defaults['whatsapp_phone'];
            $out['free_months'] = max(1, min(24, absint($input['free_months'] ?? $defaults['free_months'])));
            $out['regular_price'] = max(0, (float) ($input['regular_price'] ?? $defaults['regular_price']));
            $out['special_price'] = max(0, (float) ($input['special_price'] ?? $defaults['special_price']));
            $symbol = sanitize_text_field((string) ($input['currency_symbol'] ?? $defaults['currency_symbol']));
            $out['currency_symbol'] = $symbol !== '' ? $symbol : $defaults['currency_symbol'];
            return $out;
        },
    ]);
});

add_action('admin_menu', function () {
    add_options_page(
        'HVACB Onboarding Links',
        'HVACB Onboarding Links',
        'manage_options',
        'hvacb-onboarding-links',
        function () {
            if (!current_user_can('manage_options')) {
                return;
            }
            $settings = hvacb_onboarding_link_settings();
            echo '<div class="wrap"><h1>HVACB Onboarding Links</h1>';
            echo '<p>Set the destinations used by the claim bar. The defaults match the current links. Leave a field blank to restore its default.</p>';
            echo '<form method="post" action="options.php">';
            settings_fields('hvacb_onboarding_links_group');
            echo '<table class="form-table"><tbody>';
            echo '<tr><th scope="row"><label for="hvacb_claim_action">Claim action</label></th><td><select id="hvacb_claim_action" name="hvacb_onboarding_link_settings[claim_action]"><option value="url" ' . selected($settings['claim_action'], 'url', false) . '>Open Claim URL</option><option value="form" ' . selected($settings['claim_action'], 'form', false) . '>Open the claim email (default)</option></select><p class="description">Choose whether the primary invitation button opens a pre-filled email to the claim address (default) or the Claim link URL.</p></td></tr>';
            echo '<tr><th scope="row"><label for="hvacb_claim_link_url">Claim link URL</label></th><td><input type="url" class="regular-text code" id="hvacb_claim_link_url" name="hvacb_onboarding_link_settings[claim_url]" value="' . esc_attr($settings['claim_url']) . '" /><p class="description">Used when Claim action is set to Open Claim URL. Default: ' . esc_html(hvacb_onboarding_link_defaults()['claim_url']) . '</p></td></tr>';
            echo '<tr><th scope="row"><label for="hvacb_claim_whatsapp_phone">Verification WhatsApp number</label></th><td><input type="text" class="regular-text" id="hvacb_claim_whatsapp_phone" name="hvacb_onboarding_link_settings[whatsapp_phone]" value="' . esc_attr($settings['whatsapp_phone']) . '" /><p class="description">Include country code, digits only. Defaults to +91 8097681128.</p></td></tr>';
            echo '<tr><th scope="row"><label for="hvacb_features_link_url">More Features link URL</label></th><td><input type="url" class="regular-text code" id="hvacb_features_link_url" name="hvacb_onboarding_link_settings[features_url]" value="' . esc_attr($settings['features_url']) . '" /><p class="description">Default: ' . esc_html(hvacb_onboarding_link_defaults()['features_url']) . '</p></td></tr>';
            echo '</tbody></table>';
            submit_button('Save Link Settings');
            echo '</form></div>';
        }
    );
});

// Keep all claim-related settings under the existing HVACB Onboarding settings page.
add_action('admin_menu', function () {
    remove_submenu_page('options-general.php', 'hvacb-onboarding-links');
}, 999);

add_action('admin_footer', function () {
    if (!is_admin() || !isset($_GET['page']) || $_GET['page'] !== 'hvacb-salon-claim' ||
        !current_user_can('manage_options')) {
        return;
    }
    $settings = hvacb_onboarding_link_settings();
    $defaults = hvacb_onboarding_link_defaults();
    ?>
    <div class="wrap">
        <hr>
        <h2>Claim &amp; More Features Links</h2>
        <p>Configure the destinations used by the public claim bar. These fields default to the current links.</p>
        <?php if (isset($_GET['links-updated']) && $_GET['links-updated'] === '1') : ?>
            <div class="notice notice-success is-dismissible"><p>Claim and More Features links saved.</p></div>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="hvacb_save_onboarding_links">
            <?php wp_nonce_field('hvacb_save_onboarding_links_action', 'hvacb_save_onboarding_links_nonce'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="hvacb_claim_action">Claim action</label></th>
                    <td>
                        <select id="hvacb_claim_action" name="claim_action">
                            <option value="url" <?php selected($settings['claim_action'], 'url'); ?>>Open Claim URL</option>
                            <option value="form" <?php selected($settings['claim_action'], 'form'); ?>>Open the claim email (default)</option>
                        </select>
                        <p class="description">Choose whether the primary invitation button opens a pre-filled email to the claim address (default) or the Claim link URL.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="hvacb_claim_link_url">Claim link URL</label></th>
                    <td>
                        <input type="url" class="regular-text code" id="hvacb_claim_link_url" name="claim_url" value="<?php echo esc_attr($settings['claim_url']); ?>">
                        <p class="description">Used when Claim action is set to Open Claim URL. Default: <?php echo esc_html($defaults['claim_url']); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="hvacb_claim_whatsapp_phone">Verification WhatsApp number</label></th>
                    <td>
                        <input type="text" class="regular-text" id="hvacb_claim_whatsapp_phone" name="whatsapp_phone" value="<?php echo esc_attr($settings['whatsapp_phone']); ?>">
                        <p class="description">Include country code, digits only. Defaults to +91 8097681128.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="hvacb_offer_free_months">Free access duration (months)</label></th>
                    <td><input type="number" min="1" max="24" class="small-text" id="hvacb_offer_free_months" name="free_months" value="<?php echo esc_attr($settings['free_months']); ?>"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="hvacb_offer_regular_price">Regular monthly price</label></th>
                    <td><input type="number" min="0" step="1" class="small-text" id="hvacb_offer_regular_price" name="regular_price" value="<?php echo esc_attr($settings['regular_price']); ?>"><p class="description">The standard list price, shown crossed out. The &ldquo;% OFF&rdquo; badge is calculated from this and the price below.</p></td>
                </tr>
                <tr>
                    <th scope="row"><label for="hvacb_offer_special_price">Monthly price after the free period</label></th>
                    <td><input type="number" min="0" step="1" class="small-text" id="hvacb_offer_special_price" name="special_price" value="<?php echo esc_attr($settings['special_price']); ?>"><p class="description">Shown in the invitation panel as &ldquo;then $X/month&rdquo;. If Regular price is higher, it is shown crossed out.</p></td>
                </tr>
                <tr>
                    <th scope="row"><label for="hvacb_offer_currency_symbol">Currency symbol</label></th>
                    <td><input type="text" maxlength="6" class="small-text" id="hvacb_offer_currency_symbol" name="currency_symbol" value="<?php echo esc_attr($settings['currency_symbol']); ?>"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="hvacb_features_link_url">More Features link URL</label></th>
                    <td>
                        <input type="url" class="regular-text code" id="hvacb_features_link_url" name="features_url" value="<?php echo esc_attr($settings['features_url']); ?>">
                        <p class="description">Default: <?php echo esc_html($defaults['features_url']); ?></p>
                    </td>
                </tr>
            </table>
            <?php submit_button('Save Claim Link Settings'); ?>
        </form>
    </div>
    <?php
});

add_action('admin_post_hvacb_save_onboarding_links', function () {
    if (!current_user_can('manage_options')) {
        wp_die('You do not have permission to manage these settings.');
    }
    check_admin_referer('hvacb_save_onboarding_links_action', 'hvacb_save_onboarding_links_nonce');

    $defaults = hvacb_onboarding_link_defaults();
    $input = [
        'claim_action' => isset($_POST['claim_action']) ? sanitize_key(wp_unslash((string) $_POST['claim_action'])) : 'form',
        'claim_url' => isset($_POST['claim_url']) ? esc_url_raw(trim(wp_unslash((string) $_POST['claim_url']))) : '',
        'features_url' => isset($_POST['features_url']) ? esc_url_raw(trim(wp_unslash((string) $_POST['features_url']))) : '',
        'whatsapp_phone' => isset($_POST['whatsapp_phone']) ? preg_replace('/[^0-9]/', '', wp_unslash((string) $_POST['whatsapp_phone'])) : '',
        'free_months' => isset($_POST['free_months']) ? absint($_POST['free_months']) : $defaults['free_months'],
        'regular_price' => isset($_POST['regular_price']) ? (float) $_POST['regular_price'] : $defaults['regular_price'],
        'special_price' => isset($_POST['special_price']) ? (float) $_POST['special_price'] : $defaults['special_price'],
        'currency_symbol' => isset($_POST['currency_symbol']) ? sanitize_text_field(wp_unslash((string) $_POST['currency_symbol'])) : $defaults['currency_symbol'],
    ];
    if (!in_array($input['claim_action'], ['url', 'form'], true)) $input['claim_action'] = $defaults['claim_action'];
    if ($input['whatsapp_phone'] === '') $input['whatsapp_phone'] = $defaults['whatsapp_phone'];
    $input['free_months'] = max(1, min(24, absint($input['free_months'])));
    $input['regular_price'] = max(0, (float) $input['regular_price']);
    $input['special_price'] = max(0, (float) $input['special_price']);
    if (trim($input['currency_symbol']) === '') $input['currency_symbol'] = $defaults['currency_symbol'];
    foreach (['claim_url', 'features_url'] as $key) {
        if ($input[$key] === '') {
            $input[$key] = $defaults[$key];
        }
    }
    update_option('hvacb_onboarding_link_settings', $input, false);
    wp_safe_redirect(add_query_arg(
        ['page' => 'hvacb-salon-claim', 'links-updated' => '1'],
        admin_url('options-general.php')
    ));
    exit;
});

/**
 * Keep the link settings block inside the WordPress settings content flow.
 * The legacy admin_footer renderer places it outside #wpbody-content, which
 * causes it to sit underneath the admin menu and distort the page layout.
 */
add_action('admin_footer', function () {
    if (!is_admin() || !isset($_GET['page']) || $_GET['page'] !== 'hvacb-salon-claim') {
        return;
    }
    ?>
    <script>
    (function () {
        function placeClaimLinksSettings() {
            var headings = document.querySelectorAll('h2');
            var section = null;
            headings.forEach(function (heading) {
                if (heading.textContent.trim() === 'Claim & More Features Links') {
                    section = heading.closest('.wrap');
                }
            });
            var content = document.querySelector('#wpbody-content > .wrap') ||
                          document.querySelector('#wpbody-content .wrap');
            if (!section || !content || section === content || content.contains(section)) {
                return;
            }
            section.classList.add('hvacb-claim-links-settings');
            section.style.margin = '24px 0 0';
            content.appendChild(section);
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', placeClaimLinksSettings);
        } else {
            placeClaimLinksSettings();
        }
    })();
    </script>
    <?php
}, 9999);

/**
 * Offer update: 2 free months by default (was 6). A value saved by an admin
 * in HVACB Onboarding > Claim & More Features Links still wins.
 * The usage pricing shown in the panel ($0 on the first $700, 0.8% after,
 * capped at $39) comes from the 'hvacb_invite_pricing' filter.
 */
add_filter('default_option_hvacb_onboarding_link_settings', function ($default) {
    $default = is_array($default) ? $default : [];
    if (!isset($default['free_months'])) {
        $default['free_months'] = 2;
    }
    return $default;
});

/**
 * Pricing region setting (International or India): Settings > HVACB Onboarding Pricing.
 * Supplies the amounts and currency for the invitation panel through filters.
 */
require_once plugin_dir_path(__FILE__) . 'includes/pricing-region.php';


/** 
 * Consolto onboarding integration.
 *
 * The PlatformBrand selection is the single source of truth for the Consolto
 * widget used by this installation.
 *
 * The bridge is intentionally loaded in the document head so the Consolto
 * loader can start downloading immediately instead of waiting for the footer.
 */
add_action('wp_enqueue_scripts', function () {
    if (!(is_front_page() || is_page('hvacb-business-system-v2'))) {
        return;
    }

    if (!wp_script_is('hvacb-invite-panel', 'enqueued')) {
        return;
    }

    $brand_key = 'hvacb';
    if (class_exists('\\HVACB\\Core\\PlatformBrand')) {
        $brand_key = \HVACB\Core\PlatformBrand::key();
    }

    $widgets = [
        'hvacb' => '68c3ff9c47436a3ca1d3976d',
        'gatiy' => '6b2517eb00e5a93c4114d0cd',
    ];

    $bridge_path = plugin_dir_path(__FILE__) . 'assets/js/consolto-bridge.js';

    /*
     * Keep the bridge independent of the footer-loaded invite panel script.
     * It only needs the configuration below, and its click handling uses
     * document-level delegation, so it is safe to load in <head>.
     */
    wp_enqueue_script(
        'hvacb-consolto-bridge',
        plugins_url('assets/js/consolto-bridge.js', __FILE__),
        [],
        file_exists($bridge_path) ? filemtime($bridge_path) : '1.0.0',
        false
    );

    wp_localize_script('hvacb-consolto-bridge', 'HVACBConsolto', [
        'brand' => $brand_key,
        'widgetId' => $widgets[$brand_key] ?? $widgets['hvacb'],
        'version' => '0.5',
        'test' => false,
    ]);
}, 100);
