<?php
/**
 * WPML String Translation: macht die im Backend eingegebenen Texte übersetzbar.
 *
 * Betrifft Gruppentitel, Eintragsnamen, Notizen, Info-Text und Werte im Block
 * „Allgemein“. Ohne WPML String Translation haben die Aufrufe keine Wirkung.
 *
 * @package B83\Schneebericht
 */

declare(strict_types=1);

namespace B83\Schneebericht\Integrations;

defined( 'ABSPATH' ) || exit;

final class Wpml {

	/** Domain, unter der die Texte in WPML erscheinen. */
	public const CONTEXT = 'b83-schneebericht-inhalte';

	public function register(): void {
		add_filter( 'b83_schneebericht_text', array( $this, 'translate' ) );
	}

	/**
	 * Registriert den Text bei WPML und gibt die Übersetzung zurück.
	 *
	 * Der Name ist die Prüfsumme des Textes: Eine geänderte Notiz gilt als neuer
	 * Text, so erscheint nie eine veraltete Übersetzung. Kehrt ein Text wieder,
	 * greift die vorhandene Übersetzung.
	 *
	 * @param mixed $text Originaltext.
	 */
	public function translate( $text ): string {
		$text = (string) $text;

		// Reine Zahlen und Maßangaben („8 cm“) braucht niemand zu übersetzen.
		$plain = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( ! preg_match( '/\p{L}{3,}/u', $plain ) ) {
			return $text;
		}

		$name = md5( $text );
		do_action( 'wpml_register_single_string', self::CONTEXT, $name, $text, false, apply_filters( 'wpml_default_language', null ) );

		return (string) apply_filters( 'wpml_translate_single_string', $text, self::CONTEXT, $name );
	}
}
