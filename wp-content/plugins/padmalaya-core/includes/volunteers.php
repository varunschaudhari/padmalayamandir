<?php
/**
 * Volunteer signup: [padmalaya_volunteer_form] on /volunteer/ (and the app)
 * stores each signup privately; the temple office sees them under
 * Padmalaya → Volunteers, follows up, and keeps a status and a note on each.
 *
 * A volunteer is a private `pdm_volunteer` post: title = name, the rest in
 * `_pdm_*` meta. Signing up again with the same mobile number updates the
 * existing record instead of adding a duplicate.
 */

defined( 'ABSPATH' ) || exit;

const PDM_VOLUNTEER_CAP = 'pdm_manage_volunteers';

add_action(
	'init',
	static function () {
		register_post_type(
			'pdm_volunteer',
			array(
				'label'           => __( 'Volunteers', 'padmalaya-core' ),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
			)
		);
		add_shortcode( 'padmalaya_volunteer_form', 'pdm_render_volunteer_form' );
	}
);

/** Areas a volunteer can help with: key => label. */
function pdm_volunteer_interests(): array {
	return array(
		'crowd'   => __( 'Darshan queue and crowd care on festival days', 'padmalaya-core' ),
		'annadan' => __( 'Annadan and the prasad kitchen', 'padmalaya-core' ),
		'upkeep'  => __( 'Cleaning, flowers and temple upkeep', 'padmalaya-core' ),
		'parking' => __( 'Parking and traffic', 'padmalaya-core' ),
		'medical' => __( 'First aid (doctors, nurses, trained volunteers)', 'padmalaya-core' ),
		'office'  => __( 'Office work, photography and social media', 'padmalaya-core' ),
		'bhajan'  => __( 'Bhajan, aarti and kirtan', 'padmalaya-core' ),
	);
}

/** When a volunteer can come: key => label. */
function pdm_volunteer_availability(): array {
	return array(
		'sankashti' => __( 'Sankashti Chaturthi days', 'padmalaya-core' ),
		'angarki'   => __( 'Angarki Chaturthi', 'padmalaya-core' ),
		'festivals' => __( 'Ganesh Chaturthi and Maghi Ganesh Jayanti', 'padmalaya-core' ),
		'weekends'  => __( 'Weekends', 'padmalaya-core' ),
		'anytime'   => __( 'Whenever I am needed', 'padmalaya-core' ),
	);
}

/** Follow-up status: key => label. */
function pdm_volunteer_statuses(): array {
	return array(
		'new'       => __( 'New', 'padmalaya-core' ),
		'contacted' => __( 'Contacted', 'padmalaya-core' ),
		'active'    => __( 'Active volunteer', 'padmalaya-core' ),
		'inactive'  => __( 'Not available', 'padmalaya-core' ),
	);
}

/**
 * Validate a signup (website form or app).
 *
 * @return array{data: array, errors: string[]}
 */
function pdm_volunteer_parse( array $in ): array {
	$text   = static fn( string $key, int $max ) => mb_substr( sanitize_text_field( (string) ( $in[ $key ] ?? '' ) ), 0, $max );
	$keys   = static fn( string $key, array $allowed ) => array_values( array_intersect( array_keys( $allowed ), array_map( 'sanitize_key', (array) ( $in[ $key ] ?? array() ) ) ) );
	$errors = array();

	$data = array(
		'name'         => $text( 'name', 100 ),
		'phone'        => mb_substr( preg_replace( '/[^0-9+ ]/', '', (string) ( $in['phone'] ?? '' ) ), 0, 20 ),
		'email'        => sanitize_email( (string) ( $in['email'] ?? '' ) ),
		'town'         => $text( 'town', 80 ),
		'age'          => absint( $in['age'] ?? 0 ),
		'interests'    => $keys( 'interests', pdm_volunteer_interests() ),
		'availability' => $keys( 'availability', pdm_volunteer_availability() ),
		'message'      => mb_substr( sanitize_textarea_field( (string) ( $in['message'] ?? '' ) ), 0, 600 ),
	);

	if ( '' === $data['name'] ) {
		$errors[] = __( 'Please enter your name.', 'padmalaya-core' );
	}
	if ( strlen( preg_replace( '/\D/', '', $data['phone'] ) ) < 10 ) {
		$errors[] = __( 'Please enter a 10-digit mobile number.', 'padmalaya-core' );
	}
	if ( '' !== trim( (string) ( $in['email'] ?? '' ) ) && ! is_email( $data['email'] ) ) {
		$errors[] = __( 'Please check your email address.', 'padmalaya-core' );
	}
	if ( $data['age'] && ( $data['age'] < 14 || $data['age'] > 100 ) ) {
		$errors[] = __( 'Volunteers need to be at least 14 years old (under 18 with a parent\'s consent).', 'padmalaya-core' );
	}
	if ( ! $data['interests'] ) {
		$errors[] = __( 'Please choose at least one way you would like to help.', 'padmalaya-core' );
	}
	if ( ! $data['availability'] ) {
		$errors[] = __( 'Please tell us when you can come.', 'padmalaya-core' );
	}
	if ( empty( $in['consent'] ) ) {
		$errors[] = __( 'Please agree to be contacted by the temple office.', 'padmalaya-core' );
	}
	return array(
		'data'   => $data,
		'errors' => $errors,
	);
}

