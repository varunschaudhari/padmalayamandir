<?php
/**
 * Admin menu "Padmalaya": Darshan Timings (this page) and Festivals (the CPT).
 * Editors can use it, not only administrators, so trust staff can keep it current.
 */

defined( 'ABSPATH' ) || exit;

const PDM_ADMIN_CAP    = 'edit_others_pages';
const PDM_AARTI_ROWS   = 8;

add_action(
	'admin_init',
	static function () {
		register_setting( 'pdm_settings', 'pdm_timings', array( 'sanitize_callback' => 'pdm_sanitize_timings' ) );
		// Not stored itself: the sanitizer saves a hash in pdm_preview_hash (or removes it).
		register_setting(
			'pdm_settings',
			'pdm_preview',
			array(
				'sanitize_callback' => static function ( $input ) {
					$input = is_array( $input ) ? $input : array();
					if ( ! empty( $input['off'] ) ) {
						delete_option( 'pdm_preview_hash' );
					} elseif ( '' !== trim( (string) ( $input['new'] ?? '' ) ) ) {
						update_option( 'pdm_preview_hash', wp_hash_password( trim( (string) $input['new'] ) ), false );
					}
					return array();
				},
			)
		);
		register_setting(
			'pdm_settings',
			'pdm_demo_mode',
			array(
				'type'              => 'boolean',
				'default'           => 1,
				'sanitize_callback' => static fn( $v ) => $v ? 1 : 0,
			)
		);
	}
);

add_filter( 'option_page_capability_pdm_settings', static fn() => PDM_ADMIN_CAP );

add_action(
	'admin_menu',
	static function () {
		$lotus = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" d="M10 2c2 2.2 2.3 5.6 0 8.6C7.7 7.6 8 4.2 10 2Zm0 9.6c-1.3-3.2-4-5.2-7.4-5.6.4 3.2 3.4 5.4 7.4 5.6Zm0 0c1.3-3.2 4-5.2 7.4-5.6-.4 3.2-3.4 5.4-7.4 5.6ZM10 12C7.4 10.6 4.4 10.5 1.6 12c2.4 1.9 5.6 1.9 8.4 0Zm0 0c2.6-1.4 5.6-1.5 8.4 0-2.4 1.9-5.6 1.9-8.4 0ZM4 15.5h12v1.5H4z"/></svg>' );
		add_menu_page( __( 'Padmalaya', 'padmalaya-core' ), __( 'Padmalaya', 'padmalaya-core' ), PDM_ADMIN_CAP, 'padmalaya', 'pdm_render_settings_page', $lotus, 3 );
		add_submenu_page( 'padmalaya', __( 'Darshan Timings', 'padmalaya-core' ), __( 'Darshan Timings', 'padmalaya-core' ), PDM_ADMIN_CAP, 'padmalaya', 'pdm_render_settings_page' );
	}
);

