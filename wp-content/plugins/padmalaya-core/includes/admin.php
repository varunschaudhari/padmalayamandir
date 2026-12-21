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
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Darshan Timings', 'padmalaya-core' ); ?></h1>
		<p><?php esc_html_e( 'These timings appear on the home page, the Darshan page and in the header. Times are India Standard Time.', 'padmalaya-core' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'pdm_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pdm_open"><?php esc_html_e( 'Temple opens', 'padmalaya-core' ); ?></label></th>
					<td><input type="time" id="pdm_open" name="pdm_timings[open]" value="<?php echo esc_attr( $t['open'] ); ?>" required></td>
				</tr>
				<tr>
					<th scope="row"><label for="pdm_close"><?php esc_html_e( 'Temple closes', 'padmalaya-core' ); ?></label></th>
					<td><input type="time" id="pdm_close" name="pdm_timings[close]" value="<?php echo esc_attr( $t['close'] ); ?>" required></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Daily aartis', 'padmalaya-core' ); ?></th>
					<td>
						<table class="widefat striped" style="max-width:520px">
							<thead><tr><th><?php esc_html_e( 'Name', 'padmalaya-core' ); ?></th><th style="width:140px"><?php esc_html_e( 'Time', 'padmalaya-core' ); ?></th></tr></thead>
							<tbody>
							<?php foreach ( $aartis as $i => $a ) : ?>
								<tr>
									<td><input type="text" class="regular-text" style="width:100%" name="pdm_timings[aartis][<?php echo (int) $i; ?>][name]" value="<?php echo esc_attr( $a['name'] ); ?>" aria-label="<?php esc_attr_e( 'Aarti name', 'padmalaya-core' ); ?>"></td>
									<td><input type="time" name="pdm_timings[aartis][<?php echo (int) $i; ?>][time]" value="<?php echo esc_attr( $a['time'] ); ?>" aria-label="<?php esc_attr_e( 'Aarti time', 'padmalaya-core' ); ?>"></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
						<p class="description"><?php esc_html_e( 'Leave a row empty to remove it. Rows are sorted by time automatically.', 'padmalaya-core' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pdm_note"><?php esc_html_e( 'Note for devotees', 'padmalaya-core' ); ?></label></th>
					<td><input type="text" class="large-text" id="pdm_note" name="pdm_timings[note]" value="<?php echo esc_attr( $t['note'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Timings are extended on Sankashti and festival days.', 'padmalaya-core' ); ?>"></td>
				</tr>
				<?php $live = pdm_get_live(); ?>
				<tr>
					<th scope="row"><label for="pdm_live_channel"><?php esc_html_e( 'Live darshan: YouTube channel ID', 'padmalaya-core' ); ?></label></th>
					<td>
						<input type="text" class="regular-text code" id="pdm_live_channel" name="pdm_live[channel]" value="<?php echo esc_attr( $live['channel'] ); ?>" placeholder="UCxxxxxxxxxxxxxxxxxxxxxx">
						<p class="description"><?php esc_html_e( 'Starts with UC. Signed in to the temple\'s channel, find it at youtube.com/account_advanced. The Live Darshan page then shows whatever the channel is streaming.', 'padmalaya-core' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pdm_live_video"><?php esc_html_e( 'Live darshan: specific video (optional)', 'padmalaya-core' ); ?></label></th>
					<td>
						<input type="url" class="regular-text" id="pdm_live_video" name="pdm_live[video]" value="<?php echo $live['video'] ? esc_attr( 'https://www.youtube.com/watch?v=' . $live['video'] ) : ''; ?>" placeholder="https://www.youtube.com/live/…">
						<p class="description"><?php esc_html_e( 'Paste a link to show one stream or recording instead, for example a scheduled festival stream. Leave empty to follow the channel.', 'padmalaya-core' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pdm_preview_new"><?php esc_html_e( 'Preview password', 'padmalaya-core' ); ?></label></th>
					<td>
						<?php if ( pdm_preview_hash() ) : ?>
							<p><strong><?php esc_html_e( 'On: visitors must enter a password to see the site.', 'padmalaya-core' ); ?></strong></p>
						<?php else : ?>
							<p><?php esc_html_e( 'Off: anyone with the address can see the site.', 'padmalaya-core' ); ?></p>
						<?php endif; ?>
						<input type="password" class="regular-text" id="pdm_preview_new" name="pdm_preview[new]" value="" autocomplete="new-password" placeholder="<?php esc_attr_e( 'New password', 'padmalaya-core' ); ?>">
						<?php if ( pdm_preview_hash() ) : ?>
							<p><label><input type="checkbox" name="pdm_preview[off]" value="1"> <?php esc_html_e( 'Turn the password off (make the site visible to everyone)', 'padmalaya-core' ); ?></label></p>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'Share this password with the temple trust while the site is a proposal. You stay signed in, so you are never asked for it. Leave the box empty to keep the current password.', 'padmalaya-core' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Demo mode', 'padmalaya-core' ); ?></th>
					<td>
						<label><input type="checkbox" name="pdm_demo_mode" value="1" <?php checked( pdm_demo_mode_enabled() ); ?>> <?php esc_html_e( 'Show the "demo website" banner and keep search engines out', 'padmalaya-core' ); ?></label>
						<p class="description"><?php esc_html_e( 'Turn this off only after the temple trust has approved the site and live payments are set up.', 'padmalaya-core' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
