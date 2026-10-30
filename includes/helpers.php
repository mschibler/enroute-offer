<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Returns supported languages for the language field.
 */
function enroute_get_languages(): array {
    return [
        'de' => __( 'German',  'enroute_offers' ),
        'fr' => __( 'French',  'enroute_offers' ),
        'it' => __( 'Italian', 'enroute_offers' ),
        'en' => __( 'English', 'enroute_offers' ),
    ];
}

/**
 * Returns weekday options.
 */
function enroute_get_weekdays(): array {
    return [
        'monday'    => __( 'Monday',    'enroute_offers' ),
        'tuesday'   => __( 'Tuesday',   'enroute_offers' ),
        'wednesday' => __( 'Wednesday', 'enroute_offers' ),
        'thursday'  => __( 'Thursday',  'enroute_offers' ),
        'friday'    => __( 'Friday',    'enroute_offers' ),
        'saturday'  => __( 'Saturday',  'enroute_offers' ),
        'sunday'    => __( 'Sunday',    'enroute_offers' ),
    ];
}

/**
 * Returns time of day options.
 */
function enroute_get_times_of_day(): array {
    return [
        'morning'   => __( 'Morning',   'enroute_offers' ),
        'afternoon' => __( 'Afternoon', 'enroute_offers' ),
        'evening'   => __( 'Evening',   'enroute_offers' ),
    ];
}

/**
 * Returns allowed MIME types for the resource file field.
 */
function enroute_allowed_mime_types(): array {
    return [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];
}

/**
 * Returns a file-type icon SVG/emoji by mime type.
 */
function enroute_filetype_icon( string $mime ): string {
    $icons = [
        'application/pdf'  => '<svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-red-600" viewBox="0 0 24 24" fill="currentColor"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm-1 1.5L18.5 9H13V3.5zM8 17v-1h8v1H8zm0-3v-1h8v1H8zm0-3V10h5v1H8z"/></svg>',
        'word'             => '<svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-blue-700" viewBox="0 0 24 24" fill="currentColor"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm-1 1.5L18.5 9H13V3.5zM9 17l-2-7h1.5l1.25 5 1.25-5H12l1.25 5 1.25-5H16l-2 7H9z"/></svg>',
        'excel'            => '<svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-green-700" viewBox="0 0 24 24" fill="currentColor"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm-1 1.5L18.5 9H13V3.5zM8 11h2l1.5 2.5L13 11h2l-2.5 4 2.5 4h-2l-1.5-2.5L10 19H8l2.5-4L8 11z"/></svg>',
        'powerpoint'       => '<svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-orange-600" viewBox="0 0 24 24" fill="currentColor"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm-1 1.5L18.5 9H13V3.5zM9 11h3.5a2.5 2.5 0 010 5H10.5V19H9V11zm1.5 4H12a1 1 0 100-2h-1.5v2z"/></svg>',
        'default'          => '<svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-gray-500" viewBox="0 0 24 24" fill="currentColor"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm-1 1.5L18.5 9H13V3.5z"/></svg>',
    ];

    if ( $mime === 'application/pdf' ) return $icons['application/pdf'];
    if ( str_contains( $mime, 'word' ) )        return $icons['word'];
    if ( str_contains( $mime, 'excel' ) || str_contains( $mime, 'spreadsheet' ) ) return $icons['excel'];
    if ( str_contains( $mime, 'powerpoint' ) || str_contains( $mime, 'presentation' ) ) return $icons['powerpoint'];
    return $icons['default'];
}

// ── Offer status: bookable / active ──────────────────────────────────────────

/** Offer can be booked (checkbox "Bookable"). Unticked or never set = not bookable. */
function enroute_offer_is_bookable( int $offer_id ): bool {
    return get_post_meta( $offer_id, '_offer_bookable', true ) === '1';
}

/** Offer is shown in listings (checkbox "Active"). Never set = active, so existing offers stay visible. */
function enroute_offer_is_active( int $offer_id ): bool {
    return get_post_meta( $offer_id, '_offer_active', true ) !== '0';
}

