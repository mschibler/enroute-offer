<?php
/**
 * Login / registration page.
 * Shortcode: [enroute_account] (optional redirect="URL" – where to go after login / registration;
 * default: profile page from the settings, else the current page).
 * Also shown on the profile page ([enroute_user_profile]) to visitors who are not logged in.
 *
 * Login with e-mail or username. Registration with the full contact data,
 * which then pre-fills the booking forms.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$redirect = $enroute_account_redirect ?? '';
if ( ! $redirect ) $redirect = (string) get_option( 'enroute_profile_page_url', '' );
if ( $redirect && function_exists( 'enroute_translated_page_url' ) ) $redirect = enroute_translated_page_url( $redirect, 'enroute_user_profile' );

$f_inp = 'style="width:100%; padding:0.5rem 0.6rem; border:1px solid #ccc; font-size:0.9rem; box-sizing:border-box; background:#fff;"';
$f_lbl = 'style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:0.2rem; color:#374151;"';
?>
<div class="enroute-account" style="max-width:560px;">
<?php echo function_exists( 'enroute_verify_notice_html' ) ? enroute_verify_notice_html() : ''; ?>

<?php if ( is_user_logged_in() ) :
    $u = wp_get_current_user(); ?>
    <p style="margin:0 0 1rem;">
        <?php printf( esc_html__( 'Sie sind angemeldet als %s.', 'enroute_offers' ), '<strong>' . esc_html( $u->display_name ?: $u->user_email ) . '</strong>' ); ?>
    </p>
    <?php if ( $redirect ) : ?>
    <p><a href="<?php echo esc_url( $redirect ); ?>" style="font-weight:600; color:inherit;"><?php esc_html_e( 'Zum Profil', 'enroute_offers' ); ?></a></p>
    <?php endif; ?>

<?php else : ?>
    <div x-data="enrouteUserAuth(<?php echo esc_attr( wp_json_encode( [ 'redirectTo' => $redirect, 'mode' => sanitize_key( $_GET['mode'] ?? '' ) === 'register' ? 'register' : 'login' ] ) ); ?>)">

        <div style="display:flex; gap:0.5rem; margin-bottom:1rem;">
            <button type="button" @click="mode='login'; errorMsg=''" :style="mode==='login' ? { 'background': '#111', 'color': '#fff' } : { 'background': '#fff', 'color': '#111' }"
                style="flex:1; padding:0.5rem; border:1px solid #111; font-size:0.9rem; cursor:pointer;">
                <?php esc_html_e( 'Anmelden', 'enroute_offers' ); ?>
            </button>
            <button type="button" @click="mode='register'; errorMsg=''" :style="mode==='register' ? { 'background': '#111', 'color': '#fff' } : { 'background': '#fff', 'color': '#111' }"
                style="flex:1; padding:0.5rem; border:1px solid #111; font-size:0.9rem; cursor:pointer;">
                <?php esc_html_e( 'Registrieren', 'enroute_offers' ); ?>
            </button>
        </div>

        <div x-show="errorMsg" style="display:none; margin-bottom:0.75rem; padding:0.6rem 0.75rem; background:#fef2f2; color:#991b1b; font-size:0.85rem;" x-text="errorMsg"></div>
                                <button type="button" x-show="unverified" @click="resend()" style="display:none; margin:-0.25rem 0 0.5rem; padding:0; background:none; border:none; font-size:0.8rem; text-decoration:underline; cursor:pointer; color:#991b1b;"><?php esc_html_e( 'Bestätigungslink erneut senden', 'enroute_offers' ); ?></button>
                                <div x-show="infoMsg && !loggedIn" style="display:none; margin-bottom:0.5rem; padding:0.5rem; background:#ecfdf5; color:#065f46; font-size:0.8rem;" x-text="infoMsg"></div>

        <!-- Login -->
        <div x-show="mode==='login'" @keydown.enter="submit()">
            <div style="margin-bottom:0.6rem;">
                <label <?php echo $f_lbl; ?>><?php esc_html_e( 'E-Mail oder Benutzername', 'enroute_offers' ); ?></label>
                <input type="text" x-model="form.email" autocomplete="username" <?php echo $f_inp; ?>>
            </div>
            <div style="margin-bottom:0.75rem;">
                <label <?php echo $f_lbl; ?>><?php esc_html_e( 'Passwort', 'enroute_offers' ); ?></label>
                <input type="password" x-model="form.password" autocomplete="current-password" <?php echo $f_inp; ?>>
            </div>
            <button type="button" @click="submit()" :disabled="loading"
                style="width:100%; padding:0.6rem; background:#111; color:#fff; border:none; font-size:0.9rem; cursor:pointer;">
                <span x-show="!loading"><?php esc_html_e( 'Anmelden', 'enroute_offers' ); ?></span>
                <span x-show="loading">…</span>
            </button>
            <p style="margin:0.6rem 0 0; font-size:0.8rem; text-align:center;">
                <a href="<?php echo esc_url( wp_lostpassword_url() ); ?>" style="color:#374151;"><?php esc_html_e( 'Passwort vergessen?', 'enroute_offers' ); ?></a>
            </p>
        </div>

        <!-- Registration -->
        <div x-show="mode==='register'" style="display:none;">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.6rem; margin-bottom:0.6rem;">
                <div>
                    <label <?php echo $f_lbl; ?>><?php esc_html_e( 'Anrede', 'enroute_offers' ); ?></label>
                    <select x-model="form.enroute_salutation" <?php echo $f_inp; ?>>
                        <option value=""><?php esc_html_e( 'Bitte wählen', 'enroute_offers' ); ?></option>
                        <option value="Herr"><?php esc_html_e( 'Herr', 'enroute_offers' ); ?></option>
                        <option value="Frau"><?php esc_html_e( 'Frau', 'enroute_offers' ); ?></option>
                        <option value="Divers"><?php esc_html_e( 'Divers', 'enroute_offers' ); ?></option>
                    </select>
                </div>
                <div>
                    <label <?php echo $f_lbl; ?>><?php esc_html_e( 'Institution', 'enroute_offers' ); ?></label>
                    <input type="text" x-model="form.enroute_institution" <?php echo $f_inp; ?>>
                </div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.6rem; margin-bottom:0.6rem;">
                <div>
                    <label <?php echo $f_lbl; ?>><?php esc_html_e( 'Vorname', 'enroute_offers' ); ?> *</label>
                    <input type="text" x-model="form.enroute_first_name" autocomplete="given-name" <?php echo $f_inp; ?>>
                </div>
                <div>
                    <label <?php echo $f_lbl; ?>><?php esc_html_e( 'Nachname', 'enroute_offers' ); ?> *</label>
                    <input type="text" x-model="form.enroute_last_name" autocomplete="family-name" <?php echo $f_inp; ?>>
                </div>
            </div>
            <div style="margin-bottom:0.6rem;">
                <label <?php echo $f_lbl; ?>><?php esc_html_e( 'Strasse', 'enroute_offers' ); ?></label>
                <input type="text" x-model="form.enroute_street" autocomplete="street-address" <?php echo $f_inp; ?>>
            </div>
            <div style="display:grid; grid-template-columns:1fr 2fr; gap:0.6rem; margin-bottom:0.6rem;">
                <div>
                    <label <?php echo $f_lbl; ?>><?php esc_html_e( 'PLZ', 'enroute_offers' ); ?></label>
                    <input type="text" x-model="form.enroute_zip" autocomplete="postal-code" <?php echo $f_inp; ?>>
                </div>
                <div>
                    <label <?php echo $f_lbl; ?>><?php esc_html_e( 'Ort', 'enroute_offers' ); ?></label>
                    <input type="text" x-model="form.enroute_place" autocomplete="address-level2" <?php echo $f_inp; ?>>
                </div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.6rem; margin-bottom:0.6rem;">
                <div>
                    <label <?php echo $f_lbl; ?>><?php esc_html_e( 'E-Mail', 'enroute_offers' ); ?> *</label>
                    <input type="email" x-model="form.email" autocomplete="email" <?php echo $f_inp; ?>>
                </div>
                <div>
                    <label <?php echo $f_lbl; ?>><?php esc_html_e( 'Telefon', 'enroute_offers' ); ?></label>
                    <input type="tel" x-model="form.enroute_phone" autocomplete="tel" <?php echo $f_inp; ?>>
                </div>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.6rem; margin-bottom:0.4rem;">
                <div>
                    <label <?php echo $f_lbl; ?>><?php esc_html_e( 'Passwort', 'enroute_offers' ); ?> *</label>
                    <input type="password" x-model="form.password" autocomplete="new-password" <?php echo $f_inp; ?>>
                </div>
                <div>
                    <label <?php echo $f_lbl; ?>><?php esc_html_e( 'Passwort wiederholen', 'enroute_offers' ); ?> *</label>
                    <input type="password" x-model="form.password2" autocomplete="new-password" <?php echo $f_inp; ?>>
                </div>
            </div>
            <p style="margin:0 0 0.75rem; font-size:0.75rem; color:#6b7280;"><?php esc_html_e( 'Mindestens 8 Zeichen. Ihre Angaben werden bei Buchungen automatisch ausgefüllt.', 'enroute_offers' ); ?></p>
            <button type="button" @click="submit()" :disabled="loading"
                style="width:100%; padding:0.6rem; background:#111; color:#fff; border:none; font-size:0.9rem; cursor:pointer;">
                <span x-show="!loading"><?php esc_html_e( 'Konto erstellen', 'enroute_offers' ); ?></span>
                <span x-show="loading">…</span>
            </button>
        </div>
    </div>
<?php endif; ?>

</div>
