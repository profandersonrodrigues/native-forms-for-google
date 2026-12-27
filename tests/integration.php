<?php
/**
 * Integração local com Code.gs e serviços Google simulados.
 *
 * @package NativeFormsForGoogle
 */

use NativeFormsForGoogle\Forms;
use NativeFormsForGoogle\Admin;
use NativeFormsForGoogle\Connection;
use NativeFormsForGoogle\Google_Integration;
use NativeFormsForGoogle\Schema;

defined( 'ABSPATH' ) || exit;
define( 'NFG_SECRET', hash( 'sha256', 'fixture-local-nfg' ) );

function nfg_expect( $ok, $step ) {
	if ( ! $ok ) {
		throw new RuntimeException( $step );
	}
}

$edit_link = 'https://docs.google.com/forms/d/test_form_id/edit';
$app_link  = 'https://script.google.com/macros/s/test_deployment/exec';
$expected_destination = array( 'form' => 'test_form_id', 'deployment' => 'test_deployment' );
foreach ( array( 'test_form_id', $edit_link, $edit_link . '#responses', str_replace( '/forms/', '/forms/u/0/', $edit_link ) ) as $input ) {
	nfg_expect( Connection::destination( $input, $app_link ) === $expected_destination, 'ID ou link de edição' );
}
nfg_expect( Connection::destination( str_replace( '/edit', '/viewform', $edit_link ), $app_link )['error'] === 'form_id', 'Link de resposta' );
foreach ( array( str_replace( '/exec', '/dev', $app_link ), $app_link . '?test=1', str_replace( 'google.com', 'example.org', $app_link ) ) as $bad_url ) {
	nfg_expect( Connection::destination( 'test_form_id', $bad_url )['error'] === 'web_app', 'Implantação inválida' );
}
$mode  = '';
$reply = '';
$url   = 'https://script.google.com/macros/s/implantacao-ficticia/exec';
$echo  = 'https://script.googleusercontent.com/macros/echo?x=1';
$mock  = static function ( $pre, $args, $target ) use ( &$mode, &$reply, $url, $echo ) {
	if ( $target === $echo ) {
		nfg_expect( 'GET' === $args['method'] && empty( $args['body'] ), 'GET sem corpo' );
		if ( 'dns' === $mode ) {
			return new WP_Error( 'network', 'cURL error 6: secret-link' );
		}
		return array( 'response' => array( 'code' => '200' ), 'body' => $reply );
	}
	nfg_expect( $url === $target && 'POST' === $args['method'] && 0 === $args['redirection'], 'Destino HTTP' );
	nfg_expect( ! str_contains( $args['body'], NFG_SECRET ), 'Segredo no corpo' );
	if ( 'login' === $mode ) {
		return array( 'response' => array( 'code' => '302' ), 'headers' => array( 'location' => 'https://accounts.google.com/secret-link' ) );
	}
	if ( 'timeout_ping' === $mode ) {
		return new WP_Error( 'http_request_failed', 'cURL error 28: secret-link' );
	}
	if ( 'denied' === $mode ) {
		return array( 'response' => array( 'code' => 200 ), 'body' => '{"error":"denied"}' );
	}
	if ( 'forbidden' === $mode ) {
		return array( 'response' => array( 'code' => 403 ), 'body' => 'secret-link' );
	}
	if ( 'html' === $mode ) {
		return array( 'response' => array( 'code' => 200 ), 'body' => '<html>login</html>' );
	}
	if ( 'redirect' === $mode ) {
		return array( 'response' => array( 'code' => 302 ), 'headers' => array( 'location' => 'https://example.org/' ) );
	}
	$file = wp_generate_uuid4() . '.json';
	file_put_contents( '/checks/request.tmp', wp_json_encode( array( 'mode' => $mode, 'envelope' => $args['body'], 'file' => $file ) ) );
	rename( '/checks/request.tmp', '/checks/request.json' );
	$path = '/checks/' . $file;
	for ( $i = 0; $i < 250 && ! is_file( $path ); ++$i ) {
		usleep( 20000 );
		clearstatcache();
	}
	nfg_expect( is_file( $path ), 'Ponte Node' );
	$reply = file_get_contents( $path );
	unlink( $path );
	if ( 'recover' === $mode && 'submit' === json_decode( json_decode( $args['body'], true )['body'], true )['action'] ) {
		return new WP_Error( 'timeout' );
	}
	if ( 'timeout' === $mode ) {
		return new WP_Error( 'timeout' );
	}
	if ( 'tamper' === $mode ) {
		$reply = str_replace( 'receipt-1', 'receipt-2', $reply );
	}
	return array( 'response' => array( 'code' => 302 ), 'headers' => array( 'location' => $echo ) );
};
add_filter( 'pre_http_request', $mock, 10, 3 );
$stop = static function () {
	throw new LogicException( 'redirect' );
};
add_filter( 'wp_redirect', $stop );
function nfg_admin_post( $operation, $extra = array() ) {
	$id = $extra['nfg_id'] ?? ( 'save' === $operation ? '0' : '1' );
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST = $_REQUEST = $extra + array(
		'operation' => $operation, 'nfg_id' => $id,
		( 'save' === $operation ? '_wpnonce' : ( 'publish' === $operation ? 'nfg_publish' : 'nfg_nonce' ) ) => wp_create_nonce( Connection::nonce_action( Forms::get( (int) $id ), (int) $id ) ),
	);
	try {
		Connection::handle();
	} catch ( LogicException $ex ) {
		nfg_expect( 'redirect' === $ex->getMessage(), 'Redirect' );
	}
	return get_transient( 'nfg_notice_' . get_current_user_id() );
}
add_filter( 'wp_die_handler', $deny );
try {
	nfg_admin_post( 'save', array( '_wpnonce' => 'invalid' ) );
	throw new RuntimeException( 'CSRF' );
} catch ( RuntimeException $ex ) {
	nfg_expect( 403 === $ex->getCode(), 'CSRF' );
}
remove_filter( 'wp_die_handler', $deny );
$settings = array( 'form' => 'formulario-ficticio', 'url' => $url );
nfg_expect( nfg_admin_post( 'save', array( 'url' => 'https://example.org/' ) + $settings )[0], 'URL inválida' );
nfg_expect( ! nfg_admin_post( 'save', $settings )[0], 'Salvar' );
$_GET = array( 'page' => 'nfg-edit', 'nfg_id' => '1' );
foreach ( array( 'dns' => 'GET script.googleusercontent.com', 'login' => 'pediu login', 'timeout_ping' => 'Tempo de espera', 'denied' => 'NFG_FORM_ID', 'html' => 'HTML', 'forbidden' => 'HTTP 403', 'redirect' => 'bloqueado' ) as $mode => $fragment ) {
	$notice = nfg_admin_post( 'ping' );
	nfg_expect( $notice[0] && str_contains( $notice[1], $fragment ) && ! str_contains( $notice[1], 'secret-link' ), 'Diagnóstico ' . $mode );
}
$mode = '';
nfg_expect( ! nfg_admin_post( 'ping' )[0], 'Ping' );
nfg_expect( ! nfg_admin_post( 'import' )[0], 'Importação' );
$config = Forms::get( 1 );
nfg_expect( 6 === count( $config['schema']['items'] ) && ! str_contains( wp_json_encode( $config ), NFG_SECRET ), 'Estrutura' );
$bad = $config['schema'];
$bad['items'][5]['max'] = 100;
nfg_expect( ! Schema::valid( $bad ), 'Escala' );
$mode = 'unsupported';
$msg = nfg_admin_post( 'import' );
nfg_expect( $msg[0] && str_contains( $msg[1], 'GRID' ) && str_contains( $msg[1], 'DATE' ) && $config === Forms::get( 1 ), 'Importação atômica' );
ob_start();
Admin::render();
$page = ob_get_clean();
nfg_expect( ! str_contains( $page, NFG_SECRET ) && str_contains( $page, '&lt;script&gt;' ) && str_contains( $page, 'TESTE NFG' ), 'Escape e prévia' );
nfg_expect( nfg_admin_post( 'test' )[0], 'Confirmação' );
foreach ( array( 'html', 'redirect', 'timeout', 'tamper', 'missing' ) as $mode ) {
	nfg_expect( 'uncertain' === Google_Integration::call( $config, 'test' )['error'], $mode );
}
$mode = '';
$msg = nfg_admin_post( 'test', array( 'confirm' => 'yes' ) );
nfg_expect( ! $msg[0] && str_contains( $msg[1], 'reconfirmado' ) && str_contains( $msg[1], 'receipt-1' ), 'Recibo anterior' );
$mode = 'sections';
nfg_expect( ! nfg_admin_post( 'import' )[0], 'Importação de seções' );
$schema = Forms::get( 1 )['schema'];
nfg_expect( 6 === count( $schema['sections'] ) && 13 === count( $schema['items'] ), 'Estrutura de referência' );
$bad = $schema;
$bad['items'][8]['routes'][0] = 99;
nfg_expect( ! Schema::valid( $bad ), 'Destino inexistente' );
$long = NativeFormsForGoogle\Flow::sample( $schema );
nfg_expect( array( 0, 1, 2, 3, 4, 5 ) === $long['pages'], 'Percurso longo' );
$values = $long['answers'];
$values[9] = null;
nfg_expect( 'invalid' === NativeFormsForGoogle\Flow::resolve( $schema, $values )['error'], 'Obrigatória ativa' );
$values[8] = 'B';
$short = NativeFormsForGoogle\Flow::resolve( $schema, $values );
nfg_expect( ! $short['error'] && 5 === count( $short['pages'] ) && array_fill( 0, 4, null ) === array_slice( $short['answers'], 9 ), 'Descartar seção omitida' );
$bad['items'][8]['routes'][0] = 'RESTART';
nfg_expect( 'cycle' === NativeFormsForGoogle\Flow::sample( $bad )['error'], 'Ciclo' );
$early = array( 'confirm' => 'yes', 'selection' => array( 8 => '1' ) );
$full = array( 'confirm' => 'yes', 'selection' => array( 8 => '0' ) );
nfg_expect( nfg_admin_post( 'test', $early )[0], 'Exigir revisão da escolha' );
nfg_expect( nfg_admin_post( 'preview', array( 'selection' => array( 8 => '8' ) ) )[0], 'Alternativa inválida' );
foreach ( array( $early, $full ) as $choice ) {
	nfg_expect( ! nfg_admin_post( 'preview', $choice )[0], 'Prévia' );
	ob_start();
	Admin::render();
	$html = ob_get_clean();
	nfg_expect( substr_count( $html, 'Valor de teste' ) === ( $choice === $early ? 9 : 13 ), 'Prévia filtrada' );
	nfg_expect( ! nfg_admin_post( 'test', $choice )[0], 'Gravação por percurso' );
	nfg_expect( str_contains( nfg_admin_post( 'test', $choice )[1], 'reconfirmado' ), 'Duplicidade por percurso' );
}
// Rota anônima, publicação explícita e respostas com recibos independentes.
$shortcode = '[native_google_form id="1"]';
nfg_expect( '' === do_shortcode( $shortcode ), 'Desativado por padrão' );
nfg_expect( ! wp_script_is( 'nfg-form' ) && ! wp_style_is( 'nfg-form' ), 'Recursos carregados sem formulário' );
$sample = NativeFormsForGoogle\Intro::imported( "A\r\nB\n\nC\rD<script>" );
nfg_expect( '<p>A</p><p>B</p><p><br></p><p>C</p><p>D&lt;script&gt;</p>' === $sample, 'Quebras e escape da introdução' );
$rich = array( 'intro' => '<strong>Curso</strong><em>Teste</em><a href="javascript:bad" onclick="bad">Link</a><img src=x>', 'use_intro' => 'yes', 'enable' => 'yes' );
nfg_expect( ! nfg_admin_post( 'publish', $rich )[0], 'Salvar introdução' );
$formatted = do_shortcode( $shortcode );
nfg_expect( str_contains( $formatted, '<strong>Curso</strong><em>Teste</em>' ) && ! preg_match( '/onclick|javascript:|<img/', $formatted ), 'Formatação segura' );
nfg_expect( ! nfg_admin_post( 'publish', array( 'intro' => 'Descartar' ) )[0] && ! isset( Forms::get( 1 )['intro'] ), 'Restaurar texto importado' );
$publish = array( 'enable' => 'yes', 'success' => 'Recebemos sua inscrição!', 'redirect' => '/obrigado/' );
nfg_expect( nfg_admin_post( 'publish', array( 'redirect' => '//example.org' ) + $publish )[0], 'Redirecionamento externo' );
nfg_expect( ! nfg_admin_post( 'publish', $publish )[0], 'Habilitação pública' );
$legacy = Forms::get( 1 );
unset( $legacy['success_html'] );
$old_post = Forms::index()['posts'][1];
update_option( 'nfg_connection', $legacy, false );
delete_option( 'nfg_registry' );
wp_delete_post( $old_post, true );
nfg_expect( str_contains( do_shortcode( $shortcode ), 'nfg-form' ), 'Continuidade antes da migração' );
Forms::migrate();
Forms::migrate();
$cfg = Forms::get( 1 );
nfg_expect( $legacy === $cfg && ! get_option( 'nfg_connection' ) && 1 === count( Forms::index()['posts'] ), 'Migração da beta.1' );
$html = do_shortcode( $shortcode );
nfg_expect( str_contains( $html, 'nfg-form' ) && ! str_contains( $html, NFG_SECRET ) &&
	! str_contains( $html, $cfg['form'] ) && ! str_contains( $html, $cfg['deployment'] ) &&
	! str_contains( $html, '<script>teste' ), 'Shortcode com escape' );
