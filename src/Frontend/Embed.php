<?php
/**
 * Einbettung per iFrame auf anderen (Sub-)Domains.
 *
 * Neuer Endpunkt:  https://example.at/?b83_schneebericht_embed=loipen_postalm&items=a,b&title=0
 *   &format=json  liefert nur das HTML als JSON (Inline-Einbettung, CORS für erlaubte Websites)
 *   &b83_lang=en  gibt den Bericht in dieser Sprache aus (WPML bzw. Sprachdateien in languages/)
 * Alter Endpunkt:  /wp-admin/admin-ajax.php?action=tvb_sb_embed&section=… (bleibt für bestehende Einbindungen erhalten)
 *
 * Welche Websites einbetten dürfen, wird in den Einstellungen gepflegt
 * (Content-Security-Policy frame-ancestors).
 *
 * @package B83\Schneebericht
 */

declare(strict_types=1);

namespace B83\Schneebericht\Frontend;

use B83\Schneebericht\Repository;
use B83\Schneebericht\Sanitizer;

defined( 'ABSPATH' ) || exit;

final class Embed {

	public const QUERY_VAR     = 'b83_schneebericht_embed';
	private const LEGACY_ACTION = 'tvb_sb_embed';

	/** Quellsprache der festen Texte im Code. */
	private const SOURCE_LANGUAGE = 'de';

	public function __construct( private Repository $repository, private Renderer $renderer ) {}

	public function register(): void {
		add_action( 'parse_request', array( $this, 'maybe_handle_request' ), 0 );

		add_action( 'admin_init', array( $this, 'allow_legacy_framing' ), 0 );
		add_action( 'wp_ajax_nopriv_' . self::LEGACY_ACTION, array( $this, 'handle_legacy' ) );
		add_action( 'wp_ajax_' . self::LEGACY_ACTION, array( $this, 'handle_legacy' ) );
	}

	/** URL des Einbettungs-Skripts für Fremdseiten. */
	public static function script_url(): string {
		return add_query_arg( 'ver', B83_SB_VERSION, B83_SB_URL . 'assets/js/embed.js' );
	}

	public function maybe_handle_request(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- öffentlicher, rein lesender Endpunkt.
		if ( ! isset( $_GET[ self::QUERY_VAR ] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$section = sanitize_key( wp_unslash( (string) $_GET[ self::QUERY_VAR ] ) );
		$this->output( $section );
	}

	/** Alter admin-ajax-Endpunkt: WordPress würde dort sonst X-Frame-Options: SAMEORIGIN senden. */
	public function allow_legacy_framing(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && self::LEGACY_ACTION === $_REQUEST['action'] ) {
			remove_action( 'admin_init', 'send_frame_options_header' );
		}
	}

	public function handle_legacy(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( (string) $_GET['section'] ) ) : '';
		$this->output( $section );
	}

	private function output( string $section ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- öffentlicher, rein lesender Endpunkt.
		$items = null;
		if ( isset( $_GET['items'] ) && '' !== $_GET['items'] ) {
			$items = Shortcodes::parse_item_list( sanitize_text_field( wp_unslash( (string) $_GET['items'] ) ) );
		}
		$show_title = ! ( isset( $_GET['title'] ) && '0' === $_GET['title'] );
		$template   = isset( $_GET['template'] ) ? sanitize_key( wp_unslash( (string) $_GET['template'] ) ) : 'default';
		$as_json    = isset( $_GET['format'] ) && 'json' === $_GET['format'];
		$lang       = isset( $_GET['b83_lang'] ) ? self::sanitize_lang( wp_unslash( (string) $_GET['b83_lang'] ) ) : '';
		// phpcs:enable

		$locale = '' !== $lang ? $this->switch_language( $lang ) : '';

		$html = $this->renderer->render_section(
			$section,
			array(
				'title'    => $show_title,
				'items'    => $items,
				'template' => $template,
			)
		);

		$status = 200;
		if ( '' === $html ) {
			$status = 404;
			$html   = '<div class="tvb-sb-embed-error">' . esc_html__( 'Unbekannter Bereich.', 'b83-schneebericht' ) . '</div>';
		}

		if ( $as_json ) {
			$this->send_json( $html, $status );
		}

		$this->send_headers( $status );

		$css = array(
			add_query_arg( 'ver', B83_SB_VERSION, B83_SB_URL . 'assets/css/frontend.css' ),
			add_query_arg( 'ver', B83_SB_VERSION, B83_SB_URL . 'assets/css/embed.css' ),
		);

		$html_lang = '' !== $locale ? str_replace( '_', '-', $locale ) : get_bloginfo( 'language' );

		echo '<!doctype html><html lang="' . esc_attr( $html_lang ) . '"><head><meta charset="utf-8">';
		echo '<meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">';
		echo '<title>' . esc_html( get_bloginfo( 'name' ) ) . '</title>';
		foreach ( $css as $href ) {
			echo '<link rel="stylesheet" href="' . esc_url( $href ) . '">'; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- eigenständiges Dokument ohne Theme.
		}
		echo '</head><body><div id="tvb-sb-embed-root">';
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- im Renderer escaped.
		echo '</div>';
		echo '<script>' . $this->height_script() . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- statischer Code.
		echo '</body></html>';
		exit;
	}