/** The last 10 digits, for matching the same mobile number written differently. */
function pdm_phone_key( string $phone ): string {
	return substr( preg_replace( '/\D/', '', $phone ), -10 );
}

/**
 * Save a signup and tell the temple office. Updates the earlier record when
 * the same mobile number signs up again.
 *
 * @return int The volunteer's id.
 */
function pdm_volunteer_save( array $data, string $source, string $lang ): int {
	$existing = get_posts(
		array(
			'post_type'   => 'pdm_volunteer',
			'post_status' => 'private',
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_key'    => '_pdm_phone_key', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => pdm_phone_key( $data['phone'] ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$post = array(
		'post_type'   => 'pdm_volunteer',
		'post_status' => 'private',
		'post_title'  => $data['name'],
	);
	if ( $existing ) {
		$post['ID'] = $existing[0];
		$id         = wp_update_post( wp_slash( $post ) );
	} else {
		$id = wp_insert_post( wp_slash( $post ) );
		update_post_meta( $id, '_pdm_status', 'new' );
	}
	foreach ( array( 'phone', 'email', 'town', 'age', 'interests', 'availability', 'message' ) as $key ) {
		update_post_meta( $id, '_pdm_' . $key, $data[ $key ] );
	}
	update_post_meta( $id, '_pdm_phone_key', pdm_phone_key( $data['phone'] ) );
	update_post_meta( $id, '_pdm_source', $source );
	update_post_meta( $id, '_pdm_lang', $lang );
	update_post_meta( $id, '_pdm_signed_up', time() );

	pdm_volunteer_notify( $id, (bool) $existing );
	return (int) $id;
}

function pdm_volunteer_notify( int $id, bool $again ): void {
	$v    = pdm_volunteer_data( $id );
	$to   = (string) apply_filters( 'pdm_volunteer_notify_email', get_option( 'admin_email' ) );
	$body = implode(
		"\n",
		array(
			'Name: ' . $v['name'],
			'Mobile: ' . $v['phone'],
			'Email: ' . $v['email'],
			'Town / village: ' . $v['town'],
			'Age: ' . ( $v['age'] ?: '-' ),
			'Would like to help with: ' . implode( ', ', array_column( $v['interests'], 'label' ) ),
			'Can come: ' . implode( ', ', array_column( $v['availability'], 'label' ) ),
			'Message: ' . $v['message'],
			'Signed up from: ' . $v['source'],
			'',
			'All volunteers: ' . admin_url( 'admin.php?page=pdm-volunteers' ),
		)
	);
	if ( is_email( $to ) ) {
		wp_mail( $to, ( $again ? 'Volunteer signed up again: ' : 'New volunteer: ' ) . $v['name'], $body );
	}
}

/** A volunteer for lists, CSV and the app, with labels in the current language. */
function pdm_volunteer_data( int $id ): array {
	$meta   = static fn( string $key ) => get_post_meta( $id, '_pdm_' . $key, true );
	$labels = static function ( $keys, array $all ) {
		$out = array();
		foreach ( (array) $keys as $key ) {
			if ( isset( $all[ $key ] ) ) {
				$out[] = array(
					'key'   => $key,
					'label' => $all[ $key ],
				);
			}
		}
		return $out;
	};
	$status = (string) $meta( 'status' );
	$status = array_key_exists( $status, pdm_volunteer_statuses() ) ? $status : 'new';
	$signed = (int) $meta( 'signed_up' ) ?: (int) get_post_timestamp( $id );
	return array(
		'id'           => $id,
		'name'         => (string) get_post_field( 'post_title', $id ),
		'phone'        => (string) $meta( 'phone' ),
		'email'        => (string) $meta( 'email' ),
		'town'         => (string) $meta( 'town' ),
		'age'          => (int) $meta( 'age' ),
		'interests'    => $labels( $meta( 'interests' ), pdm_volunteer_interests() ),
		'availability' => $labels( $meta( 'availability' ), pdm_volunteer_availability() ),
		'message'      => (string) $meta( 'message' ),
		'status'       => $status,
		'note'         => (string) $meta( 'note' ),
		'source'       => 'app' === $meta( 'source' ) ? 'app' : 'website',
		'signed_up'    => wp_date( DATE_ATOM, $signed ),
	);
}

/**
 * Volunteers, newest first.
 *
 * @return int[] ids
 */
function pdm_volunteer_ids( string $status = '', string $interest = '', string $search = '' ): array {
	$meta = array();
	if ( $status && array_key_exists( $status, pdm_volunteer_statuses() ) ) {
		$meta[] = 'new' === $status
			? array(
				'relation' => 'OR',
				array(
					'key'   => '_pdm_status',
					'value' => 'new',
				),
				array(
					'key'     => '_pdm_status',
					'compare' => 'NOT EXISTS',
				),
			)
			: array(
				'key'   => '_pdm_status',
				'value' => $status,
			);
	}
	if ( $interest && array_key_exists( $interest, pdm_volunteer_interests() ) ) {
		$meta[] = array(
			'key'     => '_pdm_interests',
			'value'   => '"' . $interest . '"', // Stored as a serialized array.
			'compare' => 'LIKE',
		);
	}
	return get_posts(
		array(
			'post_type'   => 'pdm_volunteer',
			'post_status' => 'private',
			'numberposts' => 500,
			'fields'      => 'ids',
			's'           => $search,
			'meta_query'  => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'     => 'date',
			'order'       => 'DESC',
		)
	);
}

/** [ status => count ] for all volunteers. */
function pdm_volunteer_counts(): array {
	$counts = array_fill_keys( array_keys( pdm_volunteer_statuses() ), 0 );
	foreach ( pdm_volunteer_ids() as $id ) {
		$s = (string) get_post_meta( $id, '_pdm_status', true );
		++$counts[ isset( $counts[ $s ] ) ? $s : 'new' ];
	}
	return $counts;
}

function pdm_volunteer_update( int $id, ?string $status, ?string $note ): void {
	if ( null !== $status && array_key_exists( $status, pdm_volunteer_statuses() ) ) {
		update_post_meta( $id, '_pdm_status', $status );
	}
	if ( null !== $note ) {
		update_post_meta( $id, '_pdm_note', mb_substr( sanitize_textarea_field( $note ), 0, 600 ) );
	}
}

/* ---------- Website form ---------- */

/** Errors from the last submission, and whether it succeeded. */
function pdm_volunteer_form_state( ?array $set = null ): array {
	static $state = array( 'errors' => array() );
	if ( null !== $set ) {
		$state = $set;
	}
	return $state;
}

add_action(
	'template_redirect',
	static function () {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- public form; a honeypot and a rate limit keep bots out.
		if ( empty( $_POST['pdm_volunteer'] ) ) {
			return;
		}
		if ( '' !== (string) ( $_POST['pdm_website'] ?? '' ) ) {
			return; // Honeypot: a person never sees this field.
		}
		// Fields are prefixed: "name" and similar are WordPress query variables.
		$input = array();
		foreach ( (array) wp_unslash( $_POST ) as $key => $value ) {
			if ( str_starts_with( (string) $key, 'vol_' ) ) {
				$input[ substr( $key, 4 ) ] = $value;
			}
		}
		$parsed = pdm_volunteer_parse( $input );
		// phpcs:enable
		if ( ! $parsed['errors'] && ! pdm_volunteer_throttle() ) {
			$parsed['errors'][] = __( 'Too many attempts. Please wait a few minutes and try again.', 'padmalaya-core' );
		}
		if ( $parsed['errors'] ) {
			pdm_volunteer_form_state( array( 'errors' => $parsed['errors'] ) );
			return;
		}
		pdm_volunteer_save( $parsed['data'], 'website', pdm_is_marathi() ? 'mr' : 'en' );
		// Post/redirect/get, so reloading the thank-you page does not sign up again.
		wp_safe_redirect( add_query_arg( 'pdm_thanks', '1' ) . '#volunteer' );
		exit;
	}
);

/** At most 5 signups an hour from one IP address. */
function pdm_volunteer_throttle(): bool {
	$key = 'pdm_rl_volunteer_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$n   = (int) get_transient( $key );
	if ( $n >= 5 ) {
		return false;
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );
	return true;
}

function pdm_render_volunteer_form(): string {
	// phpcs:disable WordPress.Security.NonceVerification
	if ( ! empty( $_GET['pdm_thanks'] ) ) {
		return '<div class="pdm-thanks" id="volunteer" role="status"><p class="pdm-thanks__title">' . esc_html__( 'Thank you for offering your seva!', 'padmalaya-core' ) . '</p><p>' . esc_html__( 'The temple office will call you before the next festival to plan your seva. Ganpati Bappa Morya!', 'padmalaya-core' ) . '</p></div>';
	}
	$state  = pdm_volunteer_form_state();
	$posted = ! empty( $_POST['pdm_volunteer'] );
	$old    = static fn( string $key ) => $posted ? sanitize_text_field( wp_unslash( $_POST[ 'vol_' . $key ] ?? '' ) ) : '';
	$picked = static fn( string $key ) => $posted ? array_map( 'sanitize_key', (array) wp_unslash( $_POST[ 'vol_' . $key ] ?? array() ) ) : array();
	// phpcs:enable
	$boxes = static function ( string $name, array $options, array $checked ): string {
		$html = '';
		foreach ( $options as $key => $label ) {
			$html .= sprintf(
				'<label class="pdm-check"><input type="checkbox" name="%1$s[]" value="%2$s"%3$s> <span>%4$s</span></label>',
				esc_attr( 'vol_' . $name ),
				esc_attr( $key ),
				checked( in_array( $key, $checked, true ), true, false ),
				esc_html( $label )
			);
		}
		return $html;
	};

	ob_start();
	?>
	<div class="pdm-seva">
		<?php if ( $state['errors'] ) : ?>
			<div class="pdm-notices" role="alert"><ul class="woocommerce-error">
				<?php foreach ( $state['errors'] as $error ) : ?>
					<li><?php echo esc_html( $error ); ?></li>
				<?php endforeach; ?>
			</ul></div>
		<?php endif; ?>
		<form class="pdm-form pdm-volunteer" method="post" action="#volunteer" id="volunteer">
			<input type="hidden" name="pdm_volunteer" value="1">
			<p class="pdm-hp" aria-hidden="true"><label>Website <input type="text" name="pdm_website" tabindex="-1" autocomplete="off"></label></p>

			<div class="pdm-field-row">
				<div class="pdm-field">
					<label class="pdm-label" for="pdm_v_name"><?php esc_html_e( 'Your name', 'padmalaya-core' ); ?></label>
					<input class="pdm-input" type="text" id="pdm_v_name" name="vol_name" required maxlength="100" autocomplete="name" value="<?php echo esc_attr( $old( 'name' ) ); ?>">
				</div>
				<div class="pdm-field">
					<label class="pdm-label" for="pdm_v_phone"><?php esc_html_e( 'Mobile number', 'padmalaya-core' ); ?></label>
					<input class="pdm-input" type="tel" id="pdm_v_phone" name="vol_phone" required maxlength="20" autocomplete="tel" inputmode="tel" value="<?php echo esc_attr( $old( 'phone' ) ); ?>">
				</div>
			</div>
			<div class="pdm-field-row">
				<div class="pdm-field">
					<label class="pdm-label" for="pdm_v_town"><?php esc_html_e( 'Town / village', 'padmalaya-core' ); ?></label>
					<input class="pdm-input" type="text" id="pdm_v_town" name="vol_town" maxlength="80" value="<?php echo esc_attr( $old( 'town' ) ); ?>">
				</div>
				<div class="pdm-field-row">
					<div class="pdm-field">
						<label class="pdm-label" for="pdm_v_age"><?php esc_html_e( 'Age (optional)', 'padmalaya-core' ); ?></label>
						<input class="pdm-input" type="number" id="pdm_v_age" name="vol_age" min="14" max="100" inputmode="numeric" value="<?php echo esc_attr( $old( 'age' ) ); ?>">
					</div>
					<div class="pdm-field">
						<label class="pdm-label" for="pdm_v_email"><?php esc_html_e( 'Email (optional)', 'padmalaya-core' ); ?></label>
						<input class="pdm-input" type="email" id="pdm_v_email" name="vol_email" maxlength="120" autocomplete="email" value="<?php echo esc_attr( $old( 'email' ) ); ?>">
					</div>
				</div>
			</div>

			<fieldset class="pdm-field">
				<legend class="pdm-label"><?php esc_html_e( 'How would you like to help?', 'padmalaya-core' ); ?></legend>
				<div class="pdm-checks"><?php echo $boxes( 'interests', pdm_volunteer_interests(), $picked( 'interests' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- built above ?></div>
			</fieldset>

			<fieldset class="pdm-field">
				<legend class="pdm-label"><?php esc_html_e( 'When can you come?', 'padmalaya-core' ); ?></legend>
				<div class="pdm-checks"><?php echo $boxes( 'availability', pdm_volunteer_availability(), $picked( 'availability' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- built above ?></div>
			</fieldset>

			<div class="pdm-field">
				<label class="pdm-label" for="pdm_v_message"><?php esc_html_e( 'Anything else we should know? (optional)', 'padmalaya-core' ); ?></label>
				<textarea class="pdm-input" id="pdm_v_message" name="vol_message" rows="3" maxlength="600" placeholder="<?php esc_attr_e( 'e.g. Skills, languages, or a group from your village or college', 'padmalaya-core' ); ?>"><?php echo esc_textarea( $posted ? sanitize_textarea_field( wp_unslash( $_POST['vol_message'] ?? '' ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification ?></textarea>
			</div>

			<label class="pdm-check pdm-check--consent"><input type="checkbox" name="vol_consent" value="1" required<?php checked( $posted && ! empty( $_POST['vol_consent'] ) ); // phpcs:ignore WordPress.Security.NonceVerification ?>> <span><?php esc_html_e( 'The temple office may call me or send me a WhatsApp message about volunteering.', 'padmalaya-core' ); ?></span></label>

			<button type="submit" class="pdm-submit wp-element-button"><?php esc_html_e( 'Sign up as a volunteer', 'padmalaya-core' ); ?></button>
			<p class="pdm-secure"><?php esc_html_e( 'Your details are seen only by the temple office and are never shared.', 'padmalaya-core' ); ?></p>
		</form>
	</div>
	<?php
	return (string) ob_get_clean();
}

/* ---------- Temple office: wp-admin screen ---------- */

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'padmalaya', __( 'Volunteers', 'padmalaya-core' ), __( 'Volunteers', 'padmalaya-core' ), PDM_VOLUNTEER_CAP, 'pdm-volunteers', 'pdm_render_volunteers_page' );
	},
	22
);

function pdm_volunteer_filters(): array {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	return array(
		'status'   => sanitize_key( wp_unslash( $_GET['status'] ?? '' ) ),
		'interest' => sanitize_key( wp_unslash( $_GET['interest'] ?? '' ) ),
		's'        => sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) ),
	);
	// phpcs:enable
}

function pdm_render_volunteers_page(): void {
	if ( ! current_user_can( PDM_VOLUNTEER_CAP ) ) {
		return;
	}
	$f        = pdm_volunteer_filters();
	$rows     = array_map( 'pdm_volunteer_data', pdm_volunteer_ids( $f['status'], $f['interest'], $f['s'] ) );
	$counts   = pdm_volunteer_counts();
	$statuses = pdm_volunteer_statuses();
	$base     = admin_url( 'admin.php?page=pdm-volunteers' );
	$csv      = wp_nonce_url( add_query_arg( array_filter( $f ), admin_url( 'admin-post.php?action=pdm_volunteers_csv' ) ), 'pdm_volunteers_csv' );
	$tones    = array(
		'new'       => array( 'saffron', 'star-filled' ),
		'contacted' => array( 'blue', 'phone' ),
		'active'    => array( 'green', 'yes-alt' ),
		'inactive'  => array( 'grey', 'clock' ),
	);
	?>
	<div class="wrap pdm-admin">
		<?php
		pdm_admin_header(
			__( 'Volunteers', 'padmalaya-core' ),
			'स्वयंसेवक',
			__( 'Devotees who offered their seva on the website or in the app. Call the new ones, then keep a status and a note for each.', 'padmalaya-core' ),
			'<a class="button button-primary" href="' . esc_url( $csv ) . '"><span class="dashicons dashicons-download" aria-hidden="true"></span>' . esc_html__( 'Download CSV', 'padmalaya-core' ) . '</a>'
		);
		?>
		<div class="pdm-stats">
			<?php
			echo pdm_admin_stat( (string) array_sum( $counts ), __( 'All volunteers', 'padmalaya-core' ), 'groups', 'maroon', $base, '' === $f['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput
			foreach ( $statuses as $key => $label ) {
				echo pdm_admin_stat( (string) $counts[ $key ], $label, $tones[ $key ][1], $tones[ $key ][0], add_query_arg( 'status', $key, $base ), $f['status'] === $key ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
		</div>
		<div class="pdm-panel pdm-filters">
			<form class="pdm-toolbar" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="pdm-volunteers">
				<select name="status" aria-label="<?php esc_attr_e( 'Status', 'padmalaya-core' ); ?>">
					<option value=""><?php esc_html_e( 'Any status', 'padmalaya-core' ); ?></option>
					<?php foreach ( $statuses as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $f['status'], $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="interest" aria-label="<?php esc_attr_e( 'Kind of seva', 'padmalaya-core' ); ?>">
					<option value=""><?php esc_html_e( 'Any kind of seva', 'padmalaya-core' ); ?></option>
					<?php foreach ( pdm_volunteer_interests() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $f['interest'], $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="search" name="s" value="<?php echo esc_attr( $f['s'] ); ?>" placeholder="<?php esc_attr_e( 'Search by name', 'padmalaya-core' ); ?>">
				<button class="button"><span class="dashicons dashicons-search" aria-hidden="true"></span><?php esc_html_e( 'Show', 'padmalaya-core' ); ?></button>
				<?php if ( array_filter( $f ) ) : ?>
					<a class="button" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Clear', 'padmalaya-core' ); ?></a>
				<?php endif; ?>
			</form>
		</div>

		<?php if ( ! $rows ) : ?>
			<div class="pdm-panel"><?php echo pdm_admin_empty( array_filter( $f ) ? __( 'No volunteers match these filters.', 'padmalaya-core' ) : __( 'No volunteers yet. Signups from the website and the app appear here.', 'padmalaya-core' ), 'groups' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<?php else : ?>
			<div class="pdm-vgrid">
				<?php foreach ( $rows as $v ) : ?>
					<article class="pdm-panel pdm-vcard">
						<div class="pdm-vcard__top">
							<span class="pdm-avatar" aria-hidden="true"><?php echo esc_html( pdm_admin_initials( $v['name'] ) ); ?></span>
							<div class="pdm-vcard__who">
								<h3><?php echo esc_html( $v['name'] ); ?></h3>
								<p class="pdm-vcard__meta">
									<?php
									echo esc_html(
										implode(
											' · ',
											array_filter(
												array(
													$v['town'],
													/* translators: %d: age */
													$v['age'] ? sprintf( __( 'age %d', 'padmalaya-core' ), $v['age'] ) : '',
													wp_date( 'j M Y', strtotime( $v['signed_up'] ) ),
													'app' === $v['source'] ? __( 'app', 'padmalaya-core' ) : __( 'website', 'padmalaya-core' ),
												)
											)
										)
									);
									?>
								</p>
							</div>
							<?php echo pdm_admin_pill( $statuses[ $v['status'] ], $tones[ $v['status'] ][0], $tones[ $v['status'] ][1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</div>
						<p class="pdm-vcard__row">
							<a class="pdm-tel" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $v['phone'] ) ); ?>"><span class="dashicons dashicons-phone" aria-hidden="true"></span><?php echo esc_html( $v['phone'] ); ?></a>
							<?php $digits = preg_replace( '/\D/', '', $v['phone'] ); ?>
							<?php if ( strlen( $digits ) >= 10 ) : ?>
								<a class="pdm-tel" href="<?php echo esc_url( 'https://wa.me/91' . substr( $digits, -10 ) ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-format-chat" aria-hidden="true"></span>WhatsApp</a>
							<?php endif; ?>
							<?php if ( $v['email'] ) : ?>
								<a class="pdm-tel" href="mailto:<?php echo esc_attr( $v['email'] ); ?>"><span class="dashicons dashicons-email" aria-hidden="true"></span><?php echo esc_html( $v['email'] ); ?></a>
							<?php endif; ?>
						</p>
						<div><?php foreach ( $v['interests'] as $i ) : ?><span class="pdm-tag"><?php echo esc_html( $i['label'] ); ?></span><?php endforeach; ?></div>
						<?php if ( $v['availability'] ) : ?>
							<p class="pdm-vcard__row"><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span><span><?php echo esc_html( implode( ', ', array_column( $v['availability'], 'label' ) ) ); ?></span></p>
						<?php endif; ?>
						<?php if ( $v['message'] ) : ?>
							<p class="pdm-vcard__message"><?php echo esc_html( $v['message'] ); ?></p>
						<?php endif; ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'pdm_volunteer_' . $v['id'] ); ?>
							<input type="hidden" name="action" value="pdm_volunteer_update">
							<input type="hidden" name="id" value="<?php echo (int) $v['id']; ?>">
							<textarea name="note" rows="2" placeholder="<?php esc_attr_e( 'Office note, e.g. called on 22 Dec, coming for Angarki', 'padmalaya-core' ); ?>" aria-label="<?php esc_attr_e( 'Office note', 'padmalaya-core' ); ?>"><?php echo esc_textarea( $v['note'] ); ?></textarea>
							<div class="pdm-vcard__actions">
								<select name="status" aria-label="<?php esc_attr_e( 'Status', 'padmalaya-core' ); ?>">
									<?php foreach ( $statuses as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $v['status'], $key ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
								<button class="button button-primary button-small"><?php esc_html_e( 'Save', 'padmalaya-core' ); ?></button>
								<button class="button button-small button-link-delete" name="delete" value="1" onclick="return confirm('<?php echo esc_js( __( 'Remove this volunteer and their details?', 'padmalaya-core' ) ); ?>')"><?php esc_html_e( 'Remove', 'padmalaya-core' ); ?></button>
							</div>
						</form>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

add_action(
	'admin_post_pdm_volunteer_update',
	static function () {
		$id = absint( $_POST['id'] ?? 0 );
		if ( ! current_user_can( PDM_VOLUNTEER_CAP ) || ! check_admin_referer( 'pdm_volunteer_' . $id ) || 'pdm_volunteer' !== get_post_type( $id ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'padmalaya-core' ), 403 );
		}
		if ( ! empty( $_POST['delete'] ) ) {
			wp_delete_post( $id, true );
		} else {
			pdm_volunteer_update( $id, sanitize_key( wp_unslash( $_POST['status'] ?? '' ) ), (string) wp_unslash( $_POST['note'] ?? '' ) );
		}
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'admin.php?page=pdm-volunteers' ) );
		exit;
	}
);

add_action(
	'admin_post_pdm_volunteers_csv',
	static function () {
		if ( ! current_user_can( PDM_VOLUNTEER_CAP ) || ! check_admin_referer( 'pdm_volunteers_csv' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'padmalaya-core' ), 403 );
		}
		$f        = pdm_volunteer_filters();
		$statuses = pdm_volunteer_statuses();
		$rows     = array();
		foreach ( pdm_volunteer_ids( $f['status'], $f['interest'], $f['s'] ) as $id ) {
			$v      = pdm_volunteer_data( $id );
			$rows[] = array(
				wp_date( 'Y-m-d', strtotime( $v['signed_up'] ) ),
				$v['name'],
				$v['phone'],
				$v['email'],
				$v['town'],
				$v['age'] ?: '',
				implode( ', ', array_column( $v['interests'], 'label' ) ),
				implode( ', ', array_column( $v['availability'], 'label' ) ),
				$v['message'],
				$statuses[ $v['status'] ],
				$v['note'],
				$v['source'],
			);
		}
		pdm_send_volunteer_csv( $rows );
	}
);

/** CSV without depending on WooCommerce (pdm_send_csv lives in the seva module). */
function pdm_send_volunteer_csv( array $rows ): void {
	$header = array( 'Signed up', 'Name', 'Mobile', 'Email', 'Town / village', 'Age', 'Would like to help with', 'Can come', 'Message', 'Status', 'Office note', 'From' );
	if ( function_exists( 'pdm_send_csv' ) ) {
		pdm_send_csv( 'volunteers-' . wp_date( 'Y-m-d' ) . '.csv', $header, $rows );
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="volunteers-' . wp_date( 'Y-m-d' ) . '.csv"' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, $header );
	foreach ( $rows as $row ) {
		fputcsv( $out, array_map( static fn( $v ) => is_string( $v ) && preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v, $row ) );
	}
	fclose( $out );
	exit;
}
