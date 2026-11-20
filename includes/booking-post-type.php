<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Register the 'booking' custom post type.
 * Bookings are created programmatically via AJAX — no public front-end.
 */
function enroute_register_booking_post_type() {
    register_post_type( 'enroute_booking', [
        'labels' => [
            'name'               => __( 'Buchungsanfragen',        'enroute_offers' ),
            'singular_name'      => __( 'Buchungsanfrage',         'enroute_offers' ),
            'add_new'            => __( 'Neu',                     'enroute_offers' ),
            'add_new_item'       => __( 'Neue Buchungsanfrage',     'enroute_offers' ),
            'edit_item'          => __( 'Buchungsanfrage bearbeiten','enroute_offers' ),
            'view_item'          => __( 'Buchungsanfrage ansehen',  'enroute_offers' ),
            'search_items'       => __( 'Buchungsanfragen suchen',  'enroute_offers' ),
            'not_found'          => __( 'Keine Buchungsanfragen',   'enroute_offers' ),
            'not_found_in_trash' => __( 'Keine Buchungsanfragen im Papierkorb', 'enroute_offers' ),
            'menu_name'          => __( 'Buchungsanfragen',         'enroute_offers' ),
            'all_items'          => __( 'Alle Buchungsanfragen',    'enroute_offers' ),
        ],
        'public'            => false,
        'show_ui'           => true,
        'show_in_menu'      => 'edit.php?post_type=offer',  // submenu under Offers
        'supports'          => [ 'title' ],
        'capability_type'   => 'post',
        'map_meta_cap'      => true,
        'show_in_rest'      => false,
    ]);
}
add_action( 'init', 'enroute_register_booking_post_type' );

/**
 * Add meta boxes to display booking details in admin.
 */
add_action( 'add_meta_boxes', function() {
    // Durchführungsdatum: set by admins once the date is fixed
    add_meta_box(
        'enroute_booking_event_date',
        __( 'Durchführungsdatum', 'enroute_offers' ),
        'enroute_booking_event_date_meta_box',
        'enroute_booking',
        'side',
        'high'
    );
    add_meta_box(
        'enroute_booking_details',
        __( 'Buchungsdetails', 'enroute_offers' ),
        'enroute_booking_details_meta_box',
        'enroute_booking',
        'normal',
        'high'
    );
});

/** "05.11.2026 14:00" from the Durchführungsdatum fields, '' if not set. */
function enroute_booking_event_date_text( int $booking_id ): string {
    $d = enroute_format_date( get_post_meta( $booking_id, '_booking_event_date', true ) );
    $t = (string) get_post_meta( $booking_id, '_booking_event_time', true );
    return $d !== '' ? trim( "$d $t" ) : '';
}

function enroute_booking_event_date_meta_box( $post ) {
    wp_nonce_field( 'enroute_booking_event_date', 'enroute_booking_event_date_nonce' );
    $date = get_post_meta( $post->ID, '_booking_event_date', true );
    $time = get_post_meta( $post->ID, '_booking_event_time', true );
    ?>
    <p>
        <label for="booking_event_date"><strong><?php esc_html_e( 'Datum', 'enroute_offers' ); ?></strong></label><br>
        <input type="date" id="booking_event_date" name="booking_event_date" value="<?php echo esc_attr( $date ); ?>" style="width:100%;">
    </p>
    <p>
        <label for="booking_event_time"><strong><?php esc_html_e( 'Uhrzeit', 'enroute_offers' ); ?></strong></label><br>
        <input type="time" id="booking_event_time" name="booking_event_time" value="<?php echo esc_attr( $time ); ?>" style="width:100%;">
    </p>
    <p class="description"><?php esc_html_e( 'Eintragen, sobald der Termin feststeht. Wird dem Benutzer in seinem Konto anstelle des Wunschdatums angezeigt.', 'enroute_offers' ); ?></p>
    <?php
}

