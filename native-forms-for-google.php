<?php
/**
 * Plugin Name: Native Forms for Google
 * Description: Formulários nativos com seções condicionais e envio ao Google Forms.
 * Version: 0.1.0
 * Requires at least: 6.5
 * Requires PHP: 8.2
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: native-forms-for-google
 *
 * @package NativeFormsForGoogle
 */

namespace NativeFormsForGoogle;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-forms.php';
require_once __DIR__ . '/includes/class-flow.php';
require_once __DIR__ . '/includes/class-schema.php';
require_once __DIR__ . '/includes/class-google-integration.php';
require_once __DIR__ . '/includes/class-submission.php';
require_once __DIR__ . '/includes/class-intro.php';
require_once __DIR__ . '/includes/class-renderer.php';

const VERSION   = '0.1.0';
const MAIN_FILE = __FILE__;

add_action( 'init', array( Forms::class, 'register' ) );
add_action( 'admin_init', array( Forms::class, 'migrate' ) );
add_action( 'wp_enqueue_scripts', array( Renderer::class, 'prepare_styles' ) );
add_shortcode( 'native_google_form', array( Renderer::class, 'render' ) );
add_action( 'rest_api_init', array( Submission::class, 'register' ) );

if ( is_admin() ) {
	require_once __DIR__ . '/includes/class-connection.php';
	require_once __DIR__ . '/includes/class-admin.php';
	add_action( 'admin_menu', array( Admin::class, 'register' ) );
	add_action( 'admin_post_nfg_connection', array( Connection::class, 'handle' ) );
}
