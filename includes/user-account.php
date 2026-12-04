<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// ══════════════════════════════════════════════════════════════════════════════
// USER META HELPERS
// ══════════════════════════════════════════════════════════════════════════════

/**
 * User profile meta fields mapping.
 */
function enroute_user_meta_fields(): array {
    return [
        'enroute_salutation'  => 'sanitize_text_field',
        'enroute_first_name'  => 'sanitize_text_field',
        'enroute_last_name'   => 'sanitize_text_field',
        'enroute_institution' => 'sanitize_text_field',
        'enroute_street'      => 'sanitize_text_field',
        'enroute_zip'         => 'sanitize_text_field',
        'enroute_place'       => 'sanitize_text_field',
        'enroute_phone'       => 'sanitize_text_field',
    ];
}

/**
 * Get all profile meta for a user as array.
 */
function enroute_get_user_profile( int $user_id ): array {
    $data = [ 'email' => get_userdata( $user_id )->user_email ?? '' ];
    foreach ( enroute_user_meta_fields() as $key => $_ ) {
        $data[ $key ] = get_user_meta( $user_id, $key, true ) ?: '';
    }
    return $data;
}

// ══════════════════════════════════════════════════════════════════════════════
// AJAX — LOGIN
// ══════════════════════════════════════════════════════════════════════════════

add_action( 'wp_ajax_nopriv_enroute_login', 'enroute_handle_login' );

function enroute_handle_login(): void {
    check_ajax_referer( 'enroute_user_nonce', 'nonce' );

    // E-mail or username (like the standard WordPress login); field name stays "email"
    $login    = trim( sanitize_text_field( wp_unslash( $_POST['email'] ?? '' ) ) );
    $password = $_POST['password'] ?? '';

    if ( $login === '' || ! $password ) {
        wp_send_json_error( [ 'message' => __( 'Bitte E-Mail oder Benutzername und Passwort eingeben.', 'enroute_offers' ) ] );
    }

    $user = is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login );
    if ( ! $user && is_email( $login ) ) $user = get_user_by( 'login', $login ); // username that looks like an e-mail
    if ( ! $user ) {
        wp_send_json_error( [ 'message' => __( 'Kein Konto mit dieser E-Mail-Adresse oder diesem Benutzernamen gefunden.', 'enroute_offers' ) ] );
    }

    $result = wp_signon( [
        'user_login'    => $user->user_login,
        'user_password' => $password,
        'remember'      => true,
    ], false );

    if ( is_wp_error( $result ) ) {
        if ( $result->get_error_code() === 'enroute_unverified' ) {
            wp_send_json_error( [ 'message' => $result->get_error_message(), 'unverified' => true ] );
        }
        wp_send_json_error( [ 'message' => __( 'Falsches Passwort.', 'enroute_offers' ) ] );
    }

    wp_send_json_success( [
        'message' => __( 'Angemeldet!', 'enroute_offers' ),
        'profile' => enroute_get_user_profile( $result->ID ),
    ] );
}

// ══════════════════════════════════════════════════════════════════════════════
// AJAX — REGISTER
// ══════════════════════════════════════════════════════════════════════════════

/**
 * Registration via the Enroute forms allowed on this site.
 * Own setting (Settings → General), so it works on a multisite where registration
 * is switched off network-wide. Not saved yet → allowed.
 */
function enroute_registration_allowed(): bool {
    return get_option( 'enroute_allow_registration', '1' ) !== '0';
}

add_action( 'wp_ajax_nopriv_enroute_register', 'enroute_handle_register' );