/** meta_query clause that keeps only active offers. */
function enroute_offer_active_meta_query(): array {
    return [
        'relation' => 'OR',
        [ 'key' => '_offer_active', 'compare' => 'NOT EXISTS' ],
        [ 'key' => '_offer_active', 'value' => '0', 'compare' => '!=' ],
    ];
}

// ── Durchführungsort (offer location) ───────────────────────────────────────

/** Location options for offers. */
function enroute_get_location_types(): array {
    return [
        'station'   => __( 'Adresse der Station', 'enroute_offers' ),
        'other'     => __( 'Andere Adresse', 'enroute_offers' ),
        'classroom' => __( 'Im Schulzimmer', 'enroute_offers' ),
    ];
}

/**
 * Lines to display for an offer's location (Durchführungsort).
 * Station address, other address, or "Im Schulzimmer". Empty array if nothing to show.
 */
function enroute_offer_location_lines( int $offer_id ): array {
    $type = get_post_meta( $offer_id, '_offer_location_type', true ) ?: 'station';

    if ( $type === 'classroom' ) {
        return [ __( 'Im Schulzimmer', 'enroute_offers' ) ];
    }

    if ( $type === 'other' ) {
        $name   = get_post_meta( $offer_id, '_offer_location_name',   true );
        $street = get_post_meta( $offer_id, '_offer_location_street', true );
        $city   = trim( get_post_meta( $offer_id, '_offer_location_zip', true ) . ' ' . get_post_meta( $offer_id, '_offer_location_place', true ) );
    } else {
        $station_id = (int) get_post_meta( $offer_id, '_offer_station', true );
        if ( ! $station_id ) return [];
        $name   = get_the_title( $station_id );
        $street = get_post_meta( $station_id, '_station_address', true );
        $city   = trim( get_post_meta( $station_id, '_station_plz', true ) . ' ' . get_post_meta( $station_id, '_station_place', true ) );
    }

    return array_values( array_filter( [ $name, $street, $city ], fn( $l ) => trim( (string) $l ) !== '' ) );
}

// ── Default colours (Settings → General → Default colors) ────────────────────

/** Default colours 1–5, used when no colour has been saved in the settings. */
function enroute_get_default_colors(): array {
    return [
        1 => '#C9D56B',
        2 => '#F8ED84',
        3 => '#E8AB58',
        4 => '#D4735D',
        5 => '#D0687B',
    ];
}

// ── Texts for JavaScript (Alpine listings) ───────────────────────────────────

/**
 * Decodes HTML entities (e.g. &#8211; → –, &amp; → &) in all texts of a data
 * array before it is handed to JavaScript. WordPress stores typographic
 * characters in titles as entities; Alpine's x-text shows them literally.
 * Safe because x-text and :href/:src never interpret HTML.
 * Keys in $html_keys hold real HTML for x-html and are left unchanged.
 */
