<?php
/**
 * E-mail verification for accounts registered via the Enroute forms.
 *
 * - Registration (with password): the visitor is logged in for this browser
 *   session only and can send ONE booking request (and one user pass booking)
 *   right away, e.g. "register, then book".
 * - A mail with a confirmation link is sent (in the visitor's language).
 * - Until the link is clicked: no login (Enroute forms and wp-login.php) and no
 *   further bookings. The link can be sent again from the login box.
 * - Accounts that existed before (no meta) count as confirmed.
 *
 * User meta: enroute_email_verified ('0' = open), enroute_verify_hash, enroute_verify_expires.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

const ENROUTE_VERIFY_DAYS = 7;

/** Account still waits for the confirmation link. */
function enroute_user_unverified( int $user_id ): bool {
    return $user_id > 0 && get_user_meta( $user_id, 'enroute_email_verified', true ) === '0';
}

/** New token; returns the confirmation URL. */
function enroute_verify_create_link( int $user_id, string $lang = '' ): string {
    $token = wp_generate_password( 32, false, false );
    update_user_meta( $user_id, 'enroute_verify_hash', hash_hmac( 'sha256', $token, wp_salt( 'auth' ) ) );
    update_user_meta( $user_id, 'enroute_verify_expires', time() + ENROUTE_VERIFY_DAYS * DAY_IN_SECONDS );
    // Link to the profile page in the visitor's language (it then shows the result)
    $page = (string) get_option( 'enroute_profile_page_url', '' );
    if ( function_exists( 'enroute_translated_page_url' ) ) $page = enroute_translated_page_url( $page, 'enroute_user_profile', $lang );
    return add_query_arg( [ 'enroute_verify' => $token, 'uid' => $user_id ], $page ?: home_url( '/' ) );
}

/** Language of the visitor (sent by the forms), DE as fallback. */
function enroute_verify_lang( string $lang = '' ): string {
    $lang = sanitize_key( $lang ?: ( $_POST['lang'] ?? '' ) );
    if ( ! $lang && function_exists( 'pll_current_language' ) ) $lang = (string) pll_current_language();
    return in_array( $lang, [ 'de', 'fr', 'it' ], true ) ? $lang : 'de';
}

/** Sends the confirmation mail. */
function enroute_verify_send_mail( int $user_id, string $lang = '' ): bool {
    $user = get_userdata( $user_id );
    if ( ! $user ) return false;
    $lang = enroute_verify_lang( $lang );
    $tr   = fn( string $t ) => function_exists( 'enroute_t' ) ? enroute_t( $t, $lang ) : $t;
    $link = enroute_verify_create_link( $user_id, $lang );
    $name = trim( get_user_meta( $user_id, 'enroute_first_name', true ) . ' ' . get_user_meta( $user_id, 'enroute_last_name', true ) );

    $subject = $tr( 'Bitte bestätigen Sie Ihre E-Mail-Adresse' ) . ' – ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
    $body    = sprintf( $tr( 'Guten Tag %s' ), $name ?: $user->user_email ) . "\n\n"
             . $tr( 'Vielen Dank für Ihre Registrierung. Bitte öffnen Sie diesen Link und klicken Sie auf «E-Mail-Adresse bestätigen»:' ) . "\n"
             . $link . "\n\n"
             . sprintf( $tr( 'Der Link ist %d Tage gültig. Danach können Sie sich mit Ihrer E-Mail-Adresse und Ihrem Passwort anmelden.' ), ENROUTE_VERIFY_DAYS ) . "\n\n"
             . $tr( 'Falls Sie sich nicht registriert haben, können Sie diese E-Mail ignorieren.' );
    return wp_mail( $user->user_email, $subject, $body, [ 'Content-Type: text/plain; charset=UTF-8' ] );
}

/** Registers the mail texts for Polylang / .mo (enroute_t() looks them up by German text). Never called. */
function enroute_verify_strings_for_translation(): void {
    __( 'Bitte bestätigen Sie Ihre E-Mail-Adresse', 'enroute_offers' );
    __( 'Guten Tag %s', 'enroute_offers' );
    __( 'Vielen Dank für Ihre Registrierung. Bitte öffnen Sie diesen Link und klicken Sie auf «E-Mail-Adresse bestätigen»:', 'enroute_offers' );
    __( 'Der Link ist %d Tage gültig. Danach können Sie sich mit Ihrer E-Mail-Adresse und Ihrem Passwort anmelden.', 'enroute_offers' );
    __( 'Falls Sie sich nicht registriert haben, können Sie diese E-Mail ignorieren.', 'enroute_offers' );
}