function enroute_handle_register(): void {
    check_ajax_referer( 'enroute_user_nonce', 'nonce' );

    $email      = sanitize_email( $_POST['email']      ?? '' );
    $password   = $_POST['password']                   ?? '';
    $password2  = $_POST['password2']                  ?? '';
    // The registration forms send enroute_first_name / enroute_last_name (first_name / last_name accepted too)
    $first_name = sanitize_text_field( wp_unslash( $_POST['enroute_first_name'] ?? $_POST['first_name'] ?? '' ) );
    $last_name  = sanitize_text_field( wp_unslash( $_POST['enroute_last_name']  ?? $_POST['last_name']  ?? '' ) );

    if ( ! $email || ! $password || ! $first_name || ! $last_name ) {
        wp_send_json_error( [ 'message' => __( 'Bitte alle Pflichtfelder ausfüllen.', 'enroute_offers' ) ] );
    }

    if ( ! is_email( $email ) ) {
        wp_send_json_error( [ 'message' => __( 'Ungültige E-Mail-Adresse.', 'enroute_offers' ) ] );
    }

    if ( strlen( $password ) < 8 ) {
        wp_send_json_error( [ 'message' => __( 'Passwort muss mindestens 8 Zeichen lang sein.', 'enroute_offers' ) ] );
    }

    if ( $password !== $password2 ) {
        wp_send_json_error( [ 'message' => __( 'Passwörter stimmen nicht überein.', 'enroute_offers' ) ] );
    }

    if ( email_exists( $email ) ) {
        wp_send_json_error( [ 'message' => __( 'Diese E-Mail-Adresse ist bereits registriert.', 'enroute_offers' ) ] );
    }

    if ( ! enroute_registration_allowed() ) {
        wp_send_json_error( [ 'message' => __( 'Registrierung ist deaktiviert.', 'enroute_offers' ) ] );
    }

    $user_id = wp_create_user( $email, $password, $email );

    if ( is_wp_error( $user_id ) ) {
        wp_send_json_error( [ 'message' => $user_id->get_error_message() ] );
    }

    // Subscriber of THIS site (in a multisite the new network user is added to this site only)
    if ( is_multisite() ) {
        add_user_to_blog( get_current_blog_id(), $user_id, 'subscriber' );
    } else {
        ( new WP_User( $user_id ) )->set_role( 'subscriber' );
    }

    // Save name
    wp_update_user( [
        'ID'           => $user_id,
        'first_name'   => $first_name,
        'last_name'    => $last_name,
        'display_name' => trim( "$first_name $last_name" ),
    ] );

    // Save profile meta from registration form
    foreach ( enroute_user_meta_fields() as $key => $sanitizer ) {
        if ( isset( $_POST[ $key ] ) ) {
            update_user_meta( $user_id, $key, $sanitizer( $_POST[ $key ] ) );
        }
    }
    // Sync first/last name to meta too
    update_user_meta( $user_id, 'enroute_first_name', $first_name );
    update_user_meta( $user_id, 'enroute_last_name',  $last_name );

    // E-mail still to be confirmed (link in the mail); until then only this browser
    // session (no "remember me") and one booking – see includes/email-verification.php
    update_user_meta( $user_id, 'enroute_email_verified', '0' );
    wp_set_current_user( $user_id );
    wp_set_auth_cookie( $user_id, false );

    // Own mail with confirmation link (instead of the WordPress "set your password" mail)
    enroute_verify_send_mail( $user_id );

    wp_send_json_success( [
        'message' => __( 'Konto erstellt. Bitte bestätigen Sie Ihre E-Mail-Adresse über den Link, den wir Ihnen gesendet haben.', 'enroute_offers' ),
        'profile' => enroute_get_user_profile( $user_id ),
    ] );
}

// ══════════════════════════════════════════════════════════════════════════════
// AJAX — SAVE PROFILE
// ══════════════════════════════════════════════════════════════════════════════

add_action( 'wp_ajax_enroute_save_profile', 'enroute_handle_save_profile' );