function enroute_js_data( $data, array $html_keys = [] ) {
    if ( is_array( $data ) ) {
        foreach ( $data as $key => $value ) {
            if ( is_string( $key ) && in_array( $key, $html_keys, true ) ) continue;
            $data[ $key ] = enroute_js_data( $value, $html_keys );
        }
        return $data;
    }
    return is_string( $data ) ? html_entity_decode( $data, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : $data;
}

// ── Booking: group size ──────────────────────────────────────────────────────

/**
 * Text for the {personen} e-mail placeholder and the backend, e.g.
 * "17 (unter 16 Jahren: 12, über 16 Jahren: 3, Begleitpersonen: 2)".
 * Old bookings with only a total show just the total.
 */
function enroute_booking_persons_summary( $total, $under16 = '', $over16 = '', $companions = '', string $lang = '' ): string {
    // $lang: language of the e-mail this text goes into ('' = current language)
    $tr = fn( string $text ) => ( $lang && function_exists( 'enroute_t' ) ) ? enroute_t( $text, $lang ) : $text;
    $parts = [];
    if ( $under16 !== '' && $under16 !== null )       $parts[] = sprintf( $lang ? $tr( 'unter 16 Jahren: %d' ) : __( 'unter 16 Jahren: %d', 'enroute_offers' ), (int) $under16 );
    if ( $over16 !== '' && $over16 !== null )         $parts[] = sprintf( $lang ? $tr( 'über 16 Jahren: %d' ) : __( 'über 16 Jahren: %d', 'enroute_offers' ), (int) $over16 );
    if ( $companions !== '' && $companions !== null ) $parts[] = sprintf( $lang ? $tr( 'Begleitpersonen: %d' ) : __( 'Begleitpersonen: %d', 'enroute_offers' ), (int) $companions );

    if ( $total === '' || $total === null ) return '';
    return $parts ? $total . ' (' . implode( ', ', $parts ) . ')' : (string) $total;
}



// ── User Pass information of a booking ───────────────────────────────────────

/** "EduPass Midi (gültig bis 31.12.2026, Guthaben: 500)" for a user pass (array from enroute_get_user_passes()). */
function enroute_userpass_label( array $pass, string $lang = '' ): string {
    $tr    = fn( string $text ) => ( $lang && function_exists( 'enroute_t' ) ) ? enroute_t( $text, $lang ) : __( $text, 'enroute_offers' );
    $name  = $pass['pass_type'] ?: $pass['name'];
    $extra = [];
    if ( ! empty( $pass['valid_till_f'] ) ) $extra[] = $tr( 'gültig bis' ) . ' ' . $pass['valid_till_f'];
    if ( ! empty( $pass['uses_credits'] ) && (string) $pass['credit'] !== '' ) $extra[] = $tr( 'Guthaben:' ) . ' ' . $pass['credit'];
    if ( empty( $pass['is_valid'] ) ) $extra[] = $tr( 'nicht mehr gültig' );
    elseif ( empty( $pass['has_credit'] ) ) $extra[] = $tr( 'kein Guthaben mehr' );
    return $name . ( $extra ? ' (' . implode( ', ', $extra ) . ')' : '' );
}

/**
 * User Pass details of a booking:
 * - use:       '1' = wants to use the user pass, '0' = does not, '' = no choice (not logged in / no valid pass)
 * - pass:      label of the user's user pass at booking time ('' if none)
 * - pass_id:   ID of that booked pass
 * - requested: title of a new user pass requested together with the booking ('' if none)
 * - summary:   one line for e-mails / lists, in $lang
 * - legacy:    true for a booking from before the choice was saved: pass = the user's current pass
 */
function enroute_booking_userpass_info( int $booking_id, string $lang = '' ): array {
    $tr        = fn( string $text ) => ( $lang && function_exists( 'enroute_t' ) ) ? enroute_t( $text, $lang ) : __( $text, 'enroute_offers' );
    $use       = (string) get_post_meta( $booking_id, '_booking_use_userpass', true );
    $pass      = (string) get_post_meta( $booking_id, '_booking_userpass_label', true );
    $pass_id   = (int) get_post_meta( $booking_id, '_booking_userpass_id', true );
    $req_id    = (int) get_post_meta( $booking_id, '_booking_userpass_requested', true );
    $requested = $req_id ? html_entity_decode( get_the_title( $req_id ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';

    // E-mails in another language: label of the pass in that language (current state = state at booking time)
    if ( $lang && $pass_id && function_exists( 'enroute_get_user_passes' ) ) {
        foreach ( enroute_get_user_passes( (int) get_post_meta( $booking_id, '_booking_user_id', true ) ) as $up ) {
            if ( (int) $up['id'] === $pass_id ) { $pass = enroute_userpass_label( $up, $lang ); break; }
        }
    }

    // Bookings from before the choice was saved (< 1.4.0): show the user's current pass
    $legacy = false;
    if ( ! metadata_exists( 'post', $booking_id, '_booking_use_userpass' ) && function_exists( 'enroute_get_user_pass' ) ) {
        $uid = (int) get_post_meta( $booking_id, '_booking_user_id', true );
        $cur = $uid ? enroute_get_user_pass( $uid ) : null;
        if ( $cur ) {
            $legacy  = true;
            $pass    = enroute_userpass_label( $cur, $lang );
            $pass_id = (int) $cur['id'];
        }
    }

    if ( $legacy )           $summary = $tr( 'unbekannt' ) . ' – ' . $tr( 'vorhandener User Pass:' ) . ' ' . $pass;
    elseif ( $use === '1' )  $summary = $tr( 'Ja' ) . ( $pass ? ' – ' . $pass : '' );
    elseif ( $requested )    $summary = $tr( 'Neuer User Pass angefragt:' ) . ' ' . $requested;
    elseif ( $pass )         $summary = $tr( 'Nein' ) . ' – ' . $tr( 'vorhandener User Pass:' ) . ' ' . $pass;
    else                     $summary = $tr( 'Nein' );

    return [ 'use' => $use, 'pass' => $pass, 'pass_id' => $pass_id, 'requested' => $requested, 'summary' => $summary, 'legacy' => $legacy ];
}

/**
 * Registers the texts above with Polylang / translation tools (enroute_t() looks
 * them up by their German text). Never called.
 */
function enroute_userpass_strings_for_translation(): void {
    __( 'gültig bis', 'enroute_offers' );
    __( 'Guthaben:', 'enroute_offers' );
    __( 'nicht mehr gültig', 'enroute_offers' );
    __( 'kein Guthaben mehr', 'enroute_offers' );
    __( 'Ja', 'enroute_offers' );
    __( 'Nein', 'enroute_offers' );
    __( 'Neuer User Pass angefragt:', 'enroute_offers' );
    __( 'vorhandener User Pass:', 'enroute_offers' );
    __( 'unbekannt', 'enroute_offers' );
}


/** "2026-11-05" (date field) → "05.11.2026"; other values unchanged. */
function enroute_format_date( $value ): string {
    $value = trim( (string) $value );
    if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ) return "{$m[3]}.{$m[2]}.{$m[1]}";
    return $value;
}

// ── Offer list (admin): column + filter "Active" (like guides; never set = active) ──
add_filter( 'manage_offer_posts_columns', function( array $cols ): array {
    $cols['offer_active'] = __( 'Active', 'enroute_offers' );
    return $cols;
} );

add_action( 'manage_offer_posts_custom_column', function( string $col, int $post_id ): void {
    if ( $col !== 'offer_active' ) return;
    if ( enroute_offer_is_active( $post_id ) ) {
        echo '<span style="color:#166534; font-weight:600;">✓ ' . esc_html__( 'Active', 'enroute_offers' ) . '</span>';
    } else {
        echo '<span style="color:#991b1b;">✗ ' . esc_html__( 'Inactive', 'enroute_offers' ) . '</span>';
    }
}, 10, 2 );

add_action( 'restrict_manage_posts', function( string $post_type ): void {
    if ( $post_type !== 'offer' ) return;
    $selected = $_GET['filter_offer_active'] ?? '';
    ?>
    <select name="filter_offer_active">
        <option value=""><?php esc_html_e( 'All (active &amp; inactive)', 'enroute_offers' ); ?></option>
        <option value="1" <?php selected( $selected, '1' ); ?>><?php esc_html_e( 'Active', 'enroute_offers' ); ?></option>
        <option value="0" <?php selected( $selected, '0' ); ?>><?php esc_html_e( 'Inactive', 'enroute_offers' ); ?></option>
    </select>
    <?php
} );

add_action( 'pre_get_posts', function( WP_Query $query ): void {
    if ( ! is_admin() || ! $query->is_main_query() || $query->get( 'post_type' ) !== 'offer' ) return;
    if ( ! isset( $_GET['filter_offer_active'] ) || $_GET['filter_offer_active'] === '' ) return;
    if ( $_GET['filter_offer_active'] === '1' ) {
        $query->set( 'meta_query', [ enroute_offer_active_meta_query() ] );
    } else {
        $query->set( 'meta_query', [ [ 'key' => '_offer_active', 'value' => '0', 'compare' => '=' ] ] );
    }
} );