// ── Confirmation link ────────────────────────────────────────────────────────
// Opening the link (GET) changes nothing: it shows a button "E-Mail-Adresse bestätigen".
// Only the click (POST) confirms. Otherwise mail scanners (e.g. Microsoft 365
// "Safe Links"), which open every link in a mail in advance, would confirm the
// address without the person ever seeing the mail.
add_action( 'template_redirect', function() {
    if ( empty( $_POST['enroute_verify'] ) || empty( $_POST['uid'] ) ) return;
    $user_id = absint( $_POST['uid'] );
    $token   = sanitize_text_field( wp_unslash( $_POST['enroute_verify'] ) );
    $hash    = (string) get_user_meta( $user_id, 'enroute_verify_hash', true );
    $expires = (int) get_user_meta( $user_id, 'enroute_verify_expires', true );

    if ( ! enroute_user_unverified( $user_id ) ) {
        $status = 'done';                                       // already confirmed
    } elseif ( $hash && hash_equals( $hash, hash_hmac( 'sha256', $token, wp_salt( 'auth' ) ) ) && $expires >= time() ) {
        update_user_meta( $user_id, 'enroute_email_verified', '1' );
        delete_user_meta( $user_id, 'enroute_verify_hash' );
        delete_user_meta( $user_id, 'enroute_verify_expires' );
        $status = 'ok';
    } else {
        $status = 'invalid';                                    // wrong or expired link
    }

    // Same page without the token, with the result for the message
    $target = remove_query_arg( [ 'enroute_verify', 'uid', 'enroute_verified' ], ( is_ssl() ? 'https://' : 'http://' ) . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] );
    wp_safe_redirect( add_query_arg( 'enroute_verified', $status, $target ) );
    exit;
} );

// Link opened on a page without the profile / account form: plain confirmation page
add_action( 'template_redirect', function() {
    if ( empty( $_GET['enroute_verify'] ) || empty( $_GET['uid'] ) || ! empty( $_POST ) ) return;
    $post = get_queried_object();
    $content = ( $post instanceof WP_Post ) ? $post->post_content : '';
    if ( has_shortcode( $content, 'enroute_user_profile' ) || has_shortcode( $content, 'enroute_account' ) ) return;
    wp_die( enroute_verify_notice_html(), esc_html__( 'Bitte bestätigen Sie Ihre E-Mail-Adresse', 'enroute_offers' ), [ 'response' => 200 ] );
}, 20 );

/** Message on the profile / login page: confirm button (link opened) or the result. */
function enroute_verify_notice_html(): string {
    // Link from the mail opened → button that confirms (POST)
    if ( ! empty( $_GET['enroute_verify'] ) && ! empty( $_GET['uid'] ) ) {
        return '<form method="post" style="margin-bottom:1rem; padding:0.75rem 1rem; background:#fffbeb; border:1px solid #fcd34d; color:#92400e; font-size:0.9rem;">'
            . '<p style="margin:0 0 0.6rem;">' . esc_html__( 'Bitte klicken Sie auf den Button, um Ihre E-Mail-Adresse zu bestätigen.', 'enroute_offers' ) . '</p>'
            . '<input type="hidden" name="enroute_verify" value="' . esc_attr( sanitize_text_field( wp_unslash( $_GET['enroute_verify'] ) ) ) . '">'
            . '<input type="hidden" name="uid" value="' . (int) $_GET['uid'] . '">'
            . '<button type="submit" style="padding:0.5rem 1.25rem; background:#111; color:#fff; border:none; font-size:0.9rem; cursor:pointer;">' . esc_html__( 'E-Mail-Adresse bestätigen', 'enroute_offers' ) . '</button>'
            . '</form>';
    }
    $status = sanitize_key( $_GET['enroute_verified'] ?? '' );
    if ( ! $status ) return '';
    $ok   = in_array( $status, [ 'ok', 'done' ], true );
    $text = $ok
        ? __( 'Ihre E-Mail-Adresse ist bestätigt. Sie können sich jetzt anmelden.', 'enroute_offers' )
        : __( 'Der Bestätigungslink ist ungültig oder abgelaufen. Bitte melden Sie sich an – Sie können den Link dort erneut anfordern.', 'enroute_offers' );
    $style = $ok ? 'background:#d4edda; border:1px solid #c3e6cb; color:#155724;' : 'background:#fef2f2; border:1px solid #fca5a5; color:#991b1b;';
    return '<div style="margin-bottom:1rem; padding:0.75rem 1rem; font-size:0.9rem; ' . $style . '">' . esc_html( $text ) . '</div>';
}