function enroute_handle_save_profile(): void {
    check_ajax_referer( 'enroute_user_nonce', 'nonce' );

    if ( ! is_user_logged_in() ) {
        wp_send_json_error( [ 'message' => __( 'Nicht angemeldet.', 'enroute_offers' ) ] );
    }

    $user_id = get_current_user_id();

    foreach ( enroute_user_meta_fields() as $key => $sanitizer ) {
        if ( isset( $_POST[ $key ] ) ) {
            update_user_meta( $user_id, $key, $sanitizer( wp_unslash( $_POST[ $key ] ) ) );
        }
    }

    // Sync name to WP core fields too
    $first = get_user_meta( $user_id, 'enroute_first_name', true );
    $last  = get_user_meta( $user_id, 'enroute_last_name',  true );
    wp_update_user( [
        'ID'           => $user_id,
        'first_name'   => $first,
        'last_name'    => $last,
        'display_name' => trim( "$first $last" ),
    ] );

    wp_send_json_success( [
        'message' => __( 'Profil gespeichert.', 'enroute_offers' ),
        'profile' => enroute_get_user_profile( $user_id ),
    ] );
}

// ══════════════════════════════════════════════════════════════════════════════
// AJAX — LOGOUT
// ══════════════════════════════════════════════════════════════════════════════

add_action( 'wp_ajax_enroute_logout', 'enroute_handle_logout' );

function enroute_handle_logout(): void {
    check_ajax_referer( 'enroute_user_nonce', 'nonce' );
    wp_logout();
    wp_send_json_success( [ 'message' => __( 'Abgemeldet.', 'enroute_offers' ) ] );
}

// ══════════════════════════════════════════════════════════════════════════════
// Pass user state to frontend
// ══════════════════════════════════════════════════════════════════════════════

add_action( 'wp_enqueue_scripts', function() {
    if ( ! wp_script_is( 'enroute-offers-front', 'enqueued' ) ) return;

    $user_data = [ 'loggedIn' => false, 'profile' => [] ];
    if ( is_user_logged_in() ) {
        $user_data = [
            'loggedIn' => true,
            'profile'  => enroute_get_user_profile( get_current_user_id() ),
        ];
    }

    wp_localize_script( 'enroute-offers-front', 'enrouteUserVars', [
        'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
        'nonce'        => wp_create_nonce( 'enroute_user_nonce' ),
        'loggedIn'     => is_user_logged_in(),
        'profile'      => $user_data['profile'],
        'profileUrl'   => get_option( 'enroute_profile_page_url', '' ),
        'userpassUrl'  => get_option( 'enroute_userpass_page_url', '' ),
        'bookingNonce' => wp_create_nonce( 'enroute_booking_nonce' ),
        // Translatable JS strings — translated via Polylang on server, passed to JS
        'i18n'         => [
            'errorGeneric'        => __( 'Ein Fehler ist aufgetreten.', 'enroute_offers' ),
            'errorConnection'     => __( 'Verbindungsfehler. Bitte versuchen Sie es erneut.', 'enroute_offers' ),
            'errorSelectPass'     => __( 'Bitte einen User Pass wählen.', 'enroute_offers' ),
            'errorName'           => __( 'Bitte Vor- und Nachname eingeben.', 'enroute_offers' ),
            'errorNameFull'       => __( 'Bitte geben Sie Vor- und Nachnamen ein.', 'enroute_offers' ),
            'errorEmail'          => __( 'Bitte E-Mail eingeben.', 'enroute_offers' ),
            'errorEmailFull'      => __( 'Bitte geben Sie eine E-Mail-Adresse ein.', 'enroute_offers' ),
            'errorDate'           => __( 'Bitte wählen Sie ein Wunschdatum.', 'enroute_offers' ),
            'errorTime'           => __( 'Bitte geben Sie eine Uhrzeit für das Wunschdatum ein.', 'enroute_offers' ),
            'errorAddress'        => __( 'Bitte geben Sie die Adresse ein (Strasse, PLZ und Ort).', 'enroute_offers' ),
            'errorPersons'        => __( 'Bitte geben Sie die Anzahl Personen an.', 'enroute_offers' ),
            'errorShort'          => __( 'Fehler.', 'enroute_offers' ),
            'resendVerification'  => __( 'Bestätigungslink erneut senden', 'enroute_offers' ),
            'errorRegisterFields' => __( 'Bitte Vorname, Nachname, E-Mail und Passwort ausfüllen.', 'enroute_offers' ),
            'errorPasswordLength' => __( 'Passwort muss mindestens 8 Zeichen lang sein.', 'enroute_offers' ),
            'errorPasswordMatch'  => __( 'Passwörter stimmen nicht überein.', 'enroute_offers' ),
            'errorSalutation'     => __( 'Bitte wählen Sie eine Anrede.', 'enroute_offers' ),
        ],
    ] );
    // Also expose userpass URL globally for booking form
    wp_add_inline_script( 'enroute-offers-front',
        'window.enrouteUserpassUrl = ' . wp_json_encode( get_option( 'enroute_userpass_page_url', '' ) ) . ';',
        'before'
    );
}, 20 );

