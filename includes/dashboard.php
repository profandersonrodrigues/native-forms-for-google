<?php
/**
 * Painel de homologação.
 *
 * @package NativeFormsForGoogle
 */

namespace NativeFormsForGoogle;

defined( 'ABSPATH' ) || exit;

if ( $notice ) {
	delete_transient( $key );
	?>
	<div class="notice <?php echo $notice[0] ? 'notice-error' : 'notice-success'; ?>"><p><?php echo esc_html( $notice[1] ); ?></p></div>
	<?php
}
?>
<p><a href="<?php echo esc_url( Admin::link( 0, 'list' ) ); ?>"><?php esc_html_e( 'Todos os formulários', 'native-forms-for-google' ); ?></a> ·
<a href="<?php echo esc_url( Admin::link( 0, 'central' ) ); ?>"><?php esc_html_e( 'Configurações da integração', 'native-forms-for-google' ); ?></a></p>
<?php if ( get_option( 'nfg_connection' ) ) : ?>
	<div class="notice notice-error"><p><?php esc_html_e( 'Migração pendente. A configuração original foi mantida. Recarregue a página e confira o banco de dados se o aviso persistir.', 'native-forms-for-google' ); ?></p></div>
<?php elseif ( 'nfg-central' === $page ) : ?>
	<h2><?php esc_html_e( 'Aplicativo da Web compartilhado', 'native-forms-for-google' ); ?></h2>
	<p><?php esc_html_e( 'Todos os formulários usam a mesma implantação e a chave NFG_SECRET. Para trocar a URL, desative os formulários primeiro. Em NFG_FORM_IDS, informe a lista completa de IDs autorizados, separados por vírgula.', 'native-forms-for-google' ); ?></p>
	<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
		<input type="hidden" name="action" value="nfg_connection">
		<input type="hidden" name="nfg_id" value="0">
		<?php wp_nonce_field( Connection::nonce_action( array(), 0 ) ); ?>
		<label><?php esc_html_e( 'URL da implantação /exec', 'native-forms-for-google' ); ?>
		<input required type="url" class="large-text" name="url" value="<?php echo esc_attr( $url ); ?>"></label>
		<p><button class="button button-primary" name="operation" value="central"><?php esc_html_e( 'Salvar implantação', 'native-forms-for-google' ); ?></button></p>
	</form>
<?php elseif ( 'nfg-edit' === $page ) : ?>
	<?php if ( $id && ! $config ) : ?>
		<p><?php esc_html_e( 'Formulário não encontrado.', 'native-forms-for-google' ); ?></p>
	<?php else : ?>
		<h2><?php echo esc_html( $id ? ( $config['schema']['title'] ?? $config['form'] ) : __( 'Adicionar novo', 'native-forms-for-google' ) ); ?></h2>
		<?php require __DIR__ . '/settings.php'; ?>
	<?php endif; ?>
<?php else : ?>
	<p><a class="button button-primary" href="<?php echo esc_url( Admin::link() ); ?>"><?php esc_html_e( 'Adicionar novo', 'native-forms-for-google' ); ?></a></p>
	<table class="widefat striped">
	<thead><tr>
	<?php foreach ( array( __( 'Formulário', 'native-forms-for-google' ), __( 'Perguntas', 'native-forms-for-google' ), 'Shortcode', __( 'Estado', 'native-forms-for-google' ), __( 'Ações', 'native-forms-for-google' ) ) as $column ) : ?>
	<th scope="col"><?php echo esc_html( $column ); ?></th>
	<?php endforeach; ?>
	</tr></thead><tbody>
	<?php if ( ! Forms::index()['posts'] ) : ?>
	<tr><td colspan="5"><?php esc_html_e( 'Adicione seu primeiro formulário para começar.', 'native-forms-for-google' ); ?></td></tr>
	<?php endif; ?>
	<?php
	foreach ( Forms::index()['posts'] as $number => $post_id ) :
		$item = Forms::get( $number );
		if ( ! $item ) {
			continue;
		}
		?>
	<tr><td><a href="<?php echo esc_url( Admin::link( $number ) ); ?>"><?php echo esc_html( $item['schema']['title'] ?? $item['form'] ); ?></a></td>
	<td><?php echo count( $item['schema']['items'] ?? array() ); ?></td>
	<td><code>[native_google_form id="<?php echo (int) $number; ?>"]</code></td>
	<td><?php echo empty( $item['public'] ) ? esc_html__( 'Inativo', 'native-forms-for-google' ) : esc_html__( 'Ativo', 'native-forms-for-google' ); ?></td>
	<td><form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
	<input type="hidden" name="action" value="nfg_connection">
	<input type="hidden" name="nfg_id" value="<?php echo (int) $number; ?>">
		<?php wp_nonce_field( Connection::nonce_action( $item, $number ), 'nfg_row_' . $number ); ?>
	<a class="button" href="<?php echo esc_url( Admin::link( $number ) ); ?>"><?php esc_html_e( 'Editar', 'native-forms-for-google' ); ?></a>
	<button class="button" name="operation" value="import"><?php esc_html_e( 'Atualizar estrutura', 'native-forms-for-google' ); ?></button>
		<?php if ( ! empty( $item['public'] ) ) : ?>
	<button class="button" name="operation" value="pause"><?php esc_html_e( 'Desativar', 'native-forms-for-google' ); ?></button>
	<?php endif; ?>
	</form></td></tr>
	<?php endforeach; ?>
	</tbody></table>
<?php endif; ?>
