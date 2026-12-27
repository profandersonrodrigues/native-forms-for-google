<?php
/**
 * Estrutura importada e amostra de homologação.
 *
 * @package NativeFormsForGoogle
 */

namespace NativeFormsForGoogle;

defined( 'ABSPATH' ) || exit;

/** Valida integralmente antes da substituição local. */
final class Schema {
	public static function types(): array {
		return array(
			'TEXT'            => __( 'Resposta curta', 'native-forms-for-google' ),
			'PARAGRAPH_TEXT'  => __( 'Parágrafo', 'native-forms-for-google' ),
			'CHECKBOX'        => __( 'Caixas de seleção', 'native-forms-for-google' ),
			'MULTIPLE_CHOICE' => __( 'Múltipla escolha', 'native-forms-for-google' ),
			'LIST'            => __( 'Lista suspensa', 'native-forms-for-google' ),
			'SCALE'           => __( 'Escala linear', 'native-forms-for-google' ),
		);
	}

	public static function sample( array $item ): string|array|int {
		return match ( $item['type'] ) {
			'SCALE' => $item['min'],
			'CHECKBOX' => array( $item['choices'][0] ),
			default => $item['choices'][0] ?? 'TESTE NFG',
		};
	}

	public static function valid( mixed $schema ): bool {
		if ( ! is_string( $schema['title'] ?? null ) || ! is_string( $schema['description'] ?? null ) ||
			! is_string( $schema['revision'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $schema['revision'] ) ||
			! is_array( $schema['items'] ?? null ) || ! array_is_list( $schema['items'] ) ||
			empty( $schema['items'] ) || count( $schema['items'] ) > 300 ) {
			return false;
		}
		$seen     = array();
		$sections = $schema['sections'] ?? null;
		if ( ! is_array( $sections ) || ! array_is_list( $sections ) || ! $sections || count( $sections ) > 301 ) {
			return false;
		}
		foreach ( $sections as $index => $section ) {
			if ( ! is_string( $section['id'] ?? null ) || isset( $seen[ $section['id'] ] ) ||
				( 0 === $index ? 'start' !== $section['id'] : ! preg_match( '/^-?[0-9]{1,20}$/D', $section['id'] ) ) ||
				! is_string( $section['title'] ?? null ) || ! is_string( $section['description'] ?? null ) ||
				! Flow::destination( $section['next'] ?? null, count( $sections ) ) ) {
				return false;
			}
			$seen[ $section['id'] ] = true;
		}
		$previous = 0;
		$types    = self::types();
		foreach ( $schema['items'] as $q ) {
			if ( ! is_string( $q['id'] ?? null ) || ! preg_match( '/^-?[0-9]{1,20}$/D', $q['id'] ) ||
				isset( $seen[ $q['id'] ] ) || ! is_string( $q['type'] ?? null ) || ! isset( $types[ $q['type'] ] ) ||
				! is_string( $q['title'] ?? null ) || ! is_string( $q['help'] ?? null ) || ! is_bool( $q['required'] ?? null ) ||
				! is_array( $q['choices'] ?? null ) || ! array_is_list( $q['choices'] ) ) {
				return false;
			}
			if ( ! is_int( $q['section'] ?? null ) || $q['section'] < $previous || ! isset( $sections[ $q['section'] ] ) ||
				! is_array( $q['routes'] ?? null ) || ! array_is_list( $q['routes'] ) ||
				( $q['routes'] && ( ! in_array( $q['type'], array( 'LIST', 'MULTIPLE_CHOICE' ), true ) ||
				count( $q['routes'] ) !== count( $q['choices'] ) ) ) ) {
				return false;
			}
			foreach ( $q['routes'] as $route ) {
				if ( null !== $route && ! Flow::destination( $route, count( $sections ) ) ) {
					return false;
				}
			}
			$previous         = $q['section'];
			$seen[ $q['id'] ] = true;
			$choice           = in_array( $q['type'], array( 'MULTIPLE_CHOICE', 'LIST', 'CHECKBOX' ), true );
			if ( $choice !== (bool) $q['choices'] || array_filter( $q['choices'], 'is_string' ) !== $q['choices'] ||
				array_unique( $q['choices'] ) !== $q['choices'] ) {
				return false;
			}
			if ( 'SCALE' === $q['type'] && ( ! in_array( $q['min'] ?? null, array( 0, 1 ), true ) ||
				! is_int( $q['max'] ?? null ) || $q['max'] < 3 || $q['max'] > 10 ||
				! is_string( $q['low'] ?? null ) || ! is_string( $q['high'] ?? null ) ) ) {
				return false;
			}
		}
		return true;
	}
}
