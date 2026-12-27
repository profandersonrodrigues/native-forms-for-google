<?php
/**
 * Remove a configuração local. A conta Google permanece intacta.
 *
 * @package NativeFormsForGoogle
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'nfg_connection' );
$registry = get_option( 'nfg_registry', array() );
foreach ( $registry['posts'] ?? array() as $nfg_post ) {
	if ( 'nfg_form' === get_post_type( $nfg_post ) ) {
		wp_delete_post( $nfg_post, true );
	}
}
delete_option( 'nfg_registry' );
delete_option( 'nfg_registry_lock' );