// ══════════════════════════════════════════════════════════════════════════════
// AJAX — GET PASS SECTION HTML (called after login to refresh the pass UI)
// ══════════════════════════════════════════════════════════════════════════════

add_action( 'wp_ajax_enroute_get_pass_section', 'enroute_handle_get_pass_section' );

function enroute_handle_get_pass_section(): void {
    $post_id      = absint( $_POST['offer_id'] ?? 0 );
    $current_lang = sanitize_key( $_POST['lang'] ?? 'de' );

    // Get user's pass
    $user_pass = is_user_logged_in() ? enroute_get_user_pass( get_current_user_id() ) : null;

    // Get available passes for language
    $pass_args = [
        'post_type'   => 'enroute_userpass',
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby'     => 'title',
        'order'       => 'ASC',
    ];
    // Always filter by language meta field — Polylang is only for translation, not filtering
    $pass_args['meta_query'] = [[ 'key' => '_userpass_language', 'value' => $current_lang, 'compare' => '=' ]];
    $available_passes = get_posts( $pass_args );
    $userpass_url     = get_option( 'enroute_userpass_page_url', '' );

    ob_start();
    $pass_ok        = $user_pass && $user_pass['is_valid'] && $user_pass['has_credit'];
    $pass_expired   = $user_pass && ! $user_pass['is_valid'];
    $pass_no_credit = $user_pass && $user_pass['is_valid'] && ! $user_pass['has_credit'];
    $pass_bad       = $pass_expired || $pass_no_credit;
    $vp_opts        = enroute_userpass_validity_options();

    if ( $pass_ok ) : ?>
        <div style="margin-bottom:1rem; padding:0.75rem 1rem; background:rgba(0,0,0,0.05); border-left:3px solid #2271b1;">
            <label style="display:flex; align-items:flex-start; gap:0.5rem; cursor:pointer;">
                <input type="checkbox" x-model="form.use_userpass" style="margin-top:0.2rem; flex-shrink:0;">
                <span style="font-size:0.875rem;">
                    <?php echo esc_html( sprintf(
                        __( 'User Pass verwenden (%s%s)', 'enroute_offers' ),
                        $user_pass['pass_type'] ?: $user_pass['name'],
                        $user_pass['valid_till_f'] ? ', ' . __( 'gültig bis', 'enroute_offers' ) . ' ' . $user_pass['valid_till_f'] : ''
                    ) ); ?>
                </span>
            </label>
        </div>
    <?php elseif ( $pass_bad || ! empty( $available_passes ) ) : ?>
        <div style="margin-bottom:1rem; padding:0.75rem 1rem; background:rgba(0,0,0,0.05); border-left:3px solid #e5a00d;">
            <?php if ( $pass_no_credit ) : ?>
                <p style="margin:0 0 0.6rem; font-size:0.875rem; font-weight:600; color:#991b1b;">
                    <?php esc_html_e( 'Ihr User Pass hat kein Guthaben mehr. Möchten Sie einen neuen Pass buchen?', 'enroute_offers' ); ?>
                </p>
            <?php elseif ( $pass_expired ) : ?>
                <p style="margin:0 0 0.6rem; font-size:0.875rem; font-weight:600; color:#991b1b;">
                    <?php esc_html_e( 'Ihr User Pass ist nicht mehr gültig. Möchten Sie einen neuen Pass buchen?', 'enroute_offers' ); ?>
                </p>
            <?php else : ?>
                <p style="margin:0 0 0.6rem; font-size:0.875rem; font-weight:600;">
                    <?php esc_html_e( 'Möchten Sie einen User Pass hinzufügen?', 'enroute_offers' ); ?>
                </p>
            <?php endif; ?>
            <?php foreach ( $available_passes as $bp ) :
                $bp_validity = get_post_meta( $bp->ID, '_userpass_validity', true ) ?: '1year';
                $bp_credit_type = get_post_meta( $bp->ID, '_userpass_credit_type', true ) ?: 'flat_rate';
                $bp_credit   = $bp_credit_type === 'credits' ? get_post_meta( $bp->ID, '_userpass_credit', true ) : '';
                $bp_desc     = get_post_meta( $bp->ID, '_userpass_description', true );
                $vp_label    = $vp_opts[ $bp_validity ] ?? $bp_validity;
                $is_same     = $user_pass && (int) $user_pass['pass_type_id'] === (int) $bp->ID;
                $is_old_bad  = $is_same && $pass_bad;
            ?>
            <label style="display:flex; align-items:flex-start; gap:0.5rem; cursor:pointer; margin-bottom:0.5rem;">
                <input type="radio" name="booking_pass_type" x-model="form.booking_pass_type_id"
                       value="<?php echo (int) $bp->ID; ?>"
                       <?php if ( $is_same ) : ?>
                       x-init="form.booking_pass_type_id = '<?php echo (int) $bp->ID; ?>'"
                       <?php endif; ?>
                       style="margin-top:0.2rem; flex-shrink:0;">
                <span style="font-size:0.85rem;">
                    <strong>
                        <?php echo esc_html( $bp->post_title ); ?>
                        <?php if ( $is_same ) : ?>
                        <span style="font-size:0.78rem; color:#6b7280; font-weight:400;">
                            — <?php esc_html_e( 'gleiche Auswahl wie letztes Mal', 'enroute_offers' ); ?>
                        </span>
                        <?php endif; ?>
                    </strong>
                    <span style="color:#6b7280; font-size:0.8rem;">
                        — <?php echo esc_html( $vp_label ); ?>
                        <?php if ( $bp_credit ) echo ' | ' . esc_html( $bp_credit ); ?>
                    </span>
                    <?php if ( $bp_desc ) : ?>
                    <br><span style="color:#4b5563; font-size:0.8rem;"><?php echo esc_html( $bp_desc ); ?></span>
                    <?php endif; ?>
                </span>
            </label>
            <?php endforeach; ?>
            <label style="display:flex; align-items:flex-start; gap:0.5rem; cursor:pointer; margin-top:0.25rem;">
                <input type="radio" name="booking_pass_type" x-model="form.booking_pass_type_id"
                       value="" style="margin-top:0.2rem; flex-shrink:0;">
                <span style="font-size:0.85rem; color:#6b7280;"><?php esc_html_e( 'Kein User Pass', 'enroute_offers' ); ?></span>
            </label>
        </div>
    <?php endif;

    $html = ob_get_clean();
    wp_send_json_success( [ 'html' => $html ] );
}