nfg_expect( '' === do_shortcode( '[native_google_form id="2"]' ), 'ID não autorizado' );
nfg_expect( wp_script_is( 'nfg-form' ) && ( wp_style_is( 'nfg-form' ) || wp_style_is( 'nfg-form', 'done' ) ), 'Recursos ausentes' );
nfg_expect( $html !== do_shortcode( $shortcode ), 'Instâncias com IDs repetidos' );
ob_start();
wp_print_styles( 'nfg-form' );
$styles = ob_get_clean();
nfg_expect( 1 === substr_count( $styles, '--nfg-loaded' ) && str_contains( $styles, '.nfg-card' ) && str_contains( $styles, '<style' ), 'CSS incorporado uma vez' );
file_put_contents( '/checks/sections.html', $styles . $html );
$token = NativeFormsForGoogle\Submission::token( $cfg );
$payload = array( 'operation' => str_repeat( 'c', 32 ), 'answers' => $short['answers'], 'website' => '' );
function nfg_public( $data, $token, $origin = '', $number = 1 ) {
	$request = new WP_REST_Request( 'POST', "/native-forms-for-google/v1/forms/$number/responses" );
	$request->set_header( 'Content-Type', 'application/json' );
	$request->set_header( 'X-NFG-Token', $token );
	$request->set_header( 'Origin', $origin ? $origin : untrailingslashit( home_url() ) );
	$request->set_body( wp_json_encode( $data ) );
	return rest_do_request( $request );
}
wp_set_current_user( 0 );
nfg_expect( 403 === nfg_public( $payload, 'bad' )->get_status(), 'Token' );
nfg_expect( 403 === nfg_public( $payload, $token, 'https://example.org' )->get_status(), 'Origem' );
$old_ip = $_SERVER['REMOTE_ADDR'] ?? '';
$_SERVER['REMOTE_ADDR'] = '192.0.2.88';
nfg_expect( 403 === nfg_public( $payload, NativeFormsForGoogle\Submission::token( $cfg, 2 ) )->get_status(), 'Token expirado' );
nfg_expect( 400 === nfg_public( array( 'extra' => 'x' ) + $payload, $token )->get_status(), 'Chave inesperada' );
nfg_expect( 400 === nfg_public( array( 'operation' => 'x' ) + $payload, $token )->get_status(), 'Operação inválida' );
foreach ( array( str_repeat( 'a', 501 ), str_repeat( '🙂', 251 ), array( 'texto' ) ) as $invalid_text ) {
	$bad = $payload;
	$bad['answers'][7] = $invalid_text;
	nfg_expect( 422 === nfg_public( $bad, $token )->get_status(), 'Texto fora do limite ou tipo inválido' );
}
$_SERVER['REMOTE_ADDR'] = $old_ip;
nfg_expect( 400 === nfg_public( array( 'website' => 'spam' ) + $payload, $token )->get_status(), 'Armadilha' );
$bad = $payload;
$bad['answers'][9] = 'omitida';
nfg_expect( 422 === nfg_public( $bad, $token )->get_status(), 'Campo fora da rota' );
$bad = $payload;
$bad['answers'][8] = 'inválida';
nfg_expect( 422 === nfg_public( $bad, $token )->get_status(), 'Alternativa inválida' );
$bad['answers'][8] = null;
nfg_expect( 422 === nfg_public( $bad, $token )->get_status(), 'Campo obrigatório' );
$ok = nfg_public( $payload, $token )->get_data();
nfg_expect( true === ( $ok['confirmed'] ?? false ) && '/obrigado/' === $ok['redirect'] &&
	$ok['message'] === $publish['success'] && ! isset( $ok['id'] ), 'Envio REST ' . ( $ok['code'] ?? '' ) );
