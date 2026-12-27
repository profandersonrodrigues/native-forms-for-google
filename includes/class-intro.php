<?php
/**
 * Apresentação local da primeira seção.
 *
 * @package NativeFormsForGoogle
 */

namespace NativeFormsForGoogle;

defined( 'ABSPATH' ) || exit;

final class Intro {
	/** O Forms fornece texto simples. Cada quebra explícita inicia uma linha espaçada. */
	public static function imported( string $text ): string {
		$lines = preg_split( '/\R/u', trim( $text ) );
		$html  = '';
		foreach ( $lines as $line ) {
			$html .= '<p>' . ( '' === trim( $line ) ? '<br>' : esc_html( $line ) ) . '</p>';
		}
		return '' === trim( $text ) ? '' : $html;
	}

	public static function allowed(): array {
		return array(
			'p'      => array(),
			'br'     => array(),
			'b'      => array(),
			'strong' => array(),
			'i'      => array(),
			'em'     => array(),
			'u'      => array(),
			'ul'     => array(),
			'ol'     => array(),
			'li'     => array(),
			'a'      => array(
				'href'  => true,
				'title' => true,
			),
		);
	}

	public static function clean( string $value ): string {
		$html = wp_kses( $value, self::allowed(), array( 'https', 'http', 'mailto' ) );
		return '' === trim( wp_strip_all_tags( $html ) ) ? '' : wpautop( force_balance_tags( $html ) );
	}
}