// ══════════════════════════════════════════════════════════════════════════════
// AJAX — REFRESH NONCES (called after login to get user-specific nonces)
// ══════════════════════════════════════════════════════════════════════════════

add_action( 'wp_ajax_enroute_refresh_nonces',        'enroute_handle_refresh_nonces' );
add_action( 'wp_ajax_nopriv_enroute_refresh_nonces', 'enroute_handle_refresh_nonces' );

function enroute_handle_refresh_nonces(): void {
    // No nonce check — this endpoint is called right after login when old nonces are stale.
    // It only returns fresh nonces, so there's no security risk.
    wp_send_json_success( [
        'bookingNonce' => wp_create_nonce( 'enroute_booking_nonce' ),
        'userNonce'    => wp_create_nonce( 'enroute_user_nonce' ),
    ] );
}

// ══════════════════════════════════════════════════════════════════════════════
// REDIRECT after WP login to profile page
// ══════════════════════════════════════════════════════════════════════════════

add_filter( 'login_redirect', function( string $redirect_to, string $requested_redirect_to, $user ): string {
    $profile_url = get_option( 'enroute_profile_page_url', '' );
    if ( $profile_url && $user instanceof WP_User && ! $user->has_cap( 'edit_posts' ) ) {
        return $profile_url;
    }
    return $redirect_to;
}, 10, 3 );

