<?php
/**
 * Operações administrativas de uma conexão.
 *
 * @package NativeFormsForGoogle
 */

namespace NativeFormsForGoogle;

defined( 'ABSPATH' ) || exit;

/** Vincula a confirmação ao destino e à estrutura exibida. */
final class Connection {
	public static function nonce_action( array $config, int $id ): string {
		return 'nfg_connection_' . $id . '_' . Forms::index()['deployment'] . '_' . hash( 'sha256', wp_json_encode( $config ) );
	}

	/** Extrai apenas identificadores. Nunca encaminha uma URL informada pelo usuário. */
	public static function destination( string $form, string $url ): array {
		if ( preg_match( '~^https://docs\.google\.com/forms/(?:u/\d+/)?d/([A-Za-z0-9_-]+)/edit/?(?:[?#].*)?$~D', $form, $edit ) ) {
			$form = $edit[1];
		}
		if ( ! preg_match( '/^[A-Za-z0-9_-]{10,200}$/D', $form ) ) {
			return array( 'error' => 'form_id' );
		}
		if ( ! preg_match( '~^https://script\.google\.com/macros/s/([A-Za-z0-9_-]{10,250})/exec/?$~D', $url, $deployment ) ) {
			return array( 'error' => 'web_app' );
		}
		return array(
			'form'       => $form,
			'deployment' => $deployment[1],
		);
	}