// ── No login before confirmation (also wp-login.php) ─────────────────────────
add_filter( 'authenticate', function( $user ) {
    if ( $user instanceof WP_User && enroute_user_unverified( $user->ID ) ) {
        return new WP_Error( 'enroute_unverified', __( 'Bitte bestätigen Sie zuerst Ihre E-Mail-Adresse über den Link in der E-Mail, die wir Ihnen geschickt haben.', 'enroute_offers' ) );
    }
    return $user;
}, 99 );

// ── Send the link again (from the login box) ─────────────────────────────────
add_action( 'wp_ajax_nopriv_enroute_resend_verification', 'enroute_handle_resend_verification' );
add_action( 'wp_ajax_enroute_resend_verification',        'enroute_handle_resend_verification' );

function enroute_handle_resend_verification(): void {
    check_ajax_referer( 'enroute_user_nonce', 'nonce' );
    $login = trim( sanitize_text_field( wp_unslash( $_POST['email'] ?? '' ) ) );
    $user  = is_user_logged_in() ? wp_get_current_user()
           : ( is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login ) );
    // Same answer whether the account exists or not; at most one mail per 5 minutes
    if ( $user && enroute_user_unverified( $user->ID ) && ! get_transient( 'enroute_verify_sent_' . $user->ID ) ) {
        enroute_verify_send_mail( $user->ID );
        set_transient( 'enroute_verify_sent_' . $user->ID, 1, 5 * MINUTE_IN_SECONDS );
    }
    wp_send_json_success( [ 'message' => __( 'Falls ein unbestätigtes Konto mit diesen Angaben besteht, wurde der Bestätigungslink erneut gesendet.', 'enroute_offers' ) ] );
}

/**
 * Unconfirmed account: only the first booking request / user pass booking.
 * Returns an error message, or '' if allowed.
 */
function enroute_verify_booking_block( string $post_type, string $user_meta_key ): string {
    $user_id = get_current_user_id();
    if ( ! enroute_user_unverified( $user_id ) ) return '';
    $count = count( get_posts( [
        'post_type'   => $post_type,
        'post_status' => 'any',
        'numberposts' => 1,
        'fields'      => 'ids',
        'meta_query'  => [ [ 'key' => $user_meta_key, 'value' => $user_id ] ],
    ] ) );
    return $count ? __( 'Bitte bestätigen Sie zuerst Ihre E-Mail-Adresse über den Link in der E-Mail, die wir Ihnen geschickt haben. Danach sind weitere Buchungen möglich.', 'enroute_offers' ) : '';
}

/** Added to the success message of a booking / registration while the e-mail is not confirmed. */
function enroute_verify_success_note(): string {
    return enroute_user_unverified( get_current_user_id() )
        ? ' ' . __( 'Bitte bestätigen Sie noch Ihre E-Mail-Adresse über den Link in der E-Mail, die wir Ihnen geschickt haben – erst danach sind weitere Buchungen und eine erneute Anmeldung möglich.', 'enroute_offers' )
        : '';
}

// ── Users list (admin): column "E-Mail bestätigt" ────────────────────────────
add_filter( 'manage_users_columns', function( $cols ) {
    $cols['enroute_verified'] = __( 'E-Mail bestätigt', 'enroute_offers' );
    return $cols;
} );
add_filter( 'manage_users_custom_column', function( $out, $col, $user_id ) {
    if ( $col !== 'enroute_verified' ) return $out;
    return enroute_user_unverified( (int) $user_id )
        ? '<span style="color:#b32d2e;">✗ ' . esc_html__( 'offen', 'enroute_offers' ) . '</span>'
        : '<span style="color:#166534;">✓</span>';
}, 10, 3 );
