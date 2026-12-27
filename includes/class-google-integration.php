<?php
/**
 * Transporte autenticado para uma implantação Google.
 *
 * @package NativeFormsForGoogle
 */

namespace NativeFormsForGoogle;

defined( 'ABSPATH' ) || exit;

/** Não propaga erros HTTP brutos ao painel. */
final class Google_Integration {
	public static function ready(): bool {
		return defined( 'NFG_SECRET' ) && is_string( NFG_SECRET ) && preg_match( '/^[A-Za-z0-9_-]{43,128}$/D', NFG_SECRET );
	}

	public static function valid( string $form, string $deployment ): bool {
		return preg_match( '/^[a-zA-Z0-9_-]{10,200}$/D', $form ) && preg_match( '/^[a-zA-Z0-9_-]{10,250}$/D', $deployment );
	}

	/** Retorna apenas resultados assinados para a operação solicitada. */
	public static function call( array $config, string $action, array $payload = array() ): array {
		$form       = $config['form'];
		$deployment = $config['deployment'];
		if ( ! self::ready() || ! self::valid( $form, $deployment ) ) {
			return array( 'error' => 'config' );
		}
		$request = array(
			'form'   => $form,
			'action' => $action,
			'time'   => time(),
			'nonce'  => bin2hex( random_bytes( 16 ) ),
		);
		if ( in_array( $action, array( 'submit', 'verify' ), true ) ) {
			$request['revision']  = $config['schema']['revision'];
			$request['operation'] = $payload['operation'];
			$request['answers']   = $payload['answers'];
		}
		if ( 'test' === $action ) {
			if ( ! Schema::valid( $config['schema'] ?? null ) ) {
				return array( 'error' => 'invalid' );
			}
			$path = Flow::sample( $config['schema'], $config['selection'] ?? array() );
			if ( $path['error'] ) {
				return array( 'error' => $path['error'] );
			}
			$request['revision'] = $config['schema']['revision'];
			$request['answers']  = $path['answers'];
		}
		$body = wp_json_encode( $request );
		if ( ! $body || strlen( $body ) > 200000 ) {
			return array( 'error' => 'invalid' );
		}
		$options  = array(
			'redirection'         => 0,
			'timeout'             => 'verify' === $action ? 6 : 20,
			'limit_response_size' => 1048576,
			'cookies'             => array(),
		);
		$response = wp_safe_remote_post(
			'https://script.google.com/macros/s/' . $deployment . '/exec',
			$options + array(
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'body' => $body,
						'mac'  => hash_hmac( 'sha256', 'request:' . $body, NFG_SECRET ),
					)
				),
			)
		);
		$write    = in_array( $action, array( 'test', 'submit', 'verify' ), true );
		$step     = 'POST';
		$fail     = static function ( string $code, int $http = 0 ) use ( $write, &$step ): array {
			// Uma falha após submit não permite concluir que a gravação falhou.
			if ( $write ) {
				return array( 'error' => 'uncertain' );
			}
			return array(
				'error' => $code,
				'step'  => $step,
				'http'  => $http,
			);
		};
		$status   = (int) wp_remote_retrieve_response_code( $response );
		if ( in_array( $status, array( 302, 303 ), true ) ) {
			$url = wp_remote_retrieve_header( $response, 'location' );
			if ( is_string( $url ) && str_starts_with( $url, 'https://accounts.google.com/' ) ) {
				return $fail( 'login', $status );
			}
			if ( ! is_string( $url ) || ! preg_match( '~^https://script\.googleusercontent\.com/macros/echo\?[^\s#]+$~D', $url ) ) {
				return $fail( 'unexpected_redirect', $status );
			}
			$step = 'GET';
			if ( $write ) {
				$options['timeout'] = 'verify' === $action ? 3 : 7;
			}
			$response = wp_safe_remote_get( $url, $options );
			$status   = (int) wp_remote_retrieve_response_code( $response );
		}
		if ( is_wp_error( $response ) ) {
			// Classificar localmente. Não exibir a mensagem bruta, que pode conter a URL temporária.
			$detail = $response->get_error_message();
			$code   = match ( true ) {
				(bool) preg_match( '/timed? out|timeout|cURL error 28\b/i', $detail ) => 'timeout',
				(bool) preg_match( '/resolve host|name resolution|cURL error 6\b/i', $detail ) => 'dns',
				(bool) preg_match( '/SSL|certificate|cURL error (35|60)\b/i', $detail ) => 'tls',
				default => 'network',
			};
			return $fail( $code );
		}
		if ( 200 !== $status ) {
			$reason = match ( $status ) {
				401, 403 => 'forbidden',
				404, 410 => 'not_found',
				429 => 'quota',
				default => 'status',
			};
			return $fail( $reason, $status );
		}
		$raw   = wp_remote_retrieve_body( $response );
		$reply = json_decode( $raw, true, 12 );
		if ( ! is_array( $reply ) ) {
			$reason = match ( true ) {
				'' === trim( $raw ) => 'empty_reply',
				strlen( $raw ) >= $options['limit_response_size'] => 'too_large',
				str_starts_with( ltrim( $raw ), '<' ) => 'html',
				default => 'non_json',
			};
			return $fail( $reason, $status );
		}
		// "denied" não é assinado. Serve somente como aviso, nunca como confirmação.
		if ( 'denied' === ( $reply['error'] ?? null ) ) {
			return $fail( 'denied', $status );
		}
		$body = $reply['body'] ?? null;
		if ( ! is_string( $body ) || ! is_string( $reply['mac'] ?? null ) ||
			! hash_equals( hash_hmac( 'sha256', 'response:' . $body, NFG_SECRET ), $reply['mac'] ) ) {
			return $fail( 'signature', $status );
		}
		$failure = $fail( 'mismatch', $status );
		$data    = json_decode( $body, true, 12 );
		if ( ( $data['nonce'] ?? null ) !== $request['nonce'] || ( $data['action'] ?? null ) !== $action ||
			( $data['form'] ?? null ) !== $form || ! is_array( $data['result'] ?? null ) ) {
			return $failure;
		}
		$result = $data['result'];
		if ( isset( $result['error'] ) ) {
			return $result;
		}
		return match ( $action ) {
			'ping' => true === ( $result['connected'] ?? null ) ? $result : $failure,
			'import' => Schema::valid( $result['schema'] ?? null ) ? $result : array( 'error' => 'invalid' ),
			'submit', 'verify', 'test' => ( 'verify' !== $action || true === ( $result['reused'] ?? null ) ) && ( 'test' === $action || ( $result['operation'] ?? null ) === $request['operation'] ) && true === ( $result['confirmed'] ?? null ) && ( $result['revision'] ?? null ) === $request['revision']
				&& is_bool( $result['reused'] ?? null ) && is_string( $result['id'] ?? null )
				&& preg_match( '/^[A-Za-z0-9_-]{1,512}$/D', $result['id'] ) ? $result : $failure,
			default => $failure,
		};
	}
}