add_action( 'save_post_enroute_booking', function( int $post_id ) {
    if ( ! isset( $_POST['enroute_booking_event_date_nonce'] ) || ! wp_verify_nonce( $_POST['enroute_booking_event_date_nonce'], 'enroute_booking_event_date' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;
    $date = sanitize_text_field( wp_unslash( $_POST['booking_event_date'] ?? '' ) );
    $time = sanitize_text_field( wp_unslash( $_POST['booking_event_time'] ?? '' ) );
    update_post_meta( $post_id, '_booking_event_date', preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '' );
    update_post_meta( $post_id, '_booking_event_time', preg_match( '/^\d{2}:\d{2}$/', $time ) ? $time : '' );
} );

function enroute_booking_details_meta_box( $post ) {
    $fields = [
        '_booking_offer_id'       => __( 'Angebot (ID)',      'enroute_offers' ),
        '_booking_offer_title'    => __( 'Angebot',           'enroute_offers' ),
        '_booking_salutation'     => __( 'Anrede',            'enroute_offers' ),
        '_booking_institution'    => __( 'Institution',       'enroute_offers' ),
        '_booking_first_name'     => __( 'Vorname',           'enroute_offers' ),
        '_booking_last_name'      => __( 'Nachname',          'enroute_offers' ),
        '_booking_street'         => __( 'Strasse',           'enroute_offers' ),
        '_booking_zip'            => __( 'PLZ',               'enroute_offers' ),
        '_booking_place'          => __( 'Ort',               'enroute_offers' ),
        '_booking_email'          => __( 'E-Mail',            'enroute_offers' ),
        '_booking_phone'          => __( 'Telefon',           'enroute_offers' ),
        '_booking_date_1'         => __( 'Wunschdatum',       'enroute_offers' ),
        '_booking_time_1'         => __( 'Wunschzeit',        'enroute_offers' ),
        '_booking_date_2'         => __( 'Ersatzdatum',       'enroute_offers' ),
        '_booking_time_2'         => __( 'Ersatzzeit',        'enroute_offers' ),
        '_booking_persons_under16'    => __( 'Anzahl Personen unter 16 Jahren', 'enroute_offers' ),
        '_booking_persons_over16'     => __( 'Anzahl Personen über 16 Jahren',  'enroute_offers' ),
        '_booking_persons_companions' => __( 'Anzahl Begleitpersonen',          'enroute_offers' ),
        '_booking_persons'        => __( 'Anzahl Personen (total)', 'enroute_offers' ),
        '_booking_remarks'        => __( 'Weitere Angaben',   'enroute_offers' ),
        '_booking_submitted'      => __( 'Eingereicht am',    'enroute_offers' ),
    ];

    echo '<table class="form-table" style="margin:0;">';
    foreach ( $fields as $key => $label ) {
        $value = get_post_meta( $post->ID, $key, true );
        if ( $value === '' || $value === false ) continue;
        if ( in_array( $key, [ '_booking_date_1', '_booking_date_2' ], true ) ) $value = enroute_format_date( $value );
        echo '<tr>';
        echo '<th style="width:160px;padding:6px 10px;font-weight:600;">' . esc_html( $label ) . '</th>';
        echo '<td style="padding:6px 10px;">' . nl2br( esc_html( $value ) ) . '</td>';
        echo '</tr>';
    }
    // User Pass: choice + the user's pass (logged-in bookings only)
    $up = enroute_booking_userpass_info( (int) $post->ID );
    if ( $up['use'] !== '' || $up['pass'] !== '' || $up['requested'] !== '' ) {
        $use_text = $up['legacy'] ? __( 'unbekannt (Buchung vor dem Update, die Wahl wurde damals nicht gespeichert)', 'enroute_offers' )
                  : ( $up['use'] === '1' ? __( 'Ja', 'enroute_offers' ) : __( 'Nein', 'enroute_offers' ) );
        echo '<tr><th style="width:160px;padding:6px 10px;font-weight:600;">' . esc_html__( 'User Pass verwenden', 'enroute_offers' ) . '</th>';
        echo '<td style="padding:6px 10px;">' . esc_html( $use_text ) . '</td></tr>';

        echo '<tr><th style="width:160px;padding:6px 10px;font-weight:600;">' . esc_html__( 'User Pass des Benutzers', 'enroute_offers' ) . '</th><td style="padding:6px 10px;">';
        if ( $up['pass'] !== '' ) {
            $pass_edit = $up['pass_id'] ? get_edit_post_link( $up['pass_id'] ) : '';
            echo $pass_edit ? '<a href="' . esc_url( $pass_edit ) . '">' . esc_html( $up['pass'] ) . '</a>' : esc_html( $up['pass'] );
            echo '<br><small style="color:#666;">' . ( $up['legacy'] ? esc_html__( 'aktueller Stand', 'enroute_offers' ) : esc_html__( 'Stand bei der Buchung', 'enroute_offers' ) ) . '</small>';
        } else {
            echo '–';
        }
        echo '</td></tr>';

        if ( $up['requested'] !== '' ) {
            echo '<tr><th style="width:160px;padding:6px 10px;font-weight:600;">' . esc_html__( 'Neuer User Pass angefragt', 'enroute_offers' ) . '</th>';
            echo '<td style="padding:6px 10px;">' . esc_html( $up['requested'] ) . '</td></tr>';
        }
    }
    echo '</table>';

    // Link to the offer
    $offer_id = get_post_meta( $post->ID, '_booking_offer_id', true );
    if ( $offer_id ) {
        $edit_url = get_edit_post_link( $offer_id );
        $view_url = get_permalink( $offer_id );
        echo '<p style="margin-top:1em;">';
        if ( $edit_url ) echo '<a href="' . esc_url( $edit_url ) . '" class="button button-small">' . esc_html__( 'Angebot bearbeiten', 'enroute_offers' ) . '</a> ';
        if ( $view_url ) echo '<a href="' . esc_url( $view_url ) . '" class="button button-small" target="_blank">' . esc_html__( 'Angebot ansehen', 'enroute_offers' ) . '</a>';
        echo '</p>';
    }
}

/**
 * Customise the booking list table columns.
 */
add_filter( 'manage_enroute_booking_posts_columns', function( $cols ) {
    return [
        'cb'                   => $cols['cb'],
        'title'                => __( 'Buchungsanfrage',   'enroute_offers' ),
        'booking_offer'        => __( 'Angebot',           'enroute_offers' ),
        'booking_contact'      => __( 'Kontakt',           'enroute_offers' ),
        'booking_date1'        => __( 'Wunschdatum',       'enroute_offers' ),
        'booking_event_date'   => __( 'Durchführungsdatum', 'enroute_offers' ),
        'booking_persons'      => __( 'Personen',          'enroute_offers' ),
        'booking_userpass'     => __( 'User Pass',         'enroute_offers' ),
        'date'                 => __( 'Eingereicht',       'enroute_offers' ),
    ];
});

add_action( 'manage_enroute_booking_posts_custom_column', function( $col, $post_id ) {
    switch ( $col ) {
        case 'booking_offer':
            echo esc_html( get_post_meta( $post_id, '_booking_offer_title', true ) );
            break;
        case 'booking_contact':
            $first = get_post_meta( $post_id, '_booking_first_name', true );
            $last  = get_post_meta( $post_id, '_booking_last_name', true );
            $email = get_post_meta( $post_id, '_booking_email', true );
            echo esc_html( trim( "$first $last" ) );
            if ( $email ) echo '<br><a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>';
            break;
        case 'booking_date1':
            $d = enroute_format_date( get_post_meta( $post_id, '_booking_date_1', true ) );
            $t = get_post_meta( $post_id, '_booking_time_1', true );
            echo esc_html( trim( "$d $t" ) );
            break;
        case 'booking_event_date':
            $ed = enroute_booking_event_date_text( (int) $post_id );
            echo $ed !== '' ? '<strong>' . esc_html( $ed ) . '</strong>' : '<span style="color:#999;">–</span>';
            break;
        case 'booking_persons':
            echo esc_html( get_post_meta( $post_id, '_booking_persons', true ) );
            $u = get_post_meta( $post_id, '_booking_persons_under16', true );
            $o = get_post_meta( $post_id, '_booking_persons_over16', true );
            $b = get_post_meta( $post_id, '_booking_persons_companions', true );
            if ( $u !== '' || $o !== '' || $b !== '' ) {
                echo '<br><small style="color:#666;">'
                    . esc_html( sprintf( '%s: %s · %s: %s · %s: %s',
                        __( '<16', 'enroute_offers' ), $u === '' ? '–' : $u,
                        __( '>16', 'enroute_offers' ), $o === '' ? '–' : $o,
                        __( 'Begl.', 'enroute_offers' ), $b === '' ? '–' : $b ) )
                    . '</small>';
            }
            break;
        case 'booking_userpass':
            // Pass of the user if he chose to use it; else a newly requested pass; else –
            $up = enroute_booking_userpass_info( (int) $post_id );
            if ( $up['legacy'] ) {
                // Old booking: choice unknown, user's current pass
                $pass_edit = $up['pass_id'] ? get_edit_post_link( $up['pass_id'] ) : '';
                echo $pass_edit ? '<a href="' . esc_url( $pass_edit ) . '">' . esc_html( $up['pass'] ) . '</a>' : esc_html( $up['pass'] );
                echo '<br><small style="color:#666;">' . esc_html__( 'aktueller Stand, Wahl unbekannt', 'enroute_offers' ) . '</small>';
            } elseif ( $up['use'] === '1' ) {
                $pass_edit = $up['pass_id'] ? get_edit_post_link( $up['pass_id'] ) : '';
                echo $pass_edit ? '<a href="' . esc_url( $pass_edit ) . '">' . esc_html( $up['pass'] ) . '</a>' : esc_html( $up['pass'] ?: __( 'Ja', 'enroute_offers' ) );
            } elseif ( $up['requested'] !== '' ) {
                echo '<small style="color:#666;">' . esc_html__( 'Neu angefragt:', 'enroute_offers' ) . '</small><br>' . esc_html( $up['requested'] );
            } else {
                echo '<span style="color:#999;">–</span>';
            }
            break;
    }
}, 10, 2 );

// Make bookings read-only in admin (no editing of data directly)
add_action( 'edit_form_top', function( $post ) {
    if ( $post->post_type !== 'enroute_booking' ) return;
    echo '<div class="notice notice-info inline" style="margin:10px 0;"><p>'
        . esc_html__( 'Buchungsanfragen sind schreibgeschützt. Daten werden über das Formular gespeichert. Nur das Durchführungsdatum (rechts) kann hier eingetragen werden.', 'enroute_offers' )
        . '</p></div>';
});
