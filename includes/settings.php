<?php
/**
 * Painel de homologação.
 *
 * @package NativeFormsForGoogle
 */

namespace NativeFormsForGoogle;

defined( 'ABSPATH' ) || exit;

?>
<h2><?php esc_html_e( 'Estado do shortcode', 'native-forms-for-google' ); ?></h2>
<p>
	<?php
	if ( ! $config ) {
		esc_html_e( 'Cadastre o formulário e depois teste o acesso e importe a estrutura.', 'native-forms-for-google' );
	} elseif ( ! Google_Integration::ready() ) {
		esc_html_e( 'O WordPress ainda não reconhece uma chave válida. Use de 43 a 128 letras, números, hífens ou sublinhados.', 'native-forms-for-google' );
	} elseif ( ! Schema::valid( $config['schema'] ?? null ) ) {
		esc_html_e( 'O formulário ainda não aparece na página. Teste a conexão e, após a confirmação de acesso, clique em Importar ou atualizar estrutura.', 'native-forms-for-google' );
	} elseif ( empty( $config['public'] ) ) {
		esc_html_e( 'Estrutura importada. Habilite o shortcode abaixo e salve a configuração para exibir o formulário.', 'native-forms-for-google' );
	} else {
		esc_html_e( 'Shortcode habilitado no WordPress. Para receber respostas, confira NFG_ALLOW_PUBLIC no Apps Script.', 'native-forms-for-google' );
	}
	?>
</p>
<h2><?php esc_html_e( 'Conexão com o Google', 'native-forms-for-google' ); ?></h2>
<?php if ( ! Google_Integration::ready() ) : ?>
	<p><?php esc_html_e( 'Configure a constante NFG_SECRET no wp-config.php e a propriedade correspondente no Apps Script. Consulte o guia de instalação.', 'native-forms-for-google' ); ?></p>
<?php endif; ?>
<?php if ( ! $id ) : ?>
<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
	<input type="hidden" name="action" value="nfg_connection">
	<input type="hidden" name="nfg_id" value="<?php echo (int) $id; ?>">
	<?php wp_nonce_field( Connection::nonce_action( $config, $id ) ); ?>
	<p><label for="nfg-id"><?php esc_html_e( 'Link de edição do Google Forms (terminado em /edit) ou ID do formulário', 'native-forms-for-google' ); ?></label><br>
	<input class="large-text" required id="nfg-id" name="form" value="<?php echo esc_attr( $config['form'] ?? '' ); ?>"></p>
	<?php if ( ! $url ) : ?>
	<p><label for="nfg-url"><?php esc_html_e( 'URL do aplicativo da Web terminada em /exec', 'native-forms-for-google' ); ?></label><br>
	<input class="large-text" required type="url" id="nfg-url" name="url" value="<?php echo esc_attr( $url ); ?>"></p>
	<?php endif; ?>
	<p><?php esc_html_e( 'Inclua o ID na propriedade NFG_FORM_IDS do Apps Script. Separe os IDs com vírgulas e mantenha os anteriores.', 'native-forms-for-google' ); ?></p>
	<button class="button button-primary" name="operation" value="save"><?php esc_html_e( 'Salvar conexão', 'native-forms-for-google' ); ?></button>
</form>
<?php else : ?>
	<p><code><?php echo esc_html( $config['form'] ); ?></code></p>