function pdm_render_settings_page(): void {
	if ( ! current_user_can( PDM_ADMIN_CAP ) ) {
		return;
	}
	$t      = pdm_get_timings();
	$aartis = array_pad( $t['aartis'], PDM_AARTI_ROWS, array( 'name' => '', 'time' => '' ) );
	$live   = pdm_get_live();
	$state  = pdm_darshan_state( $t );
	?>
	<div class="wrap pdm-admin">
		<?php
		pdm_admin_header(
			__( 'Darshan Timings', 'padmalaya-core' ),
			'दर्शन व आरतीच्या वेळा',
			__( 'These timings appear on the home page, the Darshan page, in the header and in the app. Times are India Standard Time.', 'padmalaya-core' ),
			'<a class="button" href="' . esc_url( home_url( '/darshan/' ) ) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-external" aria-hidden="true"></span>' . esc_html__( 'View the Darshan page', 'padmalaya-core' ) . '</a>'
		);
		?>
		<div class="pdm-stats">
			<?php
			echo pdm_admin_stat( 'open' === $state ? __( 'Open', 'padmalaya-core' ) : __( 'Closed', 'padmalaya-core' ), __( 'Darshan right now', 'padmalaya-core' ), 'open' === $state ? 'unlock' : 'lock', 'open' === $state ? 'green' : 'grey' ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo pdm_admin_stat( pdm_format_time( $t['open'] ) . ' – ' . pdm_format_time( $t['close'] ), __( 'Temple hours', 'padmalaya-core' ), 'clock', 'saffron' ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo pdm_admin_stat( (string) count( $t['aartis'] ), __( 'Daily aartis', 'padmalaya-core' ), 'megaphone', 'gold' ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo pdm_admin_stat( $live['channel'] || $live['video'] ? __( 'Set up', 'padmalaya-core' ) : __( 'Not yet', 'padmalaya-core' ), __( 'Live darshan', 'padmalaya-core' ), 'video-alt3', $live['channel'] || $live['video'] ? 'green' : 'grey' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>
		</div>
		<form method="post" action="options.php">
			<?php settings_fields( 'pdm_settings' ); ?>
			<div class="pdm-settings">
				<section class="pdm-panel">
					<div class="pdm-panel__head"><span class="dashicons dashicons-clock" aria-hidden="true"></span><h2><?php esc_html_e( 'Temple hours', 'padmalaya-core' ); ?></h2></div>
					<div class="pdm-pair">
						<div class="pdm-field">
							<label for="pdm_open"><?php esc_html_e( 'Temple opens', 'padmalaya-core' ); ?></label>
							<input type="time" id="pdm_open" name="pdm_timings[open]" value="<?php echo esc_attr( $t['open'] ); ?>" required>
						</div>
						<div class="pdm-field">
							<label for="pdm_close"><?php esc_html_e( 'Temple closes', 'padmalaya-core' ); ?></label>
							<input type="time" id="pdm_close" name="pdm_timings[close]" value="<?php echo esc_attr( $t['close'] ); ?>" required>
						</div>
					</div>
					<div class="pdm-field">
						<label for="pdm_note"><?php esc_html_e( 'Note for devotees', 'padmalaya-core' ); ?></label>
						<input type="text" id="pdm_note" name="pdm_timings[note]" value="<?php echo esc_attr( $t['note'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Timings are extended on Sankashti and festival days.', 'padmalaya-core' ); ?>">
						<p class="description"><?php esc_html_e( 'Shown under the timings on the website and in the app.', 'padmalaya-core' ); ?></p>
					</div>
				</section>

				<section class="pdm-panel">
					<div class="pdm-panel__head"><span class="dashicons dashicons-megaphone" aria-hidden="true"></span><h2><?php esc_html_e( 'Daily aartis', 'padmalaya-core' ); ?></h2></div>
					<ol class="pdm-aartis">
						<?php foreach ( $aartis as $i => $a ) : ?>
							<li>
								<input type="text" name="pdm_timings[aartis][<?php echo (int) $i; ?>][name]" value="<?php echo esc_attr( $a['name'] ); ?>" aria-label="<?php esc_attr_e( 'Aarti name', 'padmalaya-core' ); ?>" placeholder="<?php esc_attr_e( 'Aarti name', 'padmalaya-core' ); ?>">
								<input type="time" name="pdm_timings[aartis][<?php echo (int) $i; ?>][time]" value="<?php echo esc_attr( $a['time'] ); ?>" aria-label="<?php esc_attr_e( 'Aarti time', 'padmalaya-core' ); ?>">
							</li>
						<?php endforeach; ?>
					</ol>
					<p class="description" style="margin-top:10px"><?php esc_html_e( 'Leave a row empty to remove it. Rows are sorted by time automatically.', 'padmalaya-core' ); ?></p>
				</section>

				<section class="pdm-panel">
					<div class="pdm-panel__head"><span class="dashicons dashicons-video-alt3" aria-hidden="true"></span><h2><?php esc_html_e( 'Live darshan', 'padmalaya-core' ); ?></h2></div>
					<div class="pdm-field">
						<label for="pdm_live_channel"><?php esc_html_e( 'YouTube channel ID', 'padmalaya-core' ); ?></label>
						<input type="text" class="code" id="pdm_live_channel" name="pdm_live[channel]" value="<?php echo esc_attr( $live['channel'] ); ?>" placeholder="UCxxxxxxxxxxxxxxxxxxxxxx">
						<p class="description"><?php esc_html_e( 'Starts with UC. Signed in to the temple\'s channel, find it at youtube.com/account_advanced. The Live Darshan page then shows whatever the channel is streaming.', 'padmalaya-core' ); ?></p>
					</div>
					<div class="pdm-field">
						<label for="pdm_live_video"><?php esc_html_e( 'Specific video (optional)', 'padmalaya-core' ); ?></label>
						<input type="url" id="pdm_live_video" name="pdm_live[video]" value="<?php echo $live['video'] ? esc_attr( 'https://www.youtube.com/watch?v=' . $live['video'] ) : ''; ?>" placeholder="https://www.youtube.com/live/…">
						<p class="description"><?php esc_html_e( 'Paste a link to show one stream or recording instead, for example a scheduled festival stream. Leave empty to follow the channel.', 'padmalaya-core' ); ?></p>
					</div>
				</section>

				<section class="pdm-panel">
					<div class="pdm-panel__head"><span class="dashicons dashicons-visibility" aria-hidden="true"></span><h2><?php esc_html_e( 'Who can see the site', 'padmalaya-core' ); ?></h2></div>
					<div class="pdm-field">
						<label class="pdm-check">
							<input type="checkbox" name="pdm_demo_mode" value="1" <?php checked( pdm_demo_mode_enabled() ); ?>>
							<span><strong><?php esc_html_e( 'Demo mode', 'padmalaya-core' ); ?></strong><?php esc_html_e( 'Show the "demo website" banner and keep search engines out. Turn this off only after the temple trust has approved the site and live payments are set up.', 'padmalaya-core' ); ?></span>
						</label>
					</div>
					<div class="pdm-field">
						<label for="pdm_preview_new"><?php esc_html_e( 'Preview password', 'padmalaya-core' ); ?></label>
						<p class="pdm-status-line">
							<?php
							echo pdm_preview_hash() // phpcs:ignore WordPress.Security.EscapeOutput
								? pdm_admin_pill( __( 'On: visitors must enter a password', 'padmalaya-core' ), 'saffron', 'lock' )
								: pdm_admin_pill( __( 'Off: anyone with the address can see the site', 'padmalaya-core' ), 'green', 'unlock' );
							?>
						</p>
						<input type="password" id="pdm_preview_new" name="pdm_preview[new]" value="" autocomplete="new-password" placeholder="<?php esc_attr_e( 'New password', 'padmalaya-core' ); ?>">
						<?php if ( pdm_preview_hash() ) : ?>
							<label><input type="checkbox" name="pdm_preview[off]" value="1"> <?php esc_html_e( 'Turn the password off (make the site visible to everyone)', 'padmalaya-core' ); ?></label>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'Share this password with the temple trust while the site is a proposal. You stay signed in, so you are never asked for it. Leave the box empty to keep the current setting.', 'padmalaya-core' ); ?></p>
					</div>
				</section>
			</div>
			<div class="pdm-savebar">
				<p><?php esc_html_e( 'Changes show on the website and in the app straight away.', 'padmalaya-core' ); ?></p>
				<?php submit_button( __( 'Save timings', 'padmalaya-core' ), 'primary', 'submit', false ); ?>
			</div>
		</form>
	</div>
	<?php
}