	/**
	 * Inline-Einbettung: nur das HTML des Bereichs plus Adresse des Stylesheets.
	 *
	 * Erlaubte Websites erhalten die CORS-Freigabe. Die Daten selbst sind öffentlich
	 * (dieselben wie im iFrame), die Freigabe steuert nur, wer sie per Skript lesen darf.
	 */
	private function send_json( string $html, int $status ): void {
		if ( ob_get_level() > 0 ) {
			ob_clean();
		}
		if ( ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, nofollow' );
			header( 'X-Content-Type-Options: nosniff' );
			header( 'Cache-Control: public, max-age=60' );
			header( 'Vary: Origin' );
			$origin = $this->allowed_request_origin();
			if ( '' !== $origin ) {
				header( 'Access-Control-Allow-Origin: ' . $origin );
			}
		}
		wp_send_json(
			array(
				'html' => $html,
				'css'  => add_query_arg( 'ver', B83_SB_VERSION, B83_SB_URL . 'assets/css/frontend.css' ),
			),
			$status
		);
	}

	/** Gibt die Herkunft der Anfrage zurück, wenn sie einbetten darf, sonst einen leeren Text. */
	private function allowed_request_origin(): string {
		$raw = isset( $_SERVER['HTTP_ORIGIN'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_ORIGIN'] ) ) : '';
		$origin = Sanitizer::origin( $raw );
		if ( '' === $origin || str_contains( $origin, '*' ) ) {
			return '';
		}

		$own      = wp_parse_url( home_url() );
		$patterns = $this->repository->get_settings()['embed_origins'];
		if ( is_array( $own ) && isset( $own['scheme'], $own['host'] ) ) {
			$patterns[] = strtolower( $own['scheme'] . '://' . $own['host'] . ( isset( $own['port'] ) ? ':' . $own['port'] : '' ) );
		}

		return self::origin_matches( $origin, $patterns ) ? $origin : '';
	}

	/**
	 * Prüft eine Herkunft gegen die Liste. „https://*.example.at“ gilt wie in der
	 * Content-Security-Policy nur für Subdomains, nicht für example.at selbst.
	 *
	 * @param string   $origin   Herkunft ohne Pfad, z. B. https://www.example.at.
	 * @param string[] $patterns Erlaubte Herkünfte.
	 */
	public static function origin_matches( string $origin, array $patterns ): bool {
		foreach ( $patterns as $pattern ) {
			$pattern = (string) $pattern;
			if ( $pattern === $origin ) {
				return true;
			}
			$pos = strpos( $pattern, '://*.' );
			if ( false === $pos ) {
				continue;
			}
			$scheme = substr( $pattern, 0, $pos + 3 );
			$suffix = substr( $pattern, $pos + 4 );
			if ( str_starts_with( $origin, $scheme ) && str_ends_with( $origin, $suffix ) && strlen( $origin ) > strlen( $scheme ) + strlen( $suffix ) ) {
				$sub = substr( $origin, strlen( $scheme ), -strlen( $suffix ) );
				if ( 1 === preg_match( '/^[a-z0-9.-]+$/', $sub ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/** Sprachcode wie „en“, „en-GB“ oder „pt_BR“; alles andere ergibt einen leeren Text. */
	public static function sanitize_lang( string $value ): string {
		$value = str_replace( '_', '-', strtolower( trim( $value ) ) );
		return 1 === preg_match( '/^[a-z]{2,3}(-[a-z0-9]{2,8})?$/', $value ) ? $value : '';
	}

	/**
	 * Schaltet WPML und die Sprachdateien auf die Sprache der einbettenden Seite um.
	 *
	 * @param string $lang Bereinigter Sprachcode.
	 * @return string Verwendete Locale oder leerer Text, wenn nichts umgeschaltet wurde.
	 */
	private function switch_language( string $lang ): string {
		$parts   = explode( '-', $lang );
		$primary = $parts[0];
		$locale  = isset( $parts[1] ) ? $primary . '_' . strtoupper( $parts[1] ) : '';

		$wpml = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
		if ( is_array( $wpml ) && ! empty( $wpml ) ) {
			$code = isset( $wpml[ $lang ] ) ? $lang : ( isset( $wpml[ $primary ] ) ? $primary : '' );
			if ( '' === $code ) {
				// Sprache ist auf dieser Website nicht aktiv: Standardsprache bleibt.
				return '';
			}
			do_action( 'wpml_switch_language', $code );
			if ( ! empty( $wpml[ $code ]['default_locale'] ) ) {
				$locale = (string) $wpml[ $code ]['default_locale'];
			}
		}

		$mo = '' !== $locale ? $this->plugin_mo_file( $locale ) : '';
		if ( '' === $mo ) {
			// Nur „en“ übergeben oder Region ohne eigene Datei: erste passende Sprachdatei nehmen.
			$candidates = glob( B83_SB_DIR . 'languages/b83-schneebericht-' . $primary . '_*.mo' ) ?: array();
			sort( $candidates );
			if ( ! empty( $candidates ) ) {
				$mo = $candidates[0];
				if ( '' === $locale ) {
					$locale = substr( basename( $mo, '.mo' ), strlen( 'b83-schneebericht-' ) );
				}
			}
		}
		if ( '' === $locale && self::SOURCE_LANGUAGE === $primary ) {
			$locale = 'de_DE';
		}

		/**
		 * Locale für die Ausgabe in eingebetteten Berichten.
		 *
		 * @param string $locale Ermittelte Locale (kann leer sein).
		 * @param string $lang   Sprachcode der einbettenden Seite.
		 */
		$filtered = (string) apply_filters( 'b83_schneebericht_embed_locale', $locale, $lang );
		if ( $filtered !== $locale ) {
			$locale = $filtered;
			$mo     = '' !== $locale ? $this->plugin_mo_file( $locale ) : '';
		}

		if ( '' === $locale ) {
			return '';
		}
		if ( '' === $mo && ! str_starts_with( $locale, self::SOURCE_LANGUAGE . '_' ) ) {
			// Keine Übersetzung der festen Texte vorhanden: lieber die Standardsprache behalten.
			return '';
		}

		// Kernübersetzungen (z. B. Datumsformate); schlägt fehl, wenn das Sprachpaket fehlt.
		switch_to_locale( $locale );

		// Eigene Texte immer direkt aus languages/ laden. Für die Quellsprache genügt das Entladen.
		unload_textdomain( 'b83-schneebericht' );
		if ( '' !== $mo ) {
			load_textdomain( 'b83-schneebericht', $mo, $locale );
		}

		return $locale;
	}

	/** Pfad zur Sprachdatei des Plugins für diese Locale oder leerer Text. */
	private function plugin_mo_file( string $locale ): string {
		if ( 1 !== preg_match( '/^[a-z]{2,3}_[A-Za-z0-9]{2,8}$/', $locale ) ) {
			return '';
		}
		$file = B83_SB_DIR . 'languages/b83-schneebericht-' . $locale . '.mo';
		return is_readable( $file ) ? $file : '';
	}

	private function send_headers( int $status ): void {
		if ( headers_sent() ) {
			return;
		}
		status_header( $status );
		header_remove( 'X-Frame-Options' );
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Cache-Control: public, max-age=60' );

		$ancestors = array_merge( array( "'self'" ), $this->repository->get_settings()['embed_origins'] );
		header( 'Content-Security-Policy: frame-ancestors ' . implode( ' ', $ancestors ) );
	}

	/** Meldet die Inhaltshöhe an die einbettende Seite (neues und altes Nachrichtenformat). */
	private function height_script(): string {
		return '(function(){var last=0;function post(){var h=Math.ceil(document.documentElement.scrollHeight||document.body.scrollHeight);'
			. 'if(h===last)return;last=h;try{parent.postMessage({type:"b83-sb-embed-height",height:h},"*");'
			. 'parent.postMessage({type:"tvb-sb-embed-height",height:h},"*");}catch(e){}}'
			. 'window.addEventListener("load",post);setTimeout(post,50);setTimeout(post,300);setTimeout(post,1000);'
			. 'if("ResizeObserver" in window){new ResizeObserver(post).observe(document.body);}})();';
	}
}
