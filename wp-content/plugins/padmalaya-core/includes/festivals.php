<?php
/**
 * Festival calendar: a "pdm_festival" post per Sankashti or utsav, with its
 * date, kind and (for Sankashti) moonrise time. Staff manage these under
 * Padmalaya → Festivals.
 */

defined( 'ABSPATH' ) || exit;

const PDM_FESTIVAL_KINDS = array( 'sankashti', 'festival' );

add_action( 'init', 'pdm_register_festival_post_type' );

function pdm_register_festival_post_type(): void {
	register_post_type(
		'pdm_festival',
		array(
			'labels'       => array(
				'name'               => __( 'Festivals', 'padmalaya-core' ),
				'singular_name'      => __( 'Festival', 'padmalaya-core' ),
				'add_new'            => __( 'Add festival', 'padmalaya-core' ),
				'add_new_item'       => __( 'Add festival or Sankashti', 'padmalaya-core' ),
				'edit_item'          => __( 'Edit festival', 'padmalaya-core' ),
				'all_items'          => __( 'Festivals', 'padmalaya-core' ),
				'search_items'       => __( 'Search festivals', 'padmalaya-core' ),
				'not_found'          => __( 'No festivals yet.', 'padmalaya-core' ),
				'not_found_in_trash' => __( 'No festivals in the bin.', 'padmalaya-core' ),
			),
			'public'       => true,
			'has_archive'  => false,
			'rewrite'      => array( 'slug' => 'festival', 'with_front' => false ),
			'menu_icon'    => 'dashicons-calendar-alt',
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
			'show_in_rest' => true,
			'show_in_menu' => 'padmalaya',
		)
	);

	$meta = array(
		'_pdm_date'     => 'pdm_sanitize_date',
		'_pdm_kind'     => 'pdm_sanitize_kind',
		'_pdm_moonrise' => 'pdm_sanitize_time_or_empty',
	);
	foreach ( $meta as $key => $sanitize ) {
		register_post_meta(
			'pdm_festival',
			$key,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => $sanitize,
				'auth_callback'     => static fn() => current_user_can( 'edit_posts' ),
			)
		);
	}
}

function pdm_sanitize_date( $value ): string {
	$value = is_string( $value ) ? trim( $value ) : '';
	$dt    = DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
	return ( $dt && $dt->format( 'Y-m-d' ) === $value ) ? $value : '';
}

function pdm_sanitize_kind( $value ): string {
	return in_array( $value, PDM_FESTIVAL_KINDS, true ) ? $value : 'festival';
}

function pdm_sanitize_time_or_empty( $value ): string {
	return pdm_is_time( $value ) ? $value : '';
}

/** Normalised data for one festival post. */
function pdm_festival_data( WP_Post $post ): array {
	$date = (string) get_post_meta( $post->ID, '_pdm_date', true );
	$kind = pdm_sanitize_kind( get_post_meta( $post->ID, '_pdm_kind', true ) );
	$dt   = $date ? DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() ) : false;
	$ts   = $dt ? $dt->getTimestamp() : 0;

	return array(
		'id'         => $post->ID,
		'title'      => get_the_title( $post ),
		'url'        => get_permalink( $post ),
		'excerpt'    => has_excerpt( $post ) ? get_the_excerpt( $post ) : '',
		'date'       => $date,
		'timestamp'  => $ts,
		'kind'       => $kind,
		// Angarki = a Sankashti Chaturthi that falls on a Tuesday.
		'is_angarki' => 'sankashti' === $kind && $ts && '2' === wp_date( 'w', $ts ),
		'moonrise'   => (string) get_post_meta( $post->ID, '_pdm_moonrise', true ),
	);
}

/**
 * Upcoming festivals from today (site timezone), soonest first.
 *
 * @return array[] Each item as returned by pdm_festival_data().
 */
function pdm_upcoming_festivals( int $count = 4, string $kind = '' ): array {
	$meta_query = array(
		'pdm_date' => array(
			'key'     => '_pdm_date',
			'value'   => wp_date( 'Y-m-d' ),
			'compare' => '>=',
			'type'    => 'DATE',
		),
	);
	if ( $kind ) {
		$meta_query[] = array( 'key' => '_pdm_kind', 'value' => $kind );
	}

	$query = new WP_Query(
		array(
			'post_type'      => 'pdm_festival',
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, $count ),
			'meta_query'     => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => array( 'pdm_date' => 'ASC' ),
			'no_found_rows'  => true,
		)
	);

	return array_map( 'pdm_festival_data', $query->posts );
}

/* ---------- Admin: date / kind / moonrise box ---------- */

add_action(
	'add_meta_boxes_pdm_festival',
	static function () {
		add_meta_box( 'pdm_festival_details', __( 'Date & type', 'padmalaya-core' ), 'pdm_festival_meta_box', 'pdm_festival', 'side', 'high' );
	}
);