	public static function handle(): void {
		if ( ! current_user_can( 'manage_options' ) || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( esc_html__( 'Acesso negado.', 'native-forms-for-google' ), '', array( 'response' => 403 ) );
		}
		$raw = $_POST['nfg_id'] ?? null;
		if ( ! is_string( $raw ) || ! preg_match( '/^(0|[1-9][0-9]{0,8})$/D', $raw ) ) {
			wp_die( esc_html__( 'Formulário inválido.', 'native-forms-for-google' ), '', array( 'response' => 400 ) );
		}
		$id     = (int) $raw;
		$config = Forms::get( $id );
		check_admin_referer( self::nonce_action( $config, $id ), isset( $_POST[ "nfg_row_$id" ] ) ? "nfg_row_$id" : ( isset( $_POST['nfg_publish'] ) ? 'nfg_publish' : ( isset( $_POST['nfg_nonce'] ) ? 'nfg_nonce' : '_wpnonce' ) ) );
		$action    = isset( $_POST['operation'] ) && is_string( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
		$selection = isset( $_POST['selection'] ) && is_array( $_POST['selection'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['selection'] ) ) : array();
		$result    = array( 'error' => 'config' );
		if ( 'central' === $action && ! $id ) {
			$url    = isset( $_POST['url'] ) && is_string( $_POST['url'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['url'] ) ) ) : '';
			$next   = self::destination( 'central_config', $url );
			$result = isset( $next['error'] ) ? $next : ( Forms::create( $next, true ) ? array() : array( 'error' => 'active' ) );
		} elseif ( 'pause' === $action && $config ) {
			unset( $config['public'] );
			$result = Forms::save( $id, $config );
		} elseif ( 'save' === $action && ! $id ) {
			$form = isset( $_POST['form'] ) && is_string( $_POST['form'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['form'] ) ) ) : '';
			$url  = isset( $_POST['url'] ) && is_string( $_POST['url'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['url'] ) ) ) : '';
			$next = self::destination( $form, Forms::url() ? Forms::url() : $url );
			if ( isset( $next['error'] ) ) {
				$result = $next;
			} else {
				$id     = Forms::create( $next );
				$result = $id ? array() : array( 'error' => 'create' );
			}
		} elseif ( 'publish' === $action && Schema::valid( $config['schema'] ?? null ) ) {
			$message = isset( $_POST['success'] ) && is_string( $_POST['success'] ) ? Intro::clean( wp_unslash( $_POST['success'] ) ) : '';
			$target  = isset( $_POST['redirect'] ) && is_string( $_POST['redirect'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['redirect'] ) ) ) : '';
			if ( '' !== $target && ! Submission::local_path( $target ) ) {
				$result = array( 'error' => 'redirect' );
			} else {
				if ( isset( $_POST['intro'] ) && is_string( $_POST['intro'] ) ) {
					$intro = Intro::clean( wp_unslash( $_POST['intro'] ) );
					unset( $config['intro'] );
					if ( '' !== $intro && isset( $_POST['use_intro'] ) && 'yes' === $_POST['use_intro'] ) {
						$config['intro'] = $intro;
					}
				}
				$config['success_html'] = $message;
				$config['success']      = wp_strip_all_tags( $message );
				$config['redirect']     = $target;
				$config['public']       = isset( $_POST['enable'] ) && 'yes' === $_POST['enable'] ? wp_generate_uuid4() : '';
				$result                 = Forms::save( $id, $config );
			}
		} elseif ( 'preview' === $action && Schema::valid( $config['schema'] ?? null ) ) {
			$result = self::preview( $config, $selection, $id );
		} elseif ( $config && in_array( $action, array( 'ping', 'import', 'test' ), true ) ) {
			if ( 'test' === $action && ( ! isset( $_POST['confirm'] ) || 'yes' !== $_POST['confirm'] ) ) {
				$result = array( 'error' => 'confirm' );
			} elseif ( 'test' === $action && ! self::matches( $config, $selection ) ) {
				$result = array( 'error' => 'preview' );
			} else {
				$result = Google_Integration::call( $config, $action );
				if ( 'import' === $action && ! isset( $result['error'] ) ) {
					if ( Forms::get( $id ) === $config ) {
						unset( $config['selection'] );
						if ( ( $config['schema']['revision'] ?? '' ) !== $result['schema']['revision'] ) {
							unset( $config['public'] );
						}
						$config['schema'] = $result['schema'];
						$result           = Forms::save( $id, $config );
					} else {
						$result = array( 'error' => 'changed' );
					}
				}
			}
		}
		$notice = self::message( $result, $action );
		set_transient( 'nfg_notice_' . get_current_user_id(), array( isset( $result['error'] ), $notice ), 120 );
		wp_safe_redirect( Admin::link( $id, 'central' === $action ? 'central' : ( 'pause' === $action ? 'list' : 'edit' ) ) );
		exit;
	}

	private static function matches( array $config, array $selection ): bool {
		foreach ( $config['schema']['items'] ?? array() as $i => $item ) {
			if ( ! empty( $item['routes'] ) && ( $selection[ $i ] ?? null ) !== (string) ( $config['selection'][ $i ] ?? 0 ) ) {
				return false;
			}
		}
		return true;
	}

	private static function preview( array $config, array $selection, int $id ): array {
		$config['selection'] = array();
		foreach ( $config['schema']['items'] as $i => $item ) {
			if ( ! $item['routes'] ) {
				continue;
			}
			$value = $selection[ $i ] ?? '';
			if ( ! preg_match( '/^[0-9]{1,6}$/D', $value ) || ! isset( $item['choices'][ (int) $value ] ) ) {
				return array( 'error' => 'invalid' );
			}
			$config['selection'][ $i ] = (int) $value;
		}
		return Forms::save( $id, $config );
	}

	public static function message( array $result, string $action ): string {
		if ( ! isset( $result['error'] ) ) {
			return match ( $action ) {
				'central' => __( 'Implantação salva. Confira o acesso antes de habilitar os formulários.', 'native-forms-for-google' ),
				'pause' => __( 'Formulário desativado. Limpe o cache da página.', 'native-forms-for-google' ),
				'publish' => __( 'Configuração do shortcode salva. Limpe o cache da página.', 'native-forms-for-google' ),
				'preview' => __( 'Percurso de teste atualizado. Nenhuma resposta foi enviada.', 'native-forms-for-google' ),
				'save' => __( 'Endereços salvos. Clique em Testar conexão para verificar o acesso ao formulário.', 'native-forms-for-google' ),
				'ping' => __( 'Acesso ao formulário confirmado.', 'native-forms-for-google' ) . ( '0.1.0-beta.3' === ( $result['version'] ?? '' ) ? ' Apps Script 0.1.0-beta.3.' : __( ' Verifique se a implantação está atualizada para a beta.3.', 'native-forms-for-google' ) ),
				'import' => __( 'Estrutura importada. Confira as perguntas abaixo.', 'native-forms-for-google' ),
				'test' => ( $result['reused'] ? __( 'Registro anterior reconfirmado. ID', 'native-forms-for-google' ) : __( 'Registro confirmado no Forms. ID', 'native-forms-for-google' ) ) . ' ' . $result['id'],
			};
		}
		$message = match ( $result['error'] ) {
			'create' => __( 'Confira se esse formulário já está cadastrado. Se não estiver, tente novamente.', 'native-forms-for-google' ),
			'active' => __( 'Desative todos os formulários antes de trocar a implantação.', 'native-forms-for-google' ),
			'preview' => __( 'A escolha mudou. Atualize o percurso e confira os valores antes de confirmar.', 'native-forms-for-google' ),
			'redirect' => __( 'Informe um caminho local como /obrigado/ ou deixe em branco.', 'native-forms-for-google' ),
			'cycle' => __( 'O percurso retorna a uma seção já visitada. Selecione outra alternativa antes de enviar.', 'native-forms-for-google' ),
			'empty' => __( 'O percurso termina sem perguntas. Escolha outra alternativa.', 'native-forms-for-google' ),
			'form_id' => __( 'Primeiro campo inválido. Cole o link de edição do Google Forms terminado em /edit ou apenas o ID. Links de resposta não são aceitos.', 'native-forms-for-google' ),
			'web_app' => __( 'Segundo campo inválido. Copie a URL do aplicativo da Web em Gerenciar implantações. Use https://script.google.com/macros/s/…/exec.', 'native-forms-for-google' ),
			'config' => __( 'Confira o ID de edição, a URL /exec e NFG_SECRET no wp-config.php.', 'native-forms-for-google' ),
			'confirm' => __( 'Marque a confirmação para autorizar o teste.', 'native-forms-for-google' ),
			'login' => __( 'O Google pediu login. Confira se a implantação permite acesso a qualquer pessoa, inclusive sem sessão Google.', 'native-forms-for-google' ),
			'forbidden' => __( 'Acesso negado. Confira as permissões do aplicativo da Web e as políticas da conta.', 'native-forms-for-google' ),
			'not_found' => __( 'Implantação indisponível. Copie a URL /exec de uma implantação ativa e salve a conexão.', 'native-forms-for-google' ),
			'quota' => __( 'Limite de solicitações atingido. Aguarde e confira as cotas do Apps Script.', 'native-forms-for-google' ),
			'status' => __( 'Resposta HTTP inesperada. Confira a implantação e o histórico de execuções no Google.', 'native-forms-for-google' ),
			'unexpected_redirect' => __( 'Redirecionamento bloqueado. Confira o endereço /exec e o acesso sem login.', 'native-forms-for-google' ),
			'network' => __( 'O WordPress não concluiu a chamada HTTPS. Confira o acesso de saída da hospedagem.', 'native-forms-for-google' ),
			'tls' => __( 'Falha na conexão segura. Confira certificados e relógio na hospedagem.', 'native-forms-for-google' ),
			'dns' => __( 'A hospedagem não conseguiu localizar o domínio do Google. Confira o DNS de saída.', 'native-forms-for-google' ),
			'timeout' => __( 'Tempo de espera esgotado. Confira a duração e o resultado em Execuções no Apps Script.', 'native-forms-for-google' ),
			'empty_reply' => __( 'Resposta vazia. Confira a execução de doPost no Apps Script.', 'native-forms-for-google' ),
			'too_large' => __( 'A resposta excedeu o limite de 1 MiB. Confira o tamanho da estrutura.', 'native-forms-for-google' ),
			'html' => __( 'Chegou uma página HTML. Confira se o aplicativo aceita acesso sem login e se a versão implantada contém doPost.', 'native-forms-for-google' ),
			'non_json' => __( 'A resposta não é JSON válido. Confira a versão do código implantado.', 'native-forms-for-google' ),
			'denied' => __( 'O script retornou uma recusa sem assinatura. Confira NFG_FORM_IDS, a URL e a versão implantada, a igualdade de NFG_SECRET e a hora do servidor (tolerância de 3 minutos).', 'native-forms-for-google' ),
			'signature' => __( 'Resposta sem assinatura válida. Confira a versão da implantação e a chave nos dois lados.', 'native-forms-for-google' ),
			'mismatch' => __( 'Resposta assinada incompatível com o pedido. Confira a versão do script e o cache da hospedagem.', 'native-forms-for-google' ),
			'access' => __( 'O script autenticou o pedido, mas a leitura falhou. Execute verificarConfiguracao no editor e confira o acesso da conta ao formulário.', 'native-forms-for-google' ),
			'storage' => __( 'Falha ao salvar a configuração. Confira o banco de dados.', 'native-forms-for-google' ),
			'unsupported' => __( 'Importação bloqueada. Itens incompatíveis', 'native-forms-for-google' ),
			'settings' => __( 'Use de 1 a 300 perguntas, sem questionário avaliativo, coleta de e-mail, limite por pessoa ou ordem aleatória.', 'native-forms-for-google' ),
			'disabled' => __( 'Teste desativado. Use NFG_ALLOW_TEST somente em formulário descartável.', 'native-forms-for-google' ),
			'closed' => __( 'Publique o formulário e habilite o recebimento de respostas.', 'native-forms-for-google' ),
			'busy' => __( 'O script está ocupado. Aguarde e tente novamente.', 'native-forms-for-google' ),
			'changed' => __( 'A estrutura ou a conexão mudou. Importe novamente e revise.', 'native-forms-for-google' ),
			'invalid' => __( 'Estrutura ou valores inválidos. Confira as versões e reimporte.', 'native-forms-for-google' ),
			'uncertain' => __( 'Registro não confirmado. Confira Forms e Sheets antes de qualquer nova tentativa. Preserve as propriedades do script.', 'native-forms-for-google' ),
			default => __( 'Falha de comunicação. Confira a implantação, o segredo, o relógio e o acesso ao formulário.', 'native-forms-for-google' ),
		};
		if ( isset( $result['step'] ) ) {
			$stage   = 'GET' === $result['step'] ? 'GET script.googleusercontent.com' : 'POST script.google.com';
			$status  = empty( $result['http'] ) ? '' : ' · HTTP ' . (int) $result['http'];
			$message = '[' . $stage . $status . '] ' . $message;
		}
		if ( 'unsupported' === $result['error'] && is_array( $result['unsupported'] ?? null ) ) {
			foreach ( $result['unsupported'] as $item ) {
				if ( is_int( $item['position'] ?? null ) && is_string( $item['title'] ?? null ) &&
					is_string( $item['type'] ?? null ) && is_string( $item['reason'] ?? null ) ) {
					$message .= sprintf( ' · #%d %s (%s, %s)', $item['position'], $item['title'], $item['type'], $item['reason'] );
				}
			}
		}
		return $message;
	}
}
