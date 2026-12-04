/**
 * Enroute Offers – Alpine JS component definitions
 *
 * Strategy: queue component factories before Alpine boots.
 * Alpine's CDN build checks window.Alpine before starting; we pre-populate
 * Alpine.data via a deferred-registration queue that works regardless of
 * whether this script runs before or after Alpine initialises.
 */

(function () {

    // Translated UI text passed from PHP (enrouteUserVars.i18n, see user-account.php); fallback = German
    function t( key, fallback ) {
        var i18n = ( window.enrouteUserVars && window.enrouteUserVars.i18n ) || {};
        return i18n[ key ] || fallback;
    }

    function registerComponents() {

        // ── OFFERS LISTING ────────────────────────────────────────────────
        Alpine.data( 'enrouteOffersListing', ( offers, currentLang ) => ({

            all:         offers,
            currentLang: currentLang || '',
            filterOpen:  false,
            searchQuery: '',

            pending: {
                weekday:      [],
                subject:      [],
                target_group: [],
                offer_type:   [],
                language:     [],
            },
            filters: {
                weekday:      [],
                subject:      [],
                target_group: [],
                offer_type:   [],
                language:     [],
            },

            perPage:       15,
            visibleCount:  15,

            get filtered() {
                const q = this.searchQuery.toLowerCase().trim();
                return this.all.filter( offer => {
                    if ( q && ! ( offer.title + ' ' + offer.subtitle + ' ' + offer.description ).toLowerCase().includes(q) ) return false;
                    if ( this.filters.weekday.length      && ! offer.weekdays.some( d => this.filters.weekday.includes(d) ) )                  return false;
                    if ( this.filters.language.length     && ! this.filters.language.includes( offer.language ) )                            return false;
                    if ( this.filters.subject.length      && ! offer.subject_ids.some( id => this.filters.subject.includes(id) ) )            return false;
                    if ( this.filters.target_group.length && ! offer.target_group_ids.some( id => this.filters.target_group.includes(id) ) )  return false;
                    if ( this.filters.offer_type.length   && ! offer.offer_type_ids.some( id => this.filters.offer_type.includes(id) ) )      return false;
                    return true;
                });
            },

            get activeFilterCount() {
                return Object.values( this.filters ).reduce( (n, arr) => n + arr.length, 0 );
            },

            get sorted() {
                if ( ! this.currentLang ) return this.filtered;
                const lang = this.currentLang;
                return [
                    ...this.filtered.filter( o => o.language === lang ),
                    ...this.filtered.filter( o => o.language !== lang ),
                ];
            },

            get visible() {
                return this.sorted.slice( 0, this.visibleCount );
            },

            get hasMore() {
                return this.visibleCount < this.filtered.length;
            },

            loadMore() {
                this.visibleCount += this.perPage;
            },

            toggleMultiFilter( key, value ) {
                const idx = this.pending[ key ].indexOf( value );
                if ( idx === -1 ) this.pending[ key ].push( value );
                else              this.pending[ key ].splice( idx, 1 );
            },

            applyFilters() {
                Object.keys( this.filters ).forEach( k => {
                    this.filters[ k ] = [ ...this.pending[ k ] ];
                });
                this.visibleCount = this.perPage;
            },

            resetFilters() {
                Object.keys( this.filters ).forEach( k => {
                    this.filters[ k ]  = [];
                    this.pending[ k ]  = [];
                });
                this.visibleCount = this.perPage;
                this.searchQuery  = '';
            },
        }) );

        // ── RESOURCES LISTING ─────────────────────────────────────────────
        Alpine.data( 'enrouteResourcesListing', ( resources, currentLang ) => ({

            all:          resources,
            currentLang:  currentLang || '',
            filterOpen:   false,
            searchQuery:  '',
            perPage:      15,
            visibleCount: 15,

            pending: {
                language:      [],
                subject:       [],
                target_group:  [],
                resource_type: [],
            },
            filters: {
                language:      [],
                subject:       [],
                target_group:  [],
                resource_type: [],
            },

            perPage:       15,
            visibleCount:  15,

            get filtered() {
                const q = this.searchQuery.toLowerCase().trim();
                return this.all.filter( res => {
                    if ( q && ! res.title.toLowerCase().includes(q) ) return false;
                    if ( this.filters.language.length      && ! this.filters.language.includes( res.language ) )                              return false;
                    if ( this.filters.subject.length       && ! res.subject_ids.some( id => this.filters.subject.includes(id) ) )              return false;
                    if ( this.filters.target_group.length  && ! res.target_group_ids.some( id => this.filters.target_group.includes(id) ) )    return false;
                    if ( this.filters.resource_type.length && ! res.resource_type_ids.some( id => this.filters.resource_type.includes(id) ) )  return false;
                    return true;
                });
            },

            get activeFilterCount() {
                return Object.values( this.filters ).reduce( (n, arr) => n + arr.length, 0 );
            },

            get sorted() {
                // Current language first, then the other languages (de, fr, it, en), each alphabetically
                const cur   = this.currentLang;
                const order = [ 'de', 'fr', 'it', 'en' ];
                const rank  = l => l === cur ? 0 : ( order.indexOf( l ) >= 0 ? 1 + order.indexOf( l ) : 99 );
                const coll  = new Intl.Collator( cur || 'de', { sensitivity: 'base', numeric: true } );
                return [ ...this.filtered ].sort( ( a, b ) =>
                    ( rank( a.language ) - rank( b.language ) ) || coll.compare( a.title || '', b.title || '' )
                );
            },

            get visible() {
                return this.sorted.slice( 0, this.visibleCount );
            },

            get hasMore() {
                return this.visibleCount < this.filtered.length;
            },

            loadMore() {
                this.visibleCount += this.perPage;
            },

            toggleMultiFilter( key, value ) {
                const idx = this.pending[ key ].indexOf( value );
                if ( idx === -1 ) this.pending[ key ].push( value );
                else              this.pending[ key ].splice( idx, 1 );
            },

            applyFilters() {
                Object.keys( this.filters ).forEach( k => {
                    this.filters[ k ] = [ ...this.pending[ k ] ];
                });
                this.visibleCount = this.perPage;
            },

            resetFilters() {
                Object.keys( this.filters ).forEach( k => {
                    this.filters[ k ]  = [];
                    this.pending[ k ]  = [];
                });
                this.visibleCount = this.perPage;
                this.searchQuery  = '';
            },
        }) );
    }

    /*
     * Alpine's CDN build exposes Alpine globally and fires 'alpine:init'
     * before it processes the DOM. We cover all timing scenarios:
     *
     * 1. This script runs BEFORE Alpine loads → listener catches alpine:init
     * 2. This script runs AFTER Alpine has already initialised → call directly
     * 3. Alpine is loaded but init hasn't fired yet → listener still works
     */
    // ── USER PROFILE ──────────────────────────────────────────────────────────
    // ── USERPASS BOOKING ──────────────────────────────────────────────────────
    function registerUserpassBooking() {
        Alpine.data( 'enrouteUserpassBooking', () => ({
            submitted:  false,
            loading:    false,
            errorMsg:   '',
            successMsg: '',
            form: {
                pass_type_id: '',
                salutation:   '',
                institution:  '',
                first_name:   '',
                last_name:    '',
                street:       '',
                zip:          '',
                place:        '',
                email:        '',
                phone:        '',
                remarks:      '',
            },

            init() {
                // Prefill from profile if logged in
                const p = window.enrouteUserpassProfile || {};
                if ( p.enroute_first_name ) {
                    this.form.salutation  = p.enroute_salutation  || '';
                    this.form.institution = p.enroute_institution || '';
                    this.form.first_name  = p.enroute_first_name  || '';
                    this.form.last_name   = p.enroute_last_name   || '';
                    this.form.street      = p.enroute_street      || '';
                    this.form.zip         = p.enroute_zip         || '';
                    this.form.place       = p.enroute_place       || '';
                    this.form.email       = p.email               || '';
                    this.form.phone       = p.enroute_phone       || '';
                }
                // Listen for login event to prefill
                window.addEventListener('enroute:loggedin', (e) => {
                    const pd = e.detail;
                    this.form.salutation  = pd.enroute_salutation  || this.form.salutation;
                    this.form.institution = pd.enroute_institution || this.form.institution;
                    this.form.first_name  = pd.enroute_first_name  || this.form.first_name;
                    this.form.last_name   = pd.enroute_last_name   || this.form.last_name;
                    this.form.street      = pd.enroute_street      || this.form.street;
                    this.form.zip         = pd.enroute_zip         || this.form.zip;
                    this.form.place       = pd.enroute_place       || this.form.place;
                    this.form.email       = pd.email               || this.form.email;
                    this.form.phone       = pd.enroute_phone       || this.form.phone;
                });
            },

            submit() {
                this.errorMsg = '';
                if ( ! this.form.pass_type_id ) { this.errorMsg = t('errorSelectPass','Bitte einen User Pass wählen.'); return; }
                if ( ! this.form.first_name || ! this.form.last_name ) { this.errorMsg = t('errorName','Bitte Vor- und Nachname eingeben.'); return; }
                if ( ! this.form.email ) { this.errorMsg = t('errorEmail','Bitte E-Mail eingeben.'); return; }

                this.loading = true;
                const data   = new FormData();
                data.append('action', 'enroute_book_userpass');
                data.append('nonce',  enrouteUserVars.nonce);
                Object.entries(this.form).forEach(([k,v]) => data.append(k, v));

                fetch(enrouteUserVars.ajaxUrl, { method:'POST', body:data })
                    .then(r => r.json())
                    .then(res => {
                        this.loading = false;
                        if (res.success) {
                            this.submitted  = true;
                            this.successMsg = res.data.message;
                        } else {
                            this.errorMsg   = res.data.message || t('errorShort','Fehler.');
                            this.unverified = !! res.data.unverified;
                        }
                    })
                    .catch(() => { this.loading = false; this.errorMsg = t('errorConnection','Verbindungsfehler. Bitte versuchen Sie es erneut.'); });
            },

            // Send the confirmation link again (login refused because the e-mail is not confirmed)
            resend() {
                const data = new FormData();
                data.append('action', 'enroute_resend_verification');
                data.append('nonce', enrouteUserVars.nonce);
                data.append('email', this.form.email || '');
                if ( typeof enrouteBookingVars !== 'undefined' && enrouteBookingVars.lang ) data.append('lang', enrouteBookingVars.lang);
                fetch(enrouteUserVars.ajaxUrl, { method:'POST', body:data })
                    .then(r => r.json())
                    .then(res => { this.unverified = false; this.errorMsg = ''; this.infoMsg = (res.data && res.data.message) || ''; });
            },
        }) );
    }

    function registerUserProfile() {
        Alpine.data( 'enrouteUserProfile', () => ({
            editing:  false,
            saving:   false,
            message:  '',
            errorMsg: '',
            form:     window.enrouteInitialProfile || {},
            saved:    window.enrouteInitialProfile || {},

            saveProfile() {
                this.saving  = true;
                this.message = '';
                this.errorMsg = '';
                const data = new FormData();
                data.append( 'action', 'enroute_save_profile' );
                data.append( 'nonce',  enrouteUserVars.nonce );
                Object.entries( this.form ).forEach( ([k,v]) => { if (k !== 'email') data.append(k, v); } );
                fetch( enrouteUserVars.ajaxUrl, { method:'POST', body:data } )
                    .then(r => r.json())
                    .then(res => {
                        this.saving = false;
                        if (res.success) {
                            this.message = res.data.message;
                            this.editing = false;
                            // Update view data from server response
                            if (res.data.profile) {
                                Object.assign(this.form, res.data.profile);
                                this.saved = res.data.profile;
                            }
                            setTimeout(() => this.message = '', 4000);
                        } else {
                            this.errorMsg = res.data.message || t('errorShort','Fehler.');
                        }
                    })
                    .catch(() => { this.saving = false; this.errorMsg = t('errorConnection','Verbindungsfehler. Bitte versuchen Sie es erneut.'); });
            },

            logout() {
                const data = new FormData();
                data.append('action', 'enroute_logout');
                data.append('nonce', enrouteUserVars.nonce);
                fetch(enrouteUserVars.ajaxUrl, { method:'POST', body:data })
                    .then(() => { window.location.reload(); });
            },
        }) );
    }

    function registerGuidesListing() {

        // ── GUIDES LISTING ────────────────────────────────────────────────────
        Alpine.data( 'enrouteGuidesListing', ( guides ) => ({

            guides:    guides,
            modalOpen: false,
            active:    null,

            openModal( guide ) {
                this.active    = guide;
                this.modalOpen = true;
                document.body.style.overflow = 'hidden';
            },

            closeModal() {
                this.modalOpen = false;
                this.active    = null;
                document.body.style.overflow = '';
            },
        }) );
    }

    // ── USER AUTH (login/register drawer) ────────────────────────────────────
    function registerUserAuth() {
        Alpine.data( 'enrouteUserAuth', ( opts = {} ) => ({
            mode:       opts.mode || 'login',   // 'login' | 'register'
            redirectTo: opts.redirectTo || '',  // login / registration page: where to go afterwards
            loading:    false,
            errorMsg:   '',
            infoMsg:    '',      // e.g. "please confirm your e-mail" after registering
            unverified: false,   // login refused: e-mail not confirmed yet → offer to resend the link
            loggedIn:   (typeof enrouteUserVars !== 'undefined') && enrouteUserVars.loggedIn,
            profile:    (typeof enrouteUserVars !== 'undefined') ? enrouteUserVars.profile : {},
            form: {
                email: '', password: '', password2: '',
                enroute_first_name: '', enroute_last_name: '',
                enroute_salutation: '', enroute_institution: '',
                enroute_street: '', enroute_zip: '', enroute_place: '', enroute_phone: '',
            },

            submit() {
                this.errorMsg = '';
                // Registration: check here, so the message says what is missing
                if ( this.mode === 'register' ) {
                    const f = this.form;
                    if ( ! String( f.enroute_first_name ).trim() || ! String( f.enroute_last_name ).trim() || ! String( f.email ).trim() || ! f.password ) {
                        this.errorMsg = t('errorRegisterFields','Bitte Vorname, Nachname, E-Mail und Passwort ausfüllen.'); return;
                    }
                    if ( f.password.length < 8 ) { this.errorMsg = t('errorPasswordLength','Passwort muss mindestens 8 Zeichen lang sein.'); return; }
                    if ( f.password !== f.password2 ) { this.errorMsg = t('errorPasswordMatch','Passwörter stimmen nicht überein.'); return; }
                }
                this.loading  = true;
                this.unverified = false;
                const action  = this.mode === 'login' ? 'enroute_login' : 'enroute_register';
                const data    = new FormData();
                data.append('action', action);
                data.append('nonce', enrouteUserVars.nonce);
                if ( typeof enrouteBookingVars !== 'undefined' && enrouteBookingVars.lang ) data.append('lang', enrouteBookingVars.lang);
                Object.entries(this.form).forEach(([k,v]) => data.append(k,v));
                fetch(enrouteUserVars.ajaxUrl, { method:'POST', body:data })
                    .then(r => r.json())
                    .then(res => {
                        this.loading = false;
                        if (res.success) {
                            // Login / registration page: go on (profile page), or reload this page
                            if ( opts.redirectTo !== undefined ) {
                                if ( this.redirectTo && this.redirectTo.split('#')[0] !== window.location.href.split('#')[0] ) window.location.href = this.redirectTo;
                                else window.location.reload();
                                return;
                            }
                            this.loggedIn = true;
                            this.profile  = res.data.profile;
                            if ( action === 'enroute_register' ) this.infoMsg = res.data.message || '';
                            // Refresh nonces so booking form works with new user session
                            const nd = new FormData();
                            nd.append('action', 'enroute_refresh_nonces');
                            nd.append('nonce', enrouteUserVars.nonce);
                            fetch(enrouteUserVars.ajaxUrl, { method:'POST', body:nd })
                                .then(r2 => r2.json())
                                .then(r2res => {
                                    if (r2res.success) {
                                        enrouteBookingVars.nonce = r2res.data.bookingNonce;
                                        enrouteUserVars.nonce    = r2res.data.userNonce;
                                    }
                                    // Dispatch event so booking form can prefill
                                    window.dispatchEvent(new CustomEvent('enroute:loggedin', { detail: res.data.profile }));
                                });
                        } else {
                            this.errorMsg   = res.data.message || t('errorShort','Fehler.');
                            this.unverified = !! res.data.unverified;
                        }
                    })
                    .catch(() => { this.loading = false; this.errorMsg = t('errorConnection','Verbindungsfehler. Bitte versuchen Sie es erneut.'); });
            },

            // Send the confirmation link again (login refused because the e-mail is not confirmed)
            resend() {
                const data = new FormData();
                data.append('action', 'enroute_resend_verification');
                data.append('nonce', enrouteUserVars.nonce);
                data.append('email', this.form.email || '');
                if ( typeof enrouteBookingVars !== 'undefined' && enrouteBookingVars.lang ) data.append('lang', enrouteBookingVars.lang);
                fetch(enrouteUserVars.ajaxUrl, { method:'POST', body:data })
                    .then(r => r.json())
                    .then(res => { this.unverified = false; this.errorMsg = ''; this.infoMsg = (res.data && res.data.message) || ''; });
            },
        }) );
    }

    function registerBookingForm() {

        // ── BOOKING FORM ──────────────────────────────────────────────────────
        Alpine.data( 'enrouteBookingForm', () => ({
            form: {
                salutation:          '',
                institution:         '',
                first_name:          '',
                last_name:           '',
                street:              '',
                zip:                 '',
                place:               '',
                email:               '',
                phone:               '',
                date_1:              '',
                time_1:              '',
                date_2:              '',
                time_2:              '',
                persons_under16:     '',
                persons_over16:      '',
                persons_companions:  '',
                remarks:             '',
                use_userpass:        true,
                booking_pass_type_id: '',
            },
            loading:      false,
            submitted:    false,
            errorMsg:     '',
            successMsg:   '',
            wantsUserPass: false,

            init() {
                // Prefill from profile if already logged in
                if ( typeof enrouteUserVars !== 'undefined' && enrouteUserVars.loggedIn && enrouteUserVars.profile ) {
                    this.prefillFromProfile( enrouteUserVars.profile );
                }
            },

            initUserPass() {
                // nothing needed — wantsUserPass is reactive
            },

            prefillFromProfile( profile ) {
                if ( ! profile ) return;
                this.form.salutation  = profile.enroute_salutation  || '';
                this.form.institution = profile.enroute_institution || '';
                this.form.first_name  = profile.enroute_first_name  || '';
                this.form.last_name   = profile.enroute_last_name   || '';
                this.form.street      = profile.enroute_street      || '';
                this.form.zip         = profile.enroute_zip         || '';
                this.form.place       = profile.enroute_place       || '';
                this.form.email       = profile.email               || '';
                this.form.phone       = profile.enroute_phone       || '';
            },

            refreshPassSection( offerId, lang ) {
                const el = this.$refs.passSection;
                if ( ! el ) return;
                const data = new FormData();
                data.append( 'action',   'enroute_get_pass_section' );
                data.append( 'nonce',    enrouteUserVars.nonce );
                data.append( 'offer_id', offerId );
                data.append( 'lang',     lang );
                fetch( enrouteUserVars.ajaxUrl, { method: 'POST', body: data } )
                    .then( r => r.json() )
                    .then( res => {
                        if ( res.success && el ) {
                            el.innerHTML = res.data.html;
                            // Re-initialize Alpine on new content
                            Alpine.initTree( el );
                        }
                    } );
            },

            submitBookingAndPass( offerId ) {
                this.submitBooking( offerId, () => {
                    // If a pass was selected inline, book it automatically
                    if ( this.form.booking_pass_type_id ) {
                        const pd = new FormData();
                        pd.append('action',       'enroute_book_userpass');
                        pd.append('nonce',        enrouteUserVars.nonce);
                        pd.append('pass_type_id', this.form.booking_pass_type_id);
                        pd.append('salutation',   this.form.salutation);
                        pd.append('first_name',   this.form.first_name);
                        pd.append('last_name',    this.form.last_name);
                        pd.append('institution',  this.form.institution);
                        pd.append('street',       this.form.street);
                        pd.append('zip',          this.form.zip);
                        pd.append('place',        this.form.place);
                        pd.append('email',        this.form.email);
                        pd.append('phone',        this.form.phone);
                        fetch(enrouteUserVars.ajaxUrl, { method:'POST', body:pd });
                        // fire-and-forget — booking is the main action
                    }
                });
            },

            submitBooking( offerId, callback ) {
                this.errorMsg = '';

                // Client-side validation
                if ( ! this.form.first_name || ! this.form.last_name ) {
                    this.errorMsg = t('errorNameFull','Bitte geben Sie Vor- und Nachnamen ein.');
                    return;
                }
                if ( ! this.form.email ) {
                    this.errorMsg = t('errorEmailFull','Bitte geben Sie eine E-Mail-Adresse ein.');
                    return;
                }
                if ( ! this.form.salutation ) {
                    this.errorMsg = t('errorSalutation','Bitte wählen Sie eine Anrede.');
                    return;
                }
                if ( ! String( this.form.street ).trim() || ! String( this.form.zip ).trim() || ! String( this.form.place ).trim() ) {
                    this.errorMsg = t('errorAddress','Bitte geben Sie die Adresse ein (Strasse, PLZ und Ort).');
                    return;
                }
                if ( ! this.form.date_1 ) {
                    this.errorMsg = t('errorDate','Bitte wählen Sie ein Wunschdatum.');
                    return;
                }
                if ( ! this.form.time_1 ) {
                    this.errorMsg = t('errorTime','Bitte geben Sie eine Uhrzeit für das Wunschdatum ein.');
                    return;
                }
                if ( ! ( parseInt( this.form.persons_under16, 10 ) > 0 || parseInt( this.form.persons_over16, 10 ) > 0 || parseInt( this.form.persons_companions, 10 ) > 0 ) ) {
                    this.errorMsg = t('errorPersons','Bitte geben Sie die Anzahl Personen an.');
                    return;
                }

                this.loading = true;

                const data = new FormData();
                data.append( 'action', 'enroute_submit_booking' );
                data.append( 'nonce',  enrouteBookingVars.nonce );
                data.append( 'offer_id', offerId );
                if ( enrouteBookingVars.lang ) data.append( 'lang', enrouteBookingVars.lang );
                Object.entries( this.form ).forEach( ([ k, v ]) => data.append( k, v ) );

                fetch( enrouteBookingVars.ajaxUrl, { method: 'POST', body: data } )
                    .then( r => r.json() )
                    .then( res => {
                        this.loading = false;
                        if ( res.success ) {
                            this.submitted  = true;
                            this.successMsg = res.data.message || '';
                            if ( typeof callback === 'function' ) callback();
                        } else {
                            this.errorMsg = res.data.message || t('errorGeneric','Ein Fehler ist aufgetreten.');
                        }
                    } )
                    .catch( () => {
                        this.loading  = false;
                        this.errorMsg = t('errorConnection','Verbindungsfehler. Bitte versuchen Sie es erneut.');
                    } );
            }
        }) );
    }

    // ── BLOG LISTING ──────────────────────────────────────────────────────────
    function registerBlogListing() {
        Alpine.data( 'enrouteBlogListing', ( posts ) => ({
            all:            posts,
            activeCategory: null,
            perPage:        15,
            visibleCount:   15,

            get filtered() {
                if ( ! this.activeCategory ) return this.all;
                return this.all.filter( p => p.cat_ids.includes( this.activeCategory ) );
            },

            get sorted() {
                return this.filtered; // already ordered by date from PHP
            },

            get visible() {
                return this.sorted.slice( 0, this.visibleCount );
            },

            get hasMore() {
                return this.visibleCount < this.filtered.length;
            },

            loadMore() {
                this.visibleCount += this.perPage;
            },
        }) );
    }

    function registerBlogSidebar() {
        Alpine.data( 'enrouteBlogSidebar', ( posts ) => ({
            posts:          posts || [],
            activeCategory: null,
            get filtered() {
                if ( this.activeCategory === null ) return this.posts;
                return this.posts.filter( p => p.cat_ids && p.cat_ids.includes( this.activeCategory ) );
            },
        }) );
    }

    // ── EVENT REGISTRATION ────────────────────────────────────────────────────
    function registerEventRegistration() {
        Alpine.data( 'enrouteEventRegistration', ( eventId ) => ({
            eventId:    eventId,
            form: {
                salutation: '', institution: '', first_name: '', last_name: '',
                street: '', zip: '', place: '', email: '', phone: '',
                persons_under16: '', persons_over16: '', persons_companions: '', remarks: '',
            },
            loading:    false,
            submitted:  false,
            errorMsg:   '',
            successMsg: '',

            init() {
                if ( typeof enrouteUserVars !== 'undefined' && enrouteUserVars.loggedIn && enrouteUserVars.profile ) {
                    this.prefillFromProfile( enrouteUserVars.profile );
                }
            },

            prefillFromProfile( profile ) {
                if ( ! profile ) return;
                this.form.salutation  = profile.enroute_salutation  || '';
                this.form.institution = profile.enroute_institution || '';
                this.form.first_name  = profile.enroute_first_name  || '';
                this.form.last_name   = profile.enroute_last_name   || '';
                this.form.street      = profile.enroute_street      || '';
                this.form.zip         = profile.enroute_zip         || '';
                this.form.place       = profile.enroute_place       || '';
                this.form.email       = profile.email               || '';
                this.form.phone       = profile.enroute_phone       || '';
            },

            submit() {
                this.errorMsg = '';
                if ( ! this.form.first_name || ! this.form.last_name ) {
                    this.errorMsg = t('errorNameFull','Bitte geben Sie Vor- und Nachnamen ein.');
                    return;
                }
                if ( ! this.form.email ) {
                    this.errorMsg = t('errorEmailFull','Bitte geben Sie eine E-Mail-Adresse ein.');
                    return;
                }
                this.loading = true;

                const data = new FormData();
                data.append( 'action',   'enroute_submit_event_registration' );
                data.append( 'nonce',    enrouteBookingVars.nonce );
                data.append( 'event_id', this.eventId );
                if ( enrouteBookingVars.lang ) data.append( 'lang', enrouteBookingVars.lang );
                Object.entries( this.form ).forEach( ([ k, v ]) => data.append( k, v ) );

                fetch( enrouteBookingVars.ajaxUrl, { method: 'POST', body: data } )
                    .then( r => r.json() )
                    .then( res => {
                        this.loading = false;
                        if ( res.success ) {
                            this.submitted  = true;
                            this.successMsg = res.data.message || '';
                        } else {
                            this.errorMsg = ( res.data && res.data.message ) || t('errorGeneric','Ein Fehler ist aufgetreten.');
                        }
                    } )
                    .catch( () => {
                        this.loading  = false;
                        this.errorMsg = t('errorConnection','Verbindungsfehler. Bitte versuchen Sie es erneut.');
                    } );
            }
        }) );
    }

    const allComponents = [registerComponents, registerGuidesListing, registerUserpassBooking, registerUserProfile, registerUserAuth, registerBookingForm, registerBlogListing, registerBlogSidebar, registerEventRegistration];
    if ( window.Alpine ) {
        allComponents.forEach(fn => fn());
        allComponents.forEach(fn => document.addEventListener('alpine:init', fn));
    } else {
        allComponents.forEach(fn => document.addEventListener('alpine:init', fn));
    }

})();
