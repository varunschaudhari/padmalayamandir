<?php
/**
 * Demo mode (on by default): while the site is a proposal to the temple trust,
 * show a clear banner on every page and ask search engines not to index it,
 * so nobody mistakes it for the official temple website.
 * Turn it off under Padmalaya → Darshan Timings once the trust approves.
 */

defined( 'ABSPATH' ) || exit;

function pdm_demo_mode_enabled(): bool {
	return (bool) get_option( 'pdm_demo_mode', 1 );
}

add_action(
	'wp_body_open',
	static function () {
		if ( ! pdm_demo_mode_enabled() ) {
			return;
		}
		printf(
			'<div class="pdm-demo-banner" role="note">%s</div>',
			esc_html__( 'Demo website prepared for the Shri Kshetra Padmalaya temple trust. It is not yet the official temple website, and payments are in test mode only.', 'padmalaya-core' )
		);
	}
);

add_action(
	'wp_head',
	static function () {
		if ( pdm_demo_mode_enabled() ) {
			echo '<style id="pdm-demo-banner">.pdm-demo-banner{background:#1d1d1d;color:#fff;font:500 13px/1.4 system-ui,sans-serif;padding:6px 16px;text-align:center}</style>' . "\n";
		}
	}
);

/* ---------- Private preview: a password before anyone sees the site ---------- */

/*
 * For the staging copy on a public address: visitors must enter a shared
 * password first; it is remembered for 30 days. Logged-in users, wp-admin,
 * the REST API, WooCommerce's payment callbacks (wc-api) and the calendar
 * feed are not affected, so payments and webhooks keep working.
 * Set under Padmalaya → Darshan Timings, or by scripts/remote-install.sh.
 */

function pdm_preview_hash(): string {
	return (string) get_option( 'pdm_preview_hash', '' );
}

function pdm_preview_token(): string {
	return hash_hmac( 'sha256', pdm_preview_hash(), wp_salt( 'auth' ) );
}

add_action(
	'template_redirect',
	static function () {
		if ( '' === pdm_preview_hash() || is_user_logged_in() ) {
			return;
		}
		if ( hash_equals( pdm_preview_token(), (string) ( $_COOKIE['pdm_preview'] ?? '' ) ) ) {
			return;
		}

		$error = false;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- a nonce cannot be cached for logged-out visitors; the password is the check.
		if ( isset( $_POST['pdm_preview_password'] ) ) {
			if ( wp_check_password( (string) wp_unslash( $_POST['pdm_preview_password'] ), pdm_preview_hash() ) ) {
				setcookie(
					'pdm_preview',
					pdm_preview_token(),
					array(
						'expires'  => time() + 30 * DAY_IN_SECONDS,
						'path'     => COOKIEPATH ?: '/',
						'secure'   => is_ssl(),
						'httponly' => true,
						'samesite' => 'Lax',
					)
				);
				// Back to the page they asked for (wp_safe_redirect keeps it on this site).
				wp_safe_redirect( set_url_scheme( '//' . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) ) . esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ) ) );
				exit;
			}
			$error = true;
			sleep( 1 ); // Slow down guessing.
		}

		nocache_headers();
		status_header( 401 );
		header( 'X-Robots-Tag: noindex, nofollow' );
		pdm_render_preview_gate( $error );
		exit;
	},
	-1 // Before WooCommerce's own template_redirect handlers.
);

/** Standalone, bilingual password page (TranslatePress hasn't run yet at this point). */
function pdm_render_preview_gate( bool $error ): void {
	?>
<!DOCTYPE html>
<html lang="mr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>श्री क्षेत्र पद्मालय · Private preview</title>
<style>
	*{box-sizing:border-box}
	body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:radial-gradient(ellipse at top,#5A2616 0%,#26130D 70%);color:#EFE2CF;font:16px/1.6 "Mukta","Noto Sans Devanagari","Nirmala UI",system-ui,sans-serif}
	main{width:100%;max-width:420px;padding:32px 28px;border-radius:18px;background:#FBF7F0;color:#2B211C;box-shadow:0 30px 60px -20px rgba(0,0,0,.6);text-align:center}
	.mantra{margin:0;color:#C9A24A;font-size:14px}
	h1{margin:6px 0 2px;color:#4A1E14;font-size:30px;font-weight:400;font-family:"Tiro Devanagari Marathi",Georgia,serif}
	.en{margin:0 0 18px;color:#6B5D52;font-size:12px;letter-spacing:.18em;text-transform:uppercase}
	p{margin:0 0 6px}
	.muted{color:#6B5D52;font-size:14px}
	form{margin-top:20px;display:grid;gap:10px}
	label{position:absolute;left:-9999px}
	input{width:100%;padding:12px 14px;border:1px solid #D9CBB3;border-radius:10px;background:#fff;font:inherit}
	input:focus{outline:2px solid #C9A24A;border-color:#C9A24A}
	button{padding:12px;border:0;border-radius:999px;background:#C4501A;color:#fff;font:600 16px/1.4 inherit;cursor:pointer}
	button:hover{background:#4A1E14}
	.error{margin-top:12px;padding:8px 12px;border-radius:10px;background:#FDECEA;color:#7A1E12;font-size:14px}
</style>
</head>
<body>
<main>
	<p class="mantra">॥ श्री गणेशाय नमः ॥</p>
	<h1>श्री क्षेत्र पद्मालय</h1>
	<p class="en">Shri Kshetra Padmalaya</p>
	<p>ही वेबसाइट देवस्थानासाठी तयार केलेला प्रस्ताव आहे आणि अद्याप सार्वजनिक नाही.</p>
	<p class="muted">This website is a proposal for the temple trust and is not public yet.</p>
	<form method="post">
		<label for="pdm-preview-password">पासवर्ड / Password</label>
		<input type="password" id="pdm-preview-password" name="pdm_preview_password" placeholder="पासवर्ड / Password" autocomplete="current-password" required autofocus>
		<button type="submit">पाहा · View the website</button>
	</form>
	<?php if ( $error ) : ?>
		<p class="error" role="alert">पासवर्ड चुकीचा आहे. · The password is not correct.</p>
	<?php endif; ?>
</main>
</body>
</html>
	<?php
}

add_filter(
	'wp_robots',
	static function ( array $robots ) {
		if ( pdm_demo_mode_enabled() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}
);