// Profile page is no longer protected by redirect — non-logged-in users see the
// login/register form rendered by the [enroute_user_profile] shortcode.

// ══════════════════════════════════════════════════════════════════════════════
// NO BACKEND FOR VISITOR ACCOUNTS
// Users who cannot edit posts (role "Abonnent", e.g. accounts from the
// registration form) don't get the dashboard or the admin bar; they use the
// profile page instead. AJAX / admin-post requests keep working.
// ══════════════════════════════════════════════════════════════════════════════

function enroute_user_without_backend(): bool {
    return is_user_logged_in() && ! current_user_can( 'edit_posts' ) && ! ( is_multisite() && is_super_admin() );
}

add_action( 'admin_init', function() {
    if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) return;
    if ( isset( $GLOBALS['pagenow'] ) && $GLOBALS['pagenow'] === 'admin-post.php' ) return;
    if ( ! enroute_user_without_backend() ) return;
    $target = (string) get_option( 'enroute_profile_page_url', '' );
    if ( $target && function_exists( 'enroute_translated_page_url' ) ) $target = enroute_translated_page_url( $target, 'enroute_user_profile' );
    wp_safe_redirect( $target ?: home_url( '/' ) );
    exit;
} );

add_filter( 'show_admin_bar', function( $show ) {
    return enroute_user_without_backend() ? false : $show;
} );

// ══════════════════════════════════════════════════════════════════════════════
// AJAX — CHANGE PASSWORD (profile page; replaces the backend profile)
// ══════════════════════════════════════════════════════════════════════════════

add_action( 'wp_ajax_enroute_change_password', function() {
    check_ajax_referer( 'enroute_user_nonce', 'nonce' );
    $user     = wp_get_current_user();
    $current  = (string) ( $_POST['current_password'] ?? '' );
    $new      = (string) ( $_POST['new_password'] ?? '' );
    $new2     = (string) ( $_POST['new_password2'] ?? '' );
    if ( ! $user->exists() ) wp_send_json_error( [ 'message' => __( 'Ungültige Anfrage.', 'enroute_offers' ) ], 403 );
    if ( ! wp_check_password( $current, $user->user_pass, $user->ID ) ) {
        wp_send_json_error( [ 'message' => __( 'Das aktuelle Passwort ist falsch.', 'enroute_offers' ) ] );
    }
    if ( strlen( $new ) < 8 ) wp_send_json_error( [ 'message' => __( 'Passwort muss mindestens 8 Zeichen lang sein.', 'enroute_offers' ) ] );
    if ( $new !== $new2 )     wp_send_json_error( [ 'message' => __( 'Passwörter stimmen nicht überein.', 'enroute_offers' ) ] );

    wp_set_password( $new, $user->ID );          // ends all sessions …
    wp_set_current_user( $user->ID );
    wp_set_auth_cookie( $user->ID, true );       // … so log in again right away
    wp_send_json_success( [
        'message' => __( 'Ihr Passwort wurde geändert.', 'enroute_offers' ),
        'nonce'   => wp_create_nonce( 'enroute_user_nonce' ),
    ] );
} );
