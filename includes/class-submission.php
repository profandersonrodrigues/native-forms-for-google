<?php
/**
 * Recebimento público de respostas.
 *
 * @package NativeFormsForGoogle
 */

namespace NativeFormsForGoogle;

defined( 'ABSPATH' ) || exit;

/** Não devolve metadados privados nem respostas do Google ao navegador. */
final class Submission {
	public static function register(): void {
		register_rest_route(
			'native-forms-for-google/v1',
			'/forms/(?P<nfg_id>[1-9][0-9]{0,8})/responses',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( self::class, 'receive' ),
			)
		);
	}

	public static function local_path( string $path ): bool {
		return (bool) preg_match( '~^/(?!/)[a-zA-Z0-9/_-]*$~D', $path );
	}

	public static function success( array $config ): string {
		return ! empty( $config['success'] ) ? $config['success'] : __( 'Obrigado! Sua resposta foi registrada.', 'native-forms-for-google' );
	}

	/** Token público compatível com cache. A limitação de tráfego é independente. */
	public static function token( array $config, int $offset = 0 ): string {
		return wp_hash( 'nfg|' . $config['public'] . '|' . $config['schema']['revision'] . '|' . ( floor( time() / DAY_IN_SECONDS ) - $offset ) );
	}

	/** O maxlength do HTML mede unidades UTF-16. Um caractere suplementar ocupa duas. */
	private static function valid_text( mixed $value, int $limit ): bool {
		if ( ! is_string( $value ) || strlen( $value ) > 4 * $limit ) {
			return false;
		}
		$points = preg_match_all( '/./us', $value );
		$pairs  = preg_match_all( '/[\x{10000}-\x{10FFFF}]/u', $value );
		return false !== $points && false !== $pairs && $points + $pairs <= $limit;
	}

	private static function limited( int $id ): bool {
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key   = 'nfg_rl_' . wp_hash( $id . '|' . $ip . '|' . floor( time() / MINUTE_IN_SECONDS ) );
		$count = (int) get_transient( $key );
		if ( $count >= 10 ) {
			return true;
		}
		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
		return false;
	}

	private static function error( string $code, int $status ): \WP_Error {
		$message = match ( $code ) {
			'stale' => __( 'O formulário mudou ou expirou. Atualize a página antes de continuar.', 'native-forms-for-google' ),
			'limited' => __( 'Muitas tentativas. Aguarde um minuto e tente novamente.', 'native-forms-for-google' ),
			'uncertain' => __( 'Não foi possível confirmar o registro. Tente novamente nesta página para consultar o mesmo envio.', 'native-forms-for-google' ),
			'unavailable' => __( 'Formulário indisponível. Tente mais tarde.', 'native-forms-for-google' ),
			default => __( 'Revise os campos obrigatórios e as alternativas selecionadas.', 'native-forms-for-google' ),
		};
		return new \WP_Error( $code, $message, array( 'status' => $status ) );
	}

	public static function receive( \WP_REST_Request $request ): \WP_Error|\WP_REST_Response {
		$id     = (int) ( $request->get_url_params()['nfg_id'] ?? 0 );
		$config = Forms::get( $id );
		if ( empty( $config['public'] ) || ! Google_Integration::ready() || ! Schema::valid( $config['schema'] ?? null ) ) {
			return self::error( 'unavailable', 404 );
		}
		$origin = $request->get_header( 'origin' );
		$token  = (string) $request->get_header( 'x-nfg-token' );
		if ( ( $origin && ! str_starts_with( home_url( '/' ), $origin . '/' ) ) ||
			! ( hash_equals( self::token( $config ), $token ) || hash_equals( self::token( $config, 1 ), $token ) ) ) {
			return self::error( 'stale', 403 );
		}
		if ( self::limited( $id ) ) {
			return self::error( 'limited', 429 );
		}
		if ( 'POST' !== $request->get_method() || ! $request->is_json_content_type() || strlen( $request->get_body() ) > 65536 ) {
			return self::error( 'invalid', 400 );
		}
		$data = $request->get_json_params();
		if ( ! is_array( $data ) || array_diff_key( $data, array_flip( array( 'answers', 'operation', 'website' ) ) ) ) {
			return self::error( 'invalid', 400 );
		}
		if ( '' !== ( $data['website'] ?? null ) || ! is_string( $data['operation'] ?? null ) ||
			! preg_match( '/^[a-f0-9]{32}$/D', $data['operation'] ) || ! is_array( $data['answers'] ?? null ) ||
			! array_is_list( $data['answers'] ) || count( $data['answers'] ) !== count( $config['schema']['items'] ) ) {
			return self::error( 'invalid', 400 );
		}
		$values = $data['answers'];
		foreach ( $config['schema']['items'] as $i => $q ) {
			if ( null === $values[ $i ] || ! in_array( $q['type'], array( 'TEXT', 'PARAGRAPH_TEXT' ), true ) ) {
				continue;
			}
			if ( ! self::valid_text( $values[ $i ], 'TEXT' === $q['type'] ? 500 : 5000 ) ) {
				return self::error( 'invalid', 422 );
			}
			$text         = 'TEXT' === $q['type'] ? sanitize_text_field( $values[ $i ] ) : sanitize_textarea_field( $values[ $i ] );
			$values[ $i ] = '' === $text ? null : $text;
		}
		$path = Flow::resolve( $config['schema'], $values );
		if ( $path['error'] || $path['answers'] !== $values ) {
			return self::error( 'invalid', 422 );
		}
		$data['answers'] = $path['answers'];
		$start           = microtime( true );
		$result          = Google_Integration::call( $config, 'submit', $data );
		$duration        = microtime( true ) - $start;
		$timing          = 'nfg_submit;dur=' . (int) round( 1000 * $duration );
		if ( 'uncertain' === ( $result['error'] ?? '' ) && $duration < 28 ) {
			// Só consulta. Uma falha na consulta mantém a operação original pendente.
			$check   = Google_Integration::call( $config, 'verify', $data );
			$timing .= ', nfg_verify;dur=' . (int) round( 1000 * ( microtime( true ) - $start - $duration ) );
			if ( true === ( $check['confirmed'] ?? false ) && ! isset( $check['error'] ) ) {
				$result = $check;
			}
		}
		if ( isset( $result['error'] ) ) {
			return match ( $result['error'] ) {
				'changed', 'unsupported', 'settings' => self::error( 'stale', 409 ),
				'invalid', 'empty', 'cycle' => self::error( 'invalid', 422 ),
				'closed', 'disabled', 'busy' => self::error( 'unavailable', 503 ),
				default => self::error( 'uncertain', 502 ),
			};
		}
		$redirect = $config['redirect'] ?? '';
		return new \WP_REST_Response(
			array(
				'confirmed' => true,
				'message'   => self::success( $config ),
				'formatted' => wp_kses( $config['success_html'] ?? '', Intro::allowed(), array( 'http', 'https', 'mailto' ) ),
				'redirect'  => self::local_path( $redirect ) ? $redirect : '',
			),
			200,
			array(
				'Cache-Control' => 'no-store',
				'Server-Timing' => $timing,
			)
		);
	}
}
