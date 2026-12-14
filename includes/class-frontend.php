<?php
/**
 * Public URL router, rewrite rules, template loader, and Vite asset integration.
 *
 * Routes:
 * - `/event/`                           -> Event directory (active + past)
 * - `/event/<series-slug>/`             -> Series overview + editions
 * - `/event/<series-slug>/<edition>/`   -> Edition detail + registration form
 * - `/event/t/<token>/`                 -> Digital QR ticket (bearer credential)
 * - `/event/check-in/`                  -> Staff-only QR check-in scanner
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles all public `/event/*` routes inside the active WordPress theme.
 */
final class Penalis_Event_Frontend {

	private const DEFAULT_META_DESCRIPTION = 'Daftar acara offline Komunitas Penalis. Gratis, terbuka untuk publik dengan registrasi.';

	private const ROUTE_TEMPLATES = array(
		'home'    => 'templates/event-home.php',
		'series'  => 'templates/event-series.php',
		'edition' => 'templates/event-edition.php',
		'ticket'  => 'templates/event-ticket.php',
		'checkin' => 'templates/event-checkin.php',
	);

	/**
	 * Current resolved route context for templates and head tags.
	 *
	 * @var array<string,mixed>
	 */
	private static $context = array();

	/**
	 * Script handles that should be printed with `type="module"`.
	 *
	 * @var string[]
	 */
	private static $module_handles = array();

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_rewrite_rules' ) );
		add_filter( 'query_vars', array( __CLASS__, 'register_query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'resolve_route' ) );
		add_filter( 'template_include', array( __CLASS__, 'select_template' ), 99 );
		add_filter( 'rank_math/frontend/disable_integration', array( __CLASS__, 'disable_rank_math_integration' ) );
		add_filter( 'pre_get_document_title', array( __CLASS__, 'filter_document_title' ), 20 );
		add_filter( 'wp_robots', array( __CLASS__, 'filter_robots' ), 20 );
		add_action( 'wp_head', array( __CLASS__, 'render_meta_tags' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'script_loader_tag', array( __CLASS__, 'filter_module_script_tag' ), 10, 3 );
		add_filter( 'body_class', array( __CLASS__, 'filter_body_class' ) );
	}

	/**
	 * Register custom rewrite rules under `/event/...`.
	 *
	 * @return void
	 */
	public static function register_rewrite_rules() {
		add_rewrite_rule( '^event/?$', 'index.php?penalis_event_route=home', 'top' );
		add_rewrite_rule( '^event/check-in/?$', 'index.php?penalis_event_route=checkin', 'top' );
		add_rewrite_rule( '^event/t/([a-fA-F0-9]{32,128})/?$', 'index.php?penalis_event_route=ticket&penalis_event_token=$matches[1]', 'top' );
		add_rewrite_rule( '^event/([^/]+)/([^/]+)/?$', 'index.php?penalis_event_route=edition&penalis_event_series=$matches[1]&penalis_event_edition=$matches[2]', 'top' );
		add_rewrite_rule( '^event/([^/]+)/?$', 'index.php?penalis_event_route=series&penalis_event_series=$matches[1]', 'top' );
	}

	/**
	 * Register custom query variables.
	 *
	 * @param string[] $vars Existing query vars.
	 * @return string[]
	 */
	public static function register_query_vars( $vars ) {
		$vars[] = 'penalis_event_route';
		$vars[] = 'penalis_event_series';
		$vars[] = 'penalis_event_edition';
		$vars[] = 'penalis_event_token';
		return $vars;
	}

	/**
	 * Disable Rank Math's frontend integration before it builds page metadata.
	 *
	 * @param bool $disabled Whether Rank Math already disabled its integration.
	 * @return bool
	 */
	public static function disable_rank_math_integration( $disabled ) {
		return $disabled || '' !== self::request_route();
	}

	/**
	 * Resolve and validate the current plugin route query variable.
	 *
	 * @return string
	 */
	private static function request_route() {
		$value = get_query_var( 'penalis_event_route', '' );
		$route = is_string( $value ) ? sanitize_key( $value ) : '';
		return isset( self::ROUTE_TEMPLATES[ $route ] ) ? $route : '';
	}

	/**
	 * Resolve the current `/event/*` request, enforce auth/nocache, and populate template context.
	 *
	 * @return void
	 */
	public static function resolve_route() {
		$route = self::request_route();
		if ( '' === $route ) {
			return;
		}

		global $wp_query;
		$wp_query->is_404  = false;
		$wp_query->is_home = false;
		$wp_query->is_page = true;

		// Never serve stale full-page cache for dynamic event quotas, bearer tickets, or check-in.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
		}

		$context = array(
			'route'       => $route,
			'not_found'   => false,
			'forbidden'   => false,
			'page_title'  => 'Event Penalis',
			'description' => self::DEFAULT_META_DESCRIPTION,
			'canonical'   => self::events_home_url(),
			'noindex'     => false,
		);

		switch ( $route ) {
			case 'home':
				$settings     = Penalis_Event_Schema::settings();
				$series_list  = Penalis_Event_Repository::list_series();
				$all_editions = Penalis_Event_Repository::list_editions( array( 'public_only' => true ) );

				$fragment_counts = array();
				foreach ( $all_editions as $edition ) {
					$sid                     = (int) $edition['series_id'];
					$fragment_counts[ $sid ] = ( $fragment_counts[ $sid ] ?? 0 ) + 1;
				}

				$segments = array();
				foreach ( $series_list as $series ) {
					$sid      = (int) $series['id'];
					$thumb_id = (int) ( $series['thumbnail_id'] ?? 0 );
					$thumb    = ( $thumb_id > 0 && wp_attachment_is_image( $thumb_id ) )
						? (string) wp_get_attachment_image_url( $thumb_id, 'large' )
						: '';

					$series['thumbnail_url']   = $thumb;
					$series['total_fragments'] = (int) ( $fragment_counts[ $sid ] ?? 0 );
					$segments[]                = $series;
				}

				$context                     = array_replace( $context, self::automatic_seo_text( $route, $settings ) );
				$context['home_heading']     = (string) $settings['home_heading'];
				$context['home_description'] = (string) $settings['home_description'];
				$context['segments']         = $segments;
				$context['series_list']      = $segments;
				$context['og_image']         = Penalis_Event_Schema::default_og_image_url();
				self::apply_seo_metadata( $context, $settings, 'home_' );
				status_header( 200 );
				break;

			case 'series':
				$series_slug = (string) get_query_var( 'penalis_event_series', '' );
				$series      = Penalis_Event_Repository::get_series_by_slug( $series_slug );

				if ( ! $series ) {
					$context['not_found']  = true;
					$context['page_title'] = 'Segmen Event Tidak Ditemukan';
					status_header( 404 );
					break;
				}

				$editions = Penalis_Event_Repository::list_editions(
					array(
						'series_id'   => (int) $series['id'],
						'public_only' => true,
					)
				);

				$series_thumb_id  = (int) ( $series['thumbnail_id'] ?? 0 );
				$series_thumb_url = ( $series_thumb_id > 0 && wp_attachment_is_image( $series_thumb_id ) )
					? (string) wp_get_attachment_image_url( $series_thumb_id, 'large' )
					: '';

				foreach ( $editions as $idx => $ed ) {
					$ed_thumb_id                       = (int) ( $ed['thumbnail_id'] ?? 0 );
					$ed_thumb_url                      = ( $ed_thumb_id > 0 && wp_attachment_is_image( $ed_thumb_id ) )
						? (string) wp_get_attachment_image_url( $ed_thumb_id, 'large' )
						: '';
					$editions[ $idx ]['thumbnail_url'] = '' !== $ed_thumb_url ? $ed_thumb_url : $series_thumb_url;
				}

				$context              = array_replace( $context, self::automatic_seo_text( $route, $series ) );
				$context['series']    = $series;
				$context['editions']  = $editions;
				$context['canonical'] = self::series_url( (string) $series['slug'] );
				$context['og_image']  = '' !== $series_thumb_url ? $series_thumb_url : Penalis_Event_Schema::default_og_image_url();
				self::apply_seo_metadata( $context, $series );
				status_header( 200 );
				break;

			case 'edition':
				$series_slug  = (string) get_query_var( 'penalis_event_series', '' );
				$edition_slug = (string) get_query_var( 'penalis_event_edition', '' );
				$edition      = Penalis_Event_Repository::get_edition_by_slugs( $series_slug, $edition_slug );

				if ( ! $edition || ( Penalis_Event_Policy::STATUS_DRAFT === $edition['status'] && ! current_user_can( 'edit_others_posts' ) ) ) {
					$context['not_found']  = true;
					$context['page_title'] = 'Acara Tidak Ditemukan';
					status_header( 404 );
					break;
				}

				nocache_headers();
				$ed_thumb_id              = (int) ( $edition['thumbnail_id'] ?? 0 );
				$edition['thumbnail_url'] = ( $ed_thumb_id > 0 && wp_attachment_is_image( $ed_thumb_id ) )
					? (string) wp_get_attachment_image_url( $ed_thumb_id, 'large' )
					: '';

				$context              = array_replace( $context, self::automatic_seo_text( $route, $edition ) );
				$context['edition']   = $edition;
				$context['stats']     = Penalis_Event_Repository::edition_stats( $edition );
				$context['canonical'] = self::edition_url( (string) $edition['series_slug'], (string) $edition['slug'] );
				$context['og_image']  = '' !== $edition['thumbnail_url'] ? $edition['thumbnail_url'] : Penalis_Event_Schema::default_og_image_url();
				$context['noindex']   = Penalis_Event_Policy::STATUS_DRAFT === $edition['status'];
				if ( ! $context['noindex'] ) {
					self::apply_seo_metadata( $context, $edition );
				}
				status_header( 200 );
				break;

			case 'ticket':
				nocache_headers();
				header( 'Cache-Control: no-store, no-cache, must-revalidate, private' );
				$raw_token = (string) get_query_var( 'penalis_event_token', '' );
				$ticket    = Penalis_Event_Repository::lookup_ticket_by_token( $raw_token );

				$context['noindex']   = true;
				$context['raw_token'] = $raw_token;

				if ( ! $ticket ) {
					$context['not_found']  = true;
					$context['page_title'] = 'Tiket Tidak Ditemukan';
					status_header( 404 );
					break;
				}

				$context['ticket']     = $ticket;
				$context['ticket_url'] = self::ticket_url( $raw_token );
				$context['page_title'] = 'Tiket ' . (string) $ticket['ticket_code'] . ' — ' . (string) $ticket['series_name'];
				status_header( 200 );
				break;

			case 'checkin':
				nocache_headers();
				header( 'Cache-Control: no-store, no-cache, must-revalidate, private' );
				$context['noindex'] = true;

				if ( ! is_user_logged_in() ) {
					wp_safe_redirect( wp_login_url( self::checkin_url() ) );
					exit;
				}

				if ( ! current_user_can( 'edit_others_posts' ) ) {
					$context['forbidden']  = true;
					$context['page_title'] = 'Akses Ditolak — Check-in Event';
					status_header( 403 );
					break;
				}

				$context['page_title'] = 'Scanner Check-in — Penalis Event';
				$context['canonical']  = self::checkin_url();
				status_header( 200 );
				break;
		}

		$context['noindex'] = $context['noindex'] || $context['not_found'];
		self::$context      = $context;
		remove_action( 'wp_head', 'rel_canonical' );
	}

	/**
	 * Build the default title and description for a catalog, series, or edition.
	 *
	 * @param string              $route  Public route type.
	 * @param array<string,mixed> $fields Saved settings or repository row.
	 * @return array{page_title:string,description:string}
	 */
	public static function automatic_seo_text( string $route, array $fields ): array {
		$description = wp_strip_all_tags( (string) ( $fields[ 'home' === $route ? 'home_description' : 'description' ] ?? '' ) );

		switch ( $route ) {
			case 'home':
				$title = (string) $fields['home_heading'];
				break;
			case 'series':
				$name  = (string) ( $fields['name'] ?? '' );
				$title = '' !== $name ? $name . ' — Event Penalis' : '';
				break;
			case 'edition':
				$series_name  = trim( (string) ( $fields['series_name'] ?? '' ) );
				$edition_name = trim( (string) ( $fields['name'] ?? '' ) );
				$title        = '' !== $series_name && 0 === stripos( $edition_name, $series_name )
					? $edition_name
					: trim( $series_name . ' ' . $edition_name );
				$description  = wp_trim_words( $description, 28 );
				break;
		}

		return array(
			'page_title'  => $title ?? '',
			'description' => '' !== $description ? $description : self::DEFAULT_META_DESCRIPTION,
		);
	}

	/**
	 * Apply optional SEO overrides on top of the route's automatic metadata.
	 *
	 * @param array<string,mixed> $context Template/SEO context passed by reference.
	 * @param array<string,mixed> $fields  Saved series, edition, or settings fields.
	 * @param string              $prefix  Optional key prefix (`home_` or empty).
	 * @return void
	 */
	private static function apply_seo_metadata( array &$context, array $fields, string $prefix = '' ): void {
		$title       = (string) ( $fields[ $prefix . 'seo_title' ] ?? '' );
		$description = (string) ( $fields[ $prefix . 'meta_description' ] ?? '' );
		$image       = Penalis_Event_Schema::og_image_url( (int) ( $fields[ $prefix . 'og_image_id' ] ?? 0 ) );

		$context['page_title']  = '' !== $title ? $title : $context['page_title'];
		$context['description'] = '' !== $description ? $description : $context['description'];
		$context['og_image']    = '' !== $image ? $image : $context['og_image'];
	}

	/**
	 * Access resolved template context.
	 *
	 * @return array<string,mixed>
	 */
	public static function context() {
		return self::$context;
	}

	/**
	 * Load the bundled plugin template when a Penalis Event route is active.
	 *
	 * @param string $template Resolved theme template.
	 * @return string
	 */
	public static function select_template( $template ) {
		if ( empty( self::$context['route'] ) ) {
			return $template;
		}

		$route = (string) self::$context['route'];
		if ( isset( self::ROUTE_TEMPLATES[ $route ] ) ) {
			$file = PENALIS_EVENT_DIR . self::ROUTE_TEMPLATES[ $route ];
			if ( is_readable( $file ) ) {
				return $file;
			}
		}

		return $template;
	}

	/**
	 * Return the resolved event title after SEO plugins have filtered it.
	 *
	 * @param string $title Pre-filtered document title.
	 * @return string
	 */
	public static function filter_document_title( $title ) {
		if ( empty( self::$context['route'] ) || '' === ( self::$context['page_title'] ?? '' ) ) {
			return $title;
		}

		return esc_html( (string) self::$context['page_title'] );
	}

	/**
	 * Set the robots directives for private and unavailable event pages.
	 *
	 * @param array<string,bool|string> $robots Site-wide WordPress directives.
	 * @return array<string,bool|string>
	 */
	public static function filter_robots( $robots ) {
		if ( ! empty( self::$context['noindex'] ) ) {
			return array(
				'noindex'   => true,
				'nofollow'  => true,
				'noarchive' => true,
			);
		}

		return $robots;
	}

	/**
	 * Print canonical, description, and Open Graph tags for public event pages.
	 *
	 * @return void
	 */
	public static function render_meta_tags() {
		if ( empty( self::$context['route'] ) || ! empty( self::$context['noindex'] ) ) {
			return;
		}

		$title    = (string) ( self::$context['page_title'] ?? 'Event Penalis' );
		$desc     = (string) ( self::$context['description'] ?? '' );
		$url      = (string) ( self::$context['canonical'] ?? '' );
		$og_image = (string) ( self::$context['og_image'] ?? '' );

		if ( '' !== $url ) {
			echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
			echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
		}
		if ( '' !== $desc ) {
			echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
			echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
		echo '<meta property="og:type" content="website">' . "\n";
		if ( '' !== $og_image ) {
			echo '<meta property="og:image" content="' . esc_url( $og_image ) . '">' . "\n";
			echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		}
	}

	/**
	 * Add scoping body classes on Penalis Event routes.
	 *
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public static function filter_body_class( $classes ) {
		if ( ! empty( self::$context['route'] ) ) {
			$classes[] = 'penalis-event-page';
			$classes[] = 'penalis-event-route-' . sanitize_html_class( (string) self::$context['route'] );
		}

		return $classes;
	}

	/**
	 * Enqueue frontend CSS and route-specific scripts only on `/event/*` pages.
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		if ( empty( self::$context['route'] ) ) {
			return;
		}

		$css_path = PENALIS_EVENT_DIR . 'assets/css/frontend.css';
		wp_enqueue_style(
			'penalis-event-frontend',
			PENALIS_EVENT_URL . 'assets/css/frontend.css',
			array(),
			is_readable( $css_path ) ? (string) filemtime( $css_path ) : PENALIS_EVENT_VERSION
		);

		$route = (string) self::$context['route'];

		if ( in_array( $route, array( 'edition', 'ticket' ), true ) ) {
			$reg_js = PENALIS_EVENT_DIR . 'assets/js/event-register.js';
			wp_enqueue_script(
				'penalis-event-register',
				PENALIS_EVENT_URL . 'assets/js/event-register.js',
				array(),
				is_readable( $reg_js ) ? (string) filemtime( $reg_js ) : PENALIS_EVENT_VERSION,
				true
			);
		}

		if ( 'ticket' === $route && empty( self::$context['not_found'] ) ) {
			self::enqueue_vite_entry( 'src/ticket.ts', 'penalis-event-ticket' );
		}

		if ( 'checkin' === $route && empty( self::$context['forbidden'] ) ) {
			self::enqueue_vite_entry( 'src/checkin.ts', 'penalis-event-checkin' );
		}
	}

	/**
	 * Enqueue a built Vite ES module entry from `build/manifest.json`.
	 *
	 * @param string $entry  Entry key in manifest (`src/ticket.ts`, `src/checkin.ts`).
	 * @param string $handle Script handle.
	 * @return bool
	 */
	public static function enqueue_vite_entry( $entry, $handle ) {
		$manifest_path = PENALIS_EVENT_DIR . 'build/manifest.json';
		if ( ! is_readable( $manifest_path ) ) {
			return false;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$manifest = json_decode( (string) file_get_contents( $manifest_path ), true );
		if ( ! is_array( $manifest ) || empty( $manifest[ $entry ]['file'] ) ) {
			return false;
		}

		$file_rel = ltrim( (string) $manifest[ $entry ]['file'], '/' );
		$url      = PENALIS_EVENT_URL . 'build/' . $file_rel;

		wp_enqueue_script( $handle, $url, array(), PENALIS_EVENT_VERSION, true );
		self::$module_handles[] = $handle;

		if ( ! empty( $manifest[ $entry ]['css'] ) && is_array( $manifest[ $entry ]['css'] ) ) {
			foreach ( $manifest[ $entry ]['css'] as $idx => $css_rel ) {
				wp_enqueue_style(
					$handle . '-css-' . (int) $idx,
					PENALIS_EVENT_URL . 'build/' . ltrim( (string) $css_rel, '/' ),
					array(),
					PENALIS_EVENT_VERSION
				);
			}
		}

		return true;
	}

	/**
	 * Add `type="module"` to Vite bundle script tags.
	 *
	 * @param string $tag    HTML script tag.
	 * @param string $handle Registered handle.
	 * @param string $src    Script URL.
	 * @return string
	 */
	public static function filter_module_script_tag( $tag, $handle, $src ) {
		if ( in_array( $handle, self::$module_handles, true ) ) {
			// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Converts already-enqueued Vite entry handle to type="module".
			return '<script type="module" src="' . esc_url( $src ) . '" id="' . esc_attr( $handle ) . '-js"></script>' . "\n";
		}

		return $tag;
	}

	// -------------------------------------------------------------------------
	// Canonical Public URL Helpers
	// -------------------------------------------------------------------------

	/**
	 * Base URL for `/event/`.
	 *
	 * @return string
	 */
	public static function events_home_url() {
		return home_url( '/event/' );
	}

	/**
	 * Public URL for a series (`/event/<series-slug>/`).
	 *
	 * @param string $series_slug Series slug.
	 * @return string
	 */
	public static function series_url( $series_slug ) {
		return home_url( '/event/' . rawurlencode( (string) $series_slug ) . '/' );
	}

	/**
	 * Public URL for an edition (`/event/<series-slug>/<edition-slug>/`).
	 *
	 * @param string $series_slug  Series slug.
	 * @param string $edition_slug Edition slug.
	 * @return string
	 */
	public static function edition_url( $series_slug, $edition_slug ) {
		return home_url( '/event/' . rawurlencode( (string) $series_slug ) . '/' . rawurlencode( (string) $edition_slug ) . '/' );
	}

	/**
	 * Public bearer URL for a digital ticket (`/event/t/<token>/`).
	 *
	 * @param string $raw_token Raw ticket token.
	 * @return string
	 */
	public static function ticket_url( $raw_token ) {
		return home_url( '/event/t/' . rawurlencode( (string) $raw_token ) . '/' );
	}

	/**
	 * Staff check-in scanner URL (`/event/check-in/`).
	 *
	 * @return string
	 */
	public static function checkin_url() {
		return home_url( '/event/check-in/' );
	}

	/**
	 * Render an escaped inline "Instagram Penalis" anchor (or plain text if URL is cleared).
	 *
	 * @return string Escaped HTML snippet.
	 */
	public static function instagram_link_html() {
		$settings = Penalis_Event_Schema::settings();
		$url      = trim( (string) ( $settings['instagram_url'] ?? '' ) );

		if ( '' === $url ) {
			return 'Instagram Penalis';
		}

		return sprintf(
			'<a class="pe-inline-link" href="%s" target="_blank" rel="noopener noreferrer">Instagram Penalis</a>',
			esc_url( $url )
		);
	}

	/**
	 * Resolve the single currently open Penalis community event announcement
	 * for public theme and writer dashboard integrations, or null when no
	 * edition is currently open for registration.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function open_event_announcement() {
		/**
		 * Filter the open community event announcement payload.
		 *
		 * Return an associative array to override the announcement, `false` to
		 * suppress it completely, or `null` to resolve automatically from open
		 * editions.
		 *
		 * @param array<string,mixed>|false|null $announcement Filtered announcement payload.
		 */
		$filtered = apply_filters( 'penalis_event_open_event_announcement', null );
		if ( false === $filtered ) {
			return null;
		}
		if ( is_array( $filtered ) ) {
			return self::sanitize_open_event_payload( $filtered );
		}

		try {
			$editions = Penalis_Event_Repository::list_editions( array( 'public_only' => true ) );
			if ( ! is_array( $editions ) || empty( $editions ) ) {
				return null;
			}

			$open_editions = array_values(
				array_filter(
					$editions,
					static function ( $edition ) {
						return is_array( $edition )
							&& isset( $edition['effective_status'] )
							&& Penalis_Event_Policy::STATUS_OPEN === (string) $edition['effective_status'];
					}
				)
			);

			if ( empty( $open_editions ) ) {
				return null;
			}

			usort(
				$open_editions,
				static function ( $a, $b ) {
					$date_a = isset( $a['event_date'] ) && '' !== trim( (string) $a['event_date'] ) ? (string) $a['event_date'] : '9999-12-31';
					$date_b = isset( $b['event_date'] ) && '' !== trim( (string) $b['event_date'] ) ? (string) $b['event_date'] : '9999-12-31';
					if ( $date_a !== $date_b ) {
						return strcmp( $date_a, $date_b );
					}
					return (int) ( $b['id'] ?? 0 ) <=> (int) ( $a['id'] ?? 0 );
				}
			);

			$edition  = $open_editions[0];
			$capacity = max( 1, (int) ( $edition['capacity'] ?? 0 ) );
			$count    = max( 0, (int) ( $edition['registration_count'] ?? 0 ) );
			$seats    = max( 0, $capacity - $count );

			$thumbnail_url = '';
			$thumb_id      = isset( $edition['thumbnail_id'] ) ? (int) $edition['thumbnail_id'] : 0;
			if ( $thumb_id > 0 && function_exists( 'wp_get_attachment_image_url' ) ) {
				$raw_thumb = wp_get_attachment_image_url( $thumb_id, 'medium' );
				if ( is_string( $raw_thumb ) && '' !== $raw_thumb ) {
					$thumbnail_url = $raw_thumb;
				}
			}

			$series_slug  = (string) ( $edition['series_slug'] ?? '' );
			$edition_slug = (string) ( $edition['slug'] ?? '' );
			$url          = ( '' !== $series_slug && '' !== $edition_slug )
				? self::edition_url( $series_slug, $edition_slug )
				: self::events_home_url();

			return self::sanitize_open_event_payload(
				array(
					'id'             => (int) ( $edition['id'] ?? 0 ),
					'seriesName'     => (string) ( $edition['series_name'] ?? '' ),
					'name'           => (string) ( $edition['name'] ?? '' ),
					'dateLabel'      => Penalis_Event_Policy::format_short_indonesian_date( (string) ( $edition['event_date'] ?? '' ) ),
					'timeLabel'      => Penalis_Event_Policy::format_time_range( (string) ( $edition['start_time'] ?? '' ), (string) ( $edition['end_time'] ?? '' ) ),
					'venue'          => (string) ( $edition['venue'] ?? '' ),
					'remainingSeats' => $seats,
					'capacity'       => $capacity,
					'thumbnailUrl'   => $thumbnail_url,
					'url'            => $url,
				)
			);
		} catch ( Throwable $e ) {
			return null;
		}
	}

	/**
	 * Validate and normalize an open-event announcement payload.
	 *
	 * @param array<string,mixed> $raw Raw announcement fields.
	 * @return array<string,mixed>|null
	 */
	public static function sanitize_open_event_payload( array $raw ) {
		$id   = isset( $raw['id'] ) ? (int) $raw['id'] : 0;
		$name = isset( $raw['name'] ) ? trim( sanitize_text_field( (string) $raw['name'] ) ) : '';
		$url  = isset( $raw['url'] ) ? esc_url_raw( (string) $raw['url'] ) : '';

		if ( $id <= 0 || '' === $name || '' === $url ) {
			return null;
		}

		$capacity = isset( $raw['capacity'] ) ? max( 1, (int) $raw['capacity'] ) : 1;
		$seats    = isset( $raw['remainingSeats'] ) ? max( 0, (int) $raw['remainingSeats'] ) : 0;
		$thumb    = isset( $raw['thumbnailUrl'] ) ? esc_url_raw( (string) $raw['thumbnailUrl'] ) : '';

		return array(
			'id'             => $id,
			'seriesName'     => isset( $raw['seriesName'] ) ? trim( sanitize_text_field( (string) $raw['seriesName'] ) ) : '',
			'name'           => $name,
			'dateLabel'      => isset( $raw['dateLabel'] ) ? trim( sanitize_text_field( (string) $raw['dateLabel'] ) ) : '',
			'timeLabel'      => isset( $raw['timeLabel'] ) ? trim( sanitize_text_field( (string) $raw['timeLabel'] ) ) : '',
			'venue'          => isset( $raw['venue'] ) ? trim( sanitize_text_field( (string) $raw['venue'] ) ) : '',
			'remainingSeats' => $seats,
			'capacity'       => $capacity,
			'thumbnailUrl'   => $thumb,
			'url'            => $url,
		);
	}
}
