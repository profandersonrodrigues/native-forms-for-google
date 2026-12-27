<?php
/**
 * Executar somente na instalação descartável do Playground.
 *
 * @package NativeFormsForGoogle
 */

use NativeFormsForGoogle\Admin;

defined( 'ABSPATH' ) || exit;

$slug   = 'native-forms-for-google';
$plugin = "$slug/$slug.php";
if ( ! is_plugin_active( $plugin ) || ! has_action( 'admin_menu', array( Admin::class, 'register' ) ) ) {
	throw new RuntimeException( 'Falha na ativação.' );
}

wp_set_current_user( 1 );
Admin::register();
ob_start();
Admin::render();
$html = ob_get_clean();
foreach ( array( '0.1.0', 'Tema ativo', PHP_VERSION, get_bloginfo( 'version' ) ) as $expected ) {
	if ( ! str_contains( $html, $expected ) ) {
		throw new RuntimeException( 'Diagnóstico incompleto.' );
	}
}

wp_set_current_user( 0 );
$deny = static function () {
	return static function ( $message, $title, $args ) {
		throw new RuntimeException( $message, $args['response'] );
	};
};
add_filter( 'wp_die_handler', $deny );
try {
	Admin::render();
	throw new RuntimeException( 'Acesso indevido.' );
} catch ( RuntimeException $error ) {
	if ( 403 !== $error->getCode() ) {
		throw $error;
	}
}
remove_filter( 'wp_die_handler', $deny );

wp_set_current_user( 1 );
require __DIR__ . "/integration.php";
$posts = get_option( 'nfg_registry' )['posts'];
deactivate_plugins( $plugin );
if ( is_plugin_active( $plugin ) || true !== delete_plugins( array( $plugin ) ) || file_exists( WP_PLUGIN_DIR . '/' . $plugin ) ) {
	throw new RuntimeException( 'Falha ao remover o plugin.' );
}
nfg_expect( false === get_option( "nfg_connection" ), "Limpeza" );
nfg_expect( ! get_option( 'nfg_registry' ) && 2 === count( $posts ), 'Remoção do registro' );
foreach ( $posts as $post_id ) {
	nfg_expect( ! get_post( $post_id ), 'Remoção do formulário' );
}
file_put_contents( '/checks/result.txt', get_bloginfo( 'version' ) . ' / PHP ' . PHP_VERSION . ' / ' . wp_get_theme()->get( 'Name' ) );
