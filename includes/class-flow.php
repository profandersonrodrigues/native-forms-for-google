<?php
/**
 * Navegação por seções.
 *
 * @package NativeFormsForGoogle
 */

namespace NativeFormsForGoogle;

defined( 'ABSPATH' ) || exit;

/** Resolve o percurso exclusivamente a partir da estrutura importada. */
final class Flow {
	public static function destination( mixed $target, int $count ): bool {
		return in_array( $target, array( 'CONTINUE', 'RESTART', 'SUBMIT' ), true )
			|| ( is_int( $target ) && 0 < $target && $target < $count );
	}

	public static function label( mixed $target ): string {
		return match ( $target ) {
			'CONTINUE' => __( 'Próxima seção', 'native-forms-for-google' ),
			'RESTART' => __( 'Reiniciar', 'native-forms-for-google' ),
			'SUBMIT' => __( 'Enviar', 'native-forms-for-google' ),
			null => __( 'Usar regra da seção', 'native-forms-for-google' ),
			default => __( 'Seção', 'native-forms-for-google' ) . ' ' . ( $target + 1 ),
		};
	}

	/** Índices de alternativas de homologação, nunca destinos informados pelo navegador. */
	public static function sample( array $schema, array $selection = array() ): array {
		$values = array();
		foreach ( $schema['items'] as $i => $item ) {
			$values[] = $item['routes'] ? $item['choices'][ $selection[ $i ] ?? 0 ] : Schema::sample( $item );
		}
		return self::resolve( $schema, $values );
	}

	private static function accepts( array $q, mixed $value ): bool {
		if ( null === $value || ( '' === $value && 'CHECKBOX' !== $q['type'] ) || ( array() === $value && 'CHECKBOX' === $q['type'] ) ) {
			return ! $q['required'];
		}
		return match ( $q['type'] ) {
			'TEXT', 'PARAGRAPH_TEXT' => is_string( $value ) && ( ! $q['required'] || '' !== trim( $value ) ),
			'MULTIPLE_CHOICE', 'LIST' => in_array( $value, $q['choices'], true ),
			'SCALE' => is_int( $value ) && $value >= $q['min'] && $value <= $q['max'],
			'CHECKBOX' => is_array( $value ) && array_is_list( $value ) &&
				array_filter( $value, 'is_string' ) === $value && array_unique( $value ) === $value &&
				! array_diff( $value, $q['choices'] ),
			default => false,
		};
	}

	/** Valores fora do percurso são sempre eliminados antes da comunicação. */
	public static function resolve( array $schema, array $values ): array {
		$sections = $schema['sections'];
		$page     = 0;
		$pages    = array();
		$answers  = array_fill( 0, count( $schema['items'] ), null );
		$error    = '';
		while ( 'SUBMIT' !== $page ) {
			if ( in_array( $page, $pages, true ) ) {
				$error = 'cycle';
				break;
			}
			$pages[] = $page;
			$next    = $sections[ $page ]['next'];
			foreach ( $schema['items'] as $i => $item ) {
				if ( $item['section'] !== $page ) {
					continue;
				}
				$value = $values[ $i ] ?? null;
				if ( ! self::accepts( $item, $value ) ) {
					$error = 'invalid';
					break 2;
				}
				$answers[ $i ] = $value;
				if ( $item['routes'] && null !== $value && '' !== $value ) {
					$choice = array_search( $value, $item['choices'], true );
					$next   = $item['routes'][ $choice ] ?? $next;
				}
			}
			if ( count( $sections ) - 1 === $page ) {
				break;
			}
			$page = match ( $next ) {
				'CONTINUE' => $page + 1,
				'RESTART' => 0,
				default => $next,
			};
		}
		if ( ! $error && ! array_filter( $answers, static fn( $answer ) => null !== $answer ) ) {
			$error = 'empty';
		}
		return compact( 'pages', 'answers', 'error' );
	}
}