nfg_expect( $ok === nfg_public( $payload, $token )->get_data(), 'Mesma operação' );
$payload['operation'] = str_repeat( 'd', 32 );
nfg_expect( $ok === nfg_public( $payload, $token )->get_data(), 'Outra pessoa' );
$payload['answers'] = $long['answers'];
nfg_expect( 502 === nfg_public( $payload, $token )->get_status(), 'Não reutilizar operação com valores alterados' );
$payload['operation'] = str_repeat( 'e', 32 );
nfg_expect( $ok === nfg_public( $payload, $token )->get_data(), 'Percurso público completo' );
nfg_public( $payload, $token );
nfg_expect( 429 === nfg_public( $payload, $token )->get_status(), 'Limite' );
wp_set_current_user( 1 );
$mode = '';
nfg_expect( ! nfg_admin_post( 'import' )[0] && '' === do_shortcode( $shortcode ), 'Desativar após mudança' );
nfg_expect( ! nfg_admin_post( 'publish', $publish )[0], 'Ativar os seis tipos' );
file_put_contents( '/checks/types.html', $styles . do_shortcode( $shortcode ) );
$first = Forms::get( 1 );
nfg_expect( nfg_admin_post( 'save', $settings )[0], 'Cadastro duplicado' );
nfg_expect( ! nfg_admin_post( 'save', array( 'form' => 'segundo-formulario' ) )[0], 'Segundo cadastro' );
nfg_expect( Forms::get( 2 )['deployment'] === $first['deployment'], 'Implantação compartilhada' );
$second = array( 'nfg_id' => '2' );
nfg_expect( ! nfg_admin_post( 'import', $second )[0], 'Importar segundo formulário' );
nfg_expect( '' === do_shortcode( '[native_google_form id="2"]' ), 'Novo formulário inativo' );
nfg_expect( ! nfg_admin_post( 'publish', $second + array( 'enable' => 'yes', 'success' => '<strong>Segundo</strong><a href="https://example.org/">Abrir</a><img src=x onerror=bad>' ) )[0], 'Ativar segundo' );
$two = Forms::get( 2 );
$both = do_shortcode( $shortcode . '[native_google_form id="2"]' );
nfg_expect( substr_count( $both, 'class="nfg-form"' ) === 2 && str_contains( $both, 'forms/2/responses' ) && ! str_contains( $both, $two['form'] ), 'Dois shortcodes' );
file_put_contents( '/checks/both.html', $styles . $both );
$data = array( 'operation' => str_repeat( '9', 32 ), 'answers' => NativeFormsForGoogle\Flow::sample( $two['schema'] )['answers'], 'website' => '' );
$token2 = NativeFormsForGoogle\Submission::token( $two );
nfg_expect( 403 === nfg_public( $data, NativeFormsForGoogle\Submission::token( $first ), '', 2 )->get_status(), 'Token cruzado' );
$mode = 'recover';
$recovered = nfg_public( $data, $token2, '', 2 );
nfg_expect( str_contains( $recovered->get_headers()['Server-Timing'] ?? '', 'nfg_verify' ), 'Consulta automática após timeout' );
$reply2 = $recovered->get_data();
$mode = '';
nfg_expect( ! empty( $reply2['confirmed'] ) && str_contains( $reply2['formatted'], '<strong>Segundo</strong>' ) && ! str_contains( $reply2['formatted'], 'onerror' ) && '' === $reply2['redirect'], 'Confirmação isolada' );
nfg_expect( ! nfg_admin_post( 'pause', $second )[0] && Forms::get( 1 ) === $first && '' === do_shortcode( '[native_google_form id="2"]' ), 'Desativação isolada' );
nfg_expect( 404 === nfg_public( $data, $token2, '', 2 )->get_status(), 'Rota desativada' );
remove_filter( 'wp_redirect', $stop );
remove_filter( 'pre_http_request', $mock, 10 );