function pdm_festival_meta_box( WP_Post $post ): void {
	$d = pdm_festival_data( $post );
	wp_nonce_field( 'pdm_festival_save', 'pdm_festival_nonce' );
	?>
	<p>
		<label for="pdm_date"><strong><?php esc_html_e( 'Date', 'padmalaya-core' ); ?></strong></label><br>
		<input type="date" id="pdm_date" name="pdm_date" value="<?php echo esc_attr( $d['date'] ); ?>" required style="width:100%">
	</p>
	<p>
		<label for="pdm_kind"><strong><?php esc_html_e( 'Type', 'padmalaya-core' ); ?></strong></label><br>
		<select id="pdm_kind" name="pdm_kind" style="width:100%">
			<option value="sankashti" <?php selected( $d['kind'], 'sankashti' ); ?>><?php esc_html_e( 'Sankashti Chaturthi', 'padmalaya-core' ); ?></option>
			<option value="festival" <?php selected( $d['kind'], 'festival' ); ?>><?php esc_html_e( 'Festival / Utsav', 'padmalaya-core' ); ?></option>
		</select>
	</p>
	<p>
		<label for="pdm_moonrise"><strong><?php esc_html_e( 'Moonrise (chandrodaya)', 'padmalaya-core' ); ?></strong></label><br>
		<input type="time" id="pdm_moonrise" name="pdm_moonrise" value="<?php echo esc_attr( $d['moonrise'] ); ?>" style="width:100%">
		<span class="description"><?php esc_html_e( 'For Sankashti: when devotees can break the fast. Leave empty if not known.', 'padmalaya-core' ); ?></span>
	</p>
	<?php if ( $d['is_angarki'] ) : ?>
		<p><strong><?php esc_html_e( 'This is an Angarki Chaturthi (falls on a Tuesday).', 'padmalaya-core' ); ?></strong></p>
	<?php endif; ?>
	<?php
}

add_action(
	'save_post_pdm_festival',
	static function ( int $post_id ) {
		if ( ! isset( $_POST['pdm_festival_nonce'] )
			|| ! wp_verify_nonce( sanitize_key( $_POST['pdm_festival_nonce'] ), 'pdm_festival_save' )
			|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
			|| ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_pdm_date', pdm_sanitize_date( wp_unslash( $_POST['pdm_date'] ?? '' ) ) );
		update_post_meta( $post_id, '_pdm_kind', pdm_sanitize_kind( wp_unslash( $_POST['pdm_kind'] ?? '' ) ) );
		update_post_meta( $post_id, '_pdm_moonrise', pdm_sanitize_time_or_empty( wp_unslash( $_POST['pdm_moonrise'] ?? '' ) ) );
	}
);

/* ---------- Admin list: date and type columns, sorted by date ---------- */

add_filter(
	'manage_pdm_festival_posts_columns',
	static function ( array $cols ) {
		$new = array();
		foreach ( $cols as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['pdm_date'] = __( 'Festival date', 'padmalaya-core' );
				$new['pdm_kind'] = __( 'Type', 'padmalaya-core' );
			}
		}
		unset( $new['date'] );
		return $new;
	}
);

add_action(
	'manage_pdm_festival_posts_custom_column',
	static function ( string $col, int $post_id ) {
		$d = pdm_festival_data( get_post( $post_id ) );
		if ( 'pdm_date' === $col ) {
			echo $d['timestamp'] ? esc_html( wp_date( 'D, j M Y', $d['timestamp'] ) ) : '—';
		} elseif ( 'pdm_kind' === $col ) {
			if ( 'sankashti' === $d['kind'] ) {
				echo $d['is_angarki'] // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in pdm_admin_pill
					? pdm_admin_pill( __( 'Angarki Sankashti', 'padmalaya-core' ), 'maroon', 'star-filled' )
					: pdm_admin_pill( __( 'Sankashti', 'padmalaya-core' ), 'saffron', 'marker' );
			} else {
				echo pdm_admin_pill( __( 'Festival', 'padmalaya-core' ), 'gold', 'buddicons-community' ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}
	},
	10,
	2
);

add_filter( 'manage_edit-pdm_festival_sortable_columns', static fn( $cols ) => $cols + array( 'pdm_date' => 'pdm_date' ) );

add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'pdm_festival' !== $q->get( 'post_type' ) ) {
			return;
		}
		$orderby = $q->get( 'orderby' );
		if ( ! $orderby || 'pdm_date' === $orderby ) {
			$q->set( 'meta_key', '_pdm_date' );
			$q->set( 'orderby', 'meta_value' );
			if ( ! isset( $_GET['order'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$q->set( 'order', 'ASC' );
			}
		}
	}
);

/* ---------- Front end: show the date on a single festival page ---------- */

add_filter(
	'the_content',
	static function ( string $content ) {
		if ( ! is_singular( 'pdm_festival' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		return pdm_render_festival_facts( pdm_festival_data( get_post() ) ) . $content;
	}
);

function pdm_render_festival_facts( array $d ): string {
	if ( ! $d['timestamp'] ) {
		return '';
	}
	$items = array( '<li><strong>' . esc_html__( 'Date', 'padmalaya-core' ) . ':</strong> ' . esc_html( wp_date( 'l, j F Y', $d['timestamp'] ) ) . '</li>' );
	if ( $d['moonrise'] ) {
		$items[] = '<li><strong>' . esc_html__( 'Moonrise', 'padmalaya-core' ) . ':</strong> ' . esc_html( pdm_format_time( $d['moonrise'] ) ) . '</li>';
	}
	if ( $d['is_angarki'] ) {
		$items[] = '<li>' . esc_html__( 'Angarki Chaturthi: a Sankashti that falls on a Tuesday, especially auspicious for Ganesh devotees.', 'padmalaya-core' ) . '</li>';
	}
	return '<ul class="pdm-fest-facts">' . implode( '', $items ) . '</ul>';
}