<?php endif; ?>
<?php if ( $config && Google_Integration::ready() ) : ?>
	<?php if ( Schema::valid( $config['schema'] ?? null ) ) : ?>
		<h2><?php esc_html_e( 'Formulário no site', 'native-forms-for-google' ); ?></h2>
		<p><code>[native_google_form id="<?php echo (int) $id; ?>"]</code></p>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="nfg_connection">
	<input type="hidden" name="nfg_id" value="<?php echo (int) $id; ?>">
			<?php wp_nonce_field( Connection::nonce_action( $config, $id ), 'nfg_publish' ); ?>
			<h3><label for="nfgintro"><?php esc_html_e( 'Apresentação do formulário', 'native-forms-for-google' ); ?></label></h3>
			<p><label><input type="checkbox" name="use_intro" value="yes" <?php checked( isset( $config['intro'] ) ); ?>>
				<?php esc_html_e( 'Usar a apresentação formatada abaixo no site', 'native-forms-for-google' ); ?></label></p>
			<p class="description"><?php esc_html_e( 'O Google envia a descrição em texto simples. A versão local permanece após reimportar. Para descartar a edição e voltar ao texto importado, desmarque a opção e salve.', 'native-forms-for-google' ); ?></p>
			<?php
			wp_editor(
				$config['intro'] ?? Intro::imported( $config['schema']['sections'][0]['description'] ),
				'nfgintro',
				array(
					'textarea_name' => 'intro',
					'textarea_rows' => 9,
					'media_buttons' => false,
					'quicktags'     => array( 'buttons' => 'strong,em,link,ul,ol,li,close' ),
					'tinymce'       => array(
						'toolbar1' => 'bold,italic,bullist,numlist,link,unlink,undo,redo',
						'toolbar2' => '',
					),
				)
			);
			?>
			<h3><label for="nfgsuccess"><?php esc_html_e( 'Mensagem de sucesso', 'native-forms-for-google' ); ?></label></h3>
			<p class="description"><?php esc_html_e( 'Aparece após confirmação. Deixe o redirecionamento vazio para o visitante ler a mensagem e abrir links.', 'native-forms-for-google' ); ?></p>
			<?php
			wp_editor(
				$config['success_html'] ?? esc_html( Submission::success( $config ) ),
				'nfgsuccess',
				array(
					'textarea_name' => 'success',
					'textarea_rows' => 5,
					'media_buttons' => false,
					'quicktags'     => array( 'buttons' => 'strong,em,link,ul,ol,li,close' ),
					'tinymce'       => array(
						'toolbar1' => 'bold,italic,bullist,numlist,link,unlink,undo,redo',
						'toolbar2' => '',
					),
				)
			);
			?>
			<p><label><?php esc_html_e( 'Redirecionamento opcional após confirmar o registro', 'native-forms-for-google' ); ?><br>
				<input name="redirect" class="regular-text" placeholder="/obrigado/" value="<?php echo esc_attr( $config['redirect'] ?? '' ); ?>"></label></p>
			<p><label><input type="checkbox" name="enable" value="yes" <?php checked( ! empty( $config['public'] ) ); ?>>
				<?php esc_html_e( 'Habilitar o shortcode e receber respostas de visitantes. Defina NFG_ALLOW_PUBLIC como YES no Apps Script. Uma mudança na estrutura importada exige nova habilitação.', 'native-forms-for-google' ); ?></label></p>
			<button class="button button-primary" name="operation" value="publish"><?php esc_html_e( 'Salvar configuração do shortcode', 'native-forms-for-google' ); ?></button>
		</form>
	<?php endif; ?>
	<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
		<input type="hidden" name="action" value="nfg_connection">
	<input type="hidden" name="nfg_id" value="<?php echo (int) $id; ?>">
		<?php wp_nonce_field( Connection::nonce_action( $config, $id ), 'nfg_nonce' ); ?>
		<p>
			<button class="button" name="operation" value="ping"><?php esc_html_e( 'Testar conexão', 'native-forms-for-google' ); ?></button>
			<button class="button" name="operation" value="import"><?php esc_html_e( 'Importar ou atualizar estrutura', 'native-forms-for-google' ); ?></button>
		</p>
		<?php if ( Schema::valid( $config['schema'] ?? null ) ) : ?>
			<h2><?php esc_html_e( 'Última importação salva', 'native-forms-for-google' ); ?></h2>
			<h3><?php echo esc_html( $config['schema']['title'] ); ?></h3>
			<p><?php echo nl2br( esc_html( $config['schema']['description'] ) ); ?></p>
			<?php
			$schema    = $config['schema'];
			$selection = $config['selection'] ?? array();
			$path      = Flow::sample( $schema, $selection );
			$branching = false;
			foreach ( $schema['sections'] as $number => $section ) :
				$active = in_array( $number, $path['pages'], true );
				?>
				<h4>
					<?php echo esc_html( Flow::label( $number ) . ' — ' . $section['title'] ); ?>
					<?php echo $active ? esc_html__( '(no percurso)', 'native-forms-for-google' ) : esc_html__( '(fora do percurso)', 'native-forms-for-google' ); ?>
				</h4>
				<?php if ( $number ) : ?>
					<p><?php echo nl2br( esc_html( $section['description'] ) ); ?></p>
				<?php endif; ?>
				<ol>
					<?php foreach ( $schema['items'] as $i => $item ) : ?>
						<?php
						if ( $number !== $item['section'] ) {
							continue;
						}
						?>
						<li value="<?php echo (int) $i + 1; ?>">
							<strong><?php echo esc_html( $item['title'] ); ?></strong>
							<?php echo esc_html( $types[ $item['type'] ] ); ?>
							<?php echo $item['required'] ? esc_html__( 'Obrigatória', 'native-forms-for-google' ) : esc_html__( 'Opcional', 'native-forms-for-google' ); ?>
							<br><?php echo nl2br( esc_html( $item['help'] ) ); ?>
							<?php if ( $item['routes'] ) : ?>
								<?php $branching = true; ?>
								<p><label>
									<?php esc_html_e( 'Alternativa e destino para o teste', 'native-forms-for-google' ); ?>
									<select name="selection[<?php echo (int) $i; ?>]">
										<?php foreach ( $item['choices'] as $option => $label ) : ?>
											<option value="<?php echo (int) $option; ?>" <?php selected( $selection[ $i ] ?? 0, $option ); ?>>
												<?php echo esc_html( $label . ' → ' . Flow::label( $item['routes'][ $option ] ) ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</label></p>
							<?php elseif ( 'SCALE' === $item['type'] ) : ?>
								<br><?php echo esc_html( $item['min'] . ' ' . $item['low'] . ' — ' . $item['max'] . ' ' . $item['high'] ); ?>
							<?php elseif ( $item['choices'] ) : ?>
								<br><?php echo esc_html( implode( ' · ', $item['choices'] ) ); ?>
							<?php endif; ?>
							<?php if ( $active ) : ?>
								<br><?php esc_html_e( 'Valor de teste', 'native-forms-for-google' ); ?>
								<code><?php echo esc_html( implode( '', (array) $path['answers'][ $i ] ) ); ?></code>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
				<p><?php esc_html_e( 'Saída padrão', 'native-forms-for-google' ); ?> → <?php echo esc_html( Flow::label( $section['next'] ) ); ?></p>
			<?php endforeach; ?>
			<?php if ( $branching ) : ?>
				<button class="button" name="operation" value="preview"><?php esc_html_e( 'Atualizar percurso sem enviar', 'native-forms-for-google' ); ?></button>
			<?php endif; ?>
			<p><strong><?php esc_html_e( 'Percurso de teste', 'native-forms-for-google' ); ?></strong>
				<?php echo esc_html( implode( ' → ', array_map( static fn( $n ) => $n + 1, $path['pages'] ) ) ); ?>
			</p>
			<?php if ( $path['error'] ) : ?>
				<p><?php echo esc_html( Connection::message( $path, 'test' ) ); ?></p>
			<?php else : ?>
				<p><label><input type="checkbox" name="confirm" value="yes">
				<?php esc_html_e( 'Autorizo gravar uma resposta real somente com os valores do percurso exibido. Cada amostra diferente pode criar outra resposta.', 'native-forms-for-google' ); ?></label></p>
				<button class="button button-primary" name="operation" value="test"><?php esc_html_e( 'Enviar ou verificar resposta de teste', 'native-forms-for-google' ); ?></button>
			<?php endif; ?>
		<?php elseif ( isset( $config['schema'] ) ) : ?>
			<p><?php esc_html_e( 'Atualize o Apps Script e importe novamente para habilitar as seções.', 'native-forms-for-google' ); ?></p>
		<?php endif; ?>
	</form>
<?php endif; ?>
