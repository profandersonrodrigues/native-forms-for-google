<?php
/**
 * Diagnóstico e conexão administrativa.
 *
 * @package NativeFormsForGoogle
 */

namespace NativeFormsForGoogle;

defined( 'ABSPATH' ) || exit;

/**
 * Apresenta o diagnóstico e as operações de homologação.
 */
final class Admin {
	private const CAPABILITY = 'manage_options';

	public static function link( int $id = 0, string $view = 'edit' ): string {
		$page = match ( $view ) {
			'central' => 'nfg-central',
			'list' => 'native-forms-for-google',
			default => 'nfg-edit',
		};
		return admin_url( 'admin.php?page=' . $page . ( $id && 'nfg-edit' === $page ? '&nfg_id=' . $id : '' ) );
	}

	public static function register(): void {
		$slug     = 'native-forms-for-google';
		$callback = array( self::class, 'render' );
		add_menu_page( 'Native Forms for Google', __( 'Formulários Google', 'native-forms-for-google' ), self::CAPABILITY, $slug, $callback, 'dashicons-feedback' );
		foreach ( array(
			$slug         => __( 'Todos os formulários', 'native-forms-for-google' ),
			'nfg-edit'    => __( 'Adicionar novo', 'native-forms-for-google' ),
			'nfg-central' => __( 'Configurações', 'native-forms-for-google' ),
		) as $page => $title ) {
			add_submenu_page( $slug, $title, $title, self::CAPABILITY, $page, $callback );
		}
	}

	/**
	 * Exibe os dados do ambiente para conferência após a ativação.
	 */
	public static function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Você não tem permissão para acessar esta página.', 'native-forms-for-google' ), '', array( 'response' => 403 ) );
		}

		$page   = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'native-forms-for-google';
		$id     = 'nfg-edit' === $page && isset( $_GET['nfg_id'] ) && is_string( $_GET['nfg_id'] ) ? absint( $_GET['nfg_id'] ) : 0;
		$config = Forms::get( $id );
		$key    = 'nfg_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		$url    = Forms::url();
		$types  = Schema::types();
		$plugin = get_file_data( dirname( __DIR__ ) . '/native-forms-for-google.php', array( 'version' => 'Version' ) );
		$theme  = wp_get_theme();
		$rows   = array(
			'Native Forms for Google'                     => $plugin['version'],
			'WordPress'                                   => get_bloginfo( 'version' ),
			'PHP'                                         => PHP_VERSION,
			__( 'Tema ativo', 'native-forms-for-google' ) => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
			__( 'Tipo de tema', 'native-forms-for-google' ) => wp_is_block_theme()
				? __( 'De blocos', 'native-forms-for-google' )
				: __( 'Clássico', 'native-forms-for-google' ),
			__( 'HTTPS nesta página', 'native-forms-for-google' ) => is_ssl()
				? __( 'Sim', 'native-forms-for-google' )
				: __( 'Não detectado', 'native-forms-for-google' ),
		);
		?>
		<div class="wrap">
			<h1>Native Forms for Google</h1>
			<?php require __DIR__ . '/dashboard.php'; ?>
			<table class="widefat striped">
				<caption><h2><?php esc_html_e( 'Ambiente de instalação', 'native-forms-for-google' ); ?></h2></caption>
				<tbody>
				<?php foreach ( $rows as $label => $value ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $label ); ?></th>
						<td><?php echo esc_html( $value ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
