<?php
/**
 * Sign-up form: clean labels (no emoji), a tidy two-column card layout,
 * muted "(optional)" hints and helpful placeholders.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function awenly_strip_emoji( $text ) {
	$text = preg_replace( '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}\x{20E3}\x{E0020}-\x{E007F}]/u', '', (string) $text );
	return trim( preg_replace( '/\s{2,}/', ' ', $text ) );
}
add_filter( 'bp_get_the_profile_field_name', 'awenly_strip_emoji', 20 );
add_filter( 'bp_get_the_profile_field_description', 'awenly_strip_emoji', 20 );
add_filter( 'bp_xprofile_field_get_name', 'awenly_strip_emoji', 20 );

add_action( 'wp_head', function () {
	if ( ! function_exists( 'bp_is_register_page' ) || ! bp_is_register_page() ) {
		return;
	}
	?>
	<style id="awenly-register-css">
	body.registration .entry-header{text-align:center;margin-bottom:18px}
	body.registration .entry-header .entry-title{font-size:clamp(26px,3vw,34px);color:#1d1537}
	body.registration #signup-form{max-width:720px;margin:0 auto 40px;background:#fff;border:1px solid #ece6f8;border-radius:20px;box-shadow:0 18px 50px -24px rgba(59,29,143,.25);padding:30px 32px 26px!important;box-sizing:border-box}
	body.registration #signup-form .layout-wrap{display:block}
	body.registration .register-section{display:grid!important;grid-template-columns:1fr 1fr;column-gap:18px;row-gap:4px;width:100%!important;float:none!important;margin:0!important;padding:0!important}
	body.registration .register-section > *{grid-column:span 2;min-width:0}
	body.registration .register-section > .awr-half{grid-column:span 1}
	body.registration .awr-head{grid-column:span 2;margin:6px 0 10px;padding-bottom:8px;border-bottom:1px solid #f0ebfa;font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#5b2bb5}
	body.registration #profile-details-section .awr-head{margin-top:20px}
	body.registration .bb-signup-field,body.registration .editfield{margin:0 0 14px!important}
	body.registration .editfield fieldset{border:0;margin:0;padding:0}
	body.registration .bb-signup-field label,body.registration .editfield legend{display:block;font-size:14px!important;font-weight:600;color:#2f2a45;margin:0 0 6px!important;padding:0;line-height:1.3}
	body.registration .awr-opt{font-weight:400;color:#8a84a3;font-size:13px}
	body.registration #signup-form input[type=text],body.registration #signup-form input[type=email],body.registration #signup-form input[type=password],body.registration #signup-form input[type=url],body.registration #signup-form input[type=tel],body.registration #signup-form select{height:46px!important;min-height:46px;padding:0 14px!important;border:1px solid #ddd3f1!important;border-radius:12px!important;background:#fbf9ff!important;font-size:15px!important;box-shadow:none!important;width:100%}
	body.registration #signup-form input:focus,body.registration #signup-form select:focus{border-color:#7a4fe0!important;background:#fff!important;box-shadow:0 0 0 3px rgba(122,79,224,.15)!important;outline:0}
	body.registration .editfield .description,body.registration .editfield p.description{font-size:12.5px!important;color:#8a84a3!important;margin:5px 0 0!important}
	body.registration .datebox-selects{display:grid!important;grid-template-columns:1fr 1.4fr 1.2fr;gap:10px}
	body.registration .datebox-selects .xprofile-field-label{position:absolute!important;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}
	body.registration .datebox-selects select{width:100%!important;margin:0!important}
	body.registration .field-visibility-settings-toggle,body.registration .field-visibility-settings-notoggle{font-size:12px;color:#8a84a3;margin-top:4px}
	body.registration #signup-form .submit input[type=submit],body.registration #signup-form #signup_submit{width:100%;height:50px;border-radius:12px!important;background:#c8ec3f!important;color:#1d1537!important;border:0!important;font-weight:700!important;font-size:16px!important}
	body.registration #signup-form .submit input[type=submit]:hover{background:#b8dd2c!important}
	@media (max-width:640px){body.registration #signup-form{padding:22px 18px!important;border-radius:16px}body.registration .register-section > .awr-half{grid-column:span 2}}
	</style>
	<script>
	document.addEventListener('DOMContentLoaded', function () {
		var form = document.getElementById('signup-form');
		if (!form) { return; }
		function head(sec, text) {
			if (!sec || sec.querySelector('.awr-head')) { return; }
			var h = document.createElement('div'); h.className = 'awr-head'; h.textContent = text;
			sec.insertBefore(h, sec.firstChild);
		}
		head(document.getElementById('basic-details-section'), 'Account');
		head(document.getElementById('profile-details-section'), 'About you');
		var halves = /^(email|confirm email|password|confirm password|first name|last name|gender|phone|city|state)/i;
		var ph = { phone: '+353 87 123 4567', website: 'https://', city: 'e.g. Cork', country: 'e.g. Ireland', nickname: 'How others see you' };
		form.querySelectorAll('.bb-signup-field, .editfield').forEach(function (f) {
			var lab = f.querySelector('legend') || f.querySelector('label');
			if (!lab) { return; }
			var txt = lab.textContent.replace(/\s+/g, ' ').trim();
			if (halves.test(txt)) { f.classList.add('awr-half'); }
			if (/\(optional\)/i.test(lab.innerHTML) && !lab.querySelector('.awr-opt')) {
				lab.innerHTML = lab.innerHTML.replace(/\(optional\)/i, '<span class="awr-opt">(optional)</span>');
			}
			var key = txt.toLowerCase().split(' ')[0];
			var inp = f.querySelector('input[type=text],input[type=url],input[type=tel]');
			if (inp && ph[key] && !inp.placeholder) { inp.placeholder = ph[key]; }
			if (key === 'website') {
				var d = f.querySelector('.description');
				if (d && /^start with/i.test(d.textContent.trim())) { d.style.display = 'none'; }
			}
		});
	});
	</script>
	<?php
}, 40 );
