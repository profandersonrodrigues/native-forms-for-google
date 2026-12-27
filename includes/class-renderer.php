<?php
/**
 * HTML público do shortcode.
 *
 * @package NativeFormsForGoogle
 */

namespace NativeFormsForGoogle;

defined( 'ABSPATH' ) || exit;

/** Mantém IDs exclusivos mesmo com várias instâncias na mesma página. */
final class Renderer {
	private static function styles(): void {
		if ( ! wp_style_is( 'nfg-form', 'registered' ) ) {
			// Incorpora só a folha estática do plugin, uma vez por página.
			$css = file_get_contents( dirname( MAIN_FILE ) . '/assets/css/form.css' );
			wp_register_style( 'nfg-form', false, array(), VERSION );
			if ( $css ) {
				wp_add_inline_style( 'nfg-form', $css );
			}
		}
		wp_enqueue_style( 'nfg-form' );
	}

	/** Antecipa o CSS de páginas com shortcode, inclusive em temas de blocos. */
	public static function prepare_styles(): void {
		$post = get_queried_object();
		if ( is_singular() && $post instanceof \WP_Post && has_shortcode( $post->post_content, 'native_google_form' ) ) {
			self::styles();
		}
	}

	private static function configuration( int $id ): array {
		$config = Forms::get( $id );
		return ! empty( $config['public'] ) && Google_Integration::ready() && Schema::valid( $config['schema'] ?? null ) ? $config : array();
	}

	public static function render( $attributes ): string {
		$id = $attributes['id'] ?? '';
		if ( ! is_string( $id ) || ! preg_match( '/^[1-9][0-9]{0,8}$/D', $id ) ) {
			return '';
		}
		$config = self::configuration( (int) $id );
		if ( ! $config ) {
			return '';
		}
		$schema = $config['schema'];
		$uid    = wp_unique_id( 'nfg-' );
		$labels = array(
			'next'     => __( 'Próximo', 'native-forms-for-google' ),
			'submit'   => __( 'Enviar', 'native-forms-for-google' ),
			'slow'     => __( 'Aguardando confirmação…', 'native-forms-for-google' ),
			'wait'     => __( 'Enviando…', 'native-forms-for-google' ),
			'required' => __( 'Preencha este campo ou selecione uma opção.', 'native-forms-for-google' ),
			'cycle'    => __( 'Esta opção retorna a uma seção já visitada. Escolha outra alternativa.', 'native-forms-for-google' ),
			'verify'   => __( 'O envio anterior pode ter sido registrado. Mantenha esta página aberta e consulte o responsável antes de iniciar outro envio.', 'native-forms-for-google' ),
			'unknown'  => __( 'Não foi possível confirmar o registro. Tente novamente nesta página para verificar o mesmo envio.', 'native-forms-for-google' ),
			'retry'    => __( 'Tentar novamente', 'native-forms-for-google' ),
			'expired'  => __( 'Prazo da tentativa encerrado. Consulte o responsável pelo formulário antes de reenviar.', 'native-forms-for-google' ),
			'empty'    => __( 'Preencha pelo menos uma resposta antes de enviar.', 'native-forms-for-google' ),
			'large'    => __( 'A resposta é muito longa. Reduza o texto e tente novamente.', 'native-forms-for-google' ),
		);
		self::styles();
		wp_enqueue_script( 'nfg-form', plugins_url( 'assets/js/form.js', MAIN_FILE ), array(), VERSION, true );
		ob_start();
		if ( did_action( 'wp_head' ) && ! wp_style_is( 'nfg-form', 'done' ) ) {
			wp_print_styles( 'nfg-form' );
		}
		?>
		<form class="nfg-form" method="post" novalidate hidden aria-labelledby="<?php echo esc_attr( $uid ); ?>-title"
			data-nfg-css="<?php echo esc_url( add_query_arg( 'ver', VERSION, plugins_url( 'assets/css/form.css', MAIN_FILE ) ) ); ?>"
			data-endpoint="<?php echo esc_url( rest_url( "native-forms-for-google/v1/forms/$id/responses" ) ); ?>"
			data-token="<?php echo esc_attr( Submission::token( $config ) ); ?>"
			data-labels="<?php echo esc_attr( wp_json_encode( $labels ) ); ?>">
			<h2 class="nfg-title" id="<?php echo esc_attr( $uid ); ?>-title"><?php echo esc_html( $schema['title'] ); ?></h2>
			<div hidden aria-hidden="true" class="nfg-trap"><label><?php esc_html_e( 'Deixe em branco', 'native-forms-for-google' ); ?>
				<input name="website" tabindex="-1" autocomplete="off">
			</label></div>
			<?php foreach ( $schema['sections'] as $page => $section ) : ?>
				<section hidden tabindex="-1" aria-label="<?php echo esc_attr( Flow::label( $page ) . ' ' . $section['title'] ); ?>" data-next="<?php echo esc_attr( wp_json_encode( $section['next'] ) ); ?>">
					<?php if ( $page && '' !== $section['title'] ) : ?>
						<h3><?php echo esc_html( $section['title'] ); ?></h3>
					<?php endif; ?>
					<?php if ( 0 === $page && ( ! empty( $config['intro'] ) || '' !== $section['description'] ) ) : ?>
						<div class="nfg-description nfg-intro"><?php echo wp_kses( $config['intro'] ?? Intro::imported( $section['description'] ), Intro::allowed(), array( 'https', 'http', 'mailto' ) ); ?></div>
					<?php elseif ( '' !== $section['description'] ) : ?>
						<p class="nfg-description"><?php echo esc_html( $section['description'] ); ?></p>
					<?php endif; ?>
					<?php
					foreach ( $schema['items'] as $index => $item ) {
						if ( $page === $item['section'] ) {
							self::question( $item, $uid . '-q' . $index );
						}
					}
					?>
				</section>
			<?php endforeach; ?>
			<div class="nfg-actions">
				<button type="button" class="nfg-back" hidden><?php esc_html_e( 'Anterior', 'native-forms-for-google' ); ?></button>
				<button type="submit" aria-live="polite" class="wp-element-button wp-block-button__link"></button>
			</div>
			<div class="nfg-status" tabindex="-1" role="status" aria-live="polite" aria-atomic="true"></div>
		</form>
		<noscript><?php esc_html_e( 'Ative o JavaScript para preencher e enviar este formulário.', 'native-forms-for-google' ); ?></noscript>
		<?php
		return ob_get_clean();
	}

	private static function question( array $q, string $id ): void {
		$group   = in_array( $q['type'], array( 'CHECKBOX', 'MULTIPLE_CHOICE', 'SCALE' ), true );
		$details = $id . '-help ' . $id . '-error';
		?>
		<div class="nfg-card">
		<fieldset data-type="<?php echo esc_attr( $q['type'] ); ?>" data-routes="<?php echo esc_attr( wp_json_encode( $q['routes'] ) ); ?>"
			data-required="<?php echo (int) $q['required']; ?>">
			<legend>
				<?php if ( $group ) : ?>
					<?php echo esc_html( $q['title'] ); ?>
				<?php else : ?>
					<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $q['title'] ); ?></label>
				<?php endif; ?>
				<?php if ( $q['required'] ) : ?>
					<span aria-hidden="true" class="nfg-star">*</span><small class="nfg-sr"><?php esc_html_e( '(obrigatória)', 'native-forms-for-google' ); ?></small>
				<?php endif; ?>
			</legend>
			<div class="nfg-help" id="<?php echo esc_attr( $id ); ?>-help"><?php echo esc_html( $q['help'] ); ?></div>
			<?php if ( 'TEXT' === $q['type'] ) : ?>
				<input type="text" id="<?php echo esc_attr( $id ); ?>" maxlength="500" aria-describedby="<?php echo esc_attr( $details ); ?>" <?php echo ( $q['required'] ) ? 'required' : ''; ?>>
			<?php elseif ( 'PARAGRAPH_TEXT' === $q['type'] ) : ?>
				<textarea id="<?php echo esc_attr( $id ); ?>" rows="4" maxlength="5000" aria-describedby="<?php echo esc_attr( $details ); ?>" <?php echo ( $q['required'] ) ? 'required' : ''; ?>></textarea>
			<?php elseif ( 'LIST' === $q['type'] ) : ?>
				<select id="<?php echo esc_attr( $id ); ?>" aria-describedby="<?php echo esc_attr( $details ); ?>" <?php echo ( $q['required'] ) ? 'required' : ''; ?>>
					<option value=""><?php esc_html_e( 'Selecione uma opção', 'native-forms-for-google' ); ?></option>
					<?php foreach ( $q['choices'] as $option ) : ?>
						<option value="<?php echo esc_attr( $option ); ?>"><?php echo esc_html( $option ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php else : ?>
				<?php
				$scale   = 'SCALE' === $q['type'];
				$options = $scale ? range( $q['min'], $q['max'] ) : $q['choices'];
				$check   = 'CHECKBOX' === $q['type'];
				?>
				<div class="<?php echo $scale ? 'nfg-scale' : 'nfg-options'; ?>">
					<?php foreach ( $options as $i => $option ) : ?>
						<label>
							<input type="<?php echo $check ? 'checkbox' : 'radio'; ?>" name="<?php echo esc_attr( $id ); ?>"
								value="<?php echo esc_attr( $option ); ?>" aria-describedby="<?php echo esc_attr( $scale ? $details . ' ' . $id . '-ends' : $details ); ?>" <?php echo ( $q['required'] && ! $check ) ? 'required' : ''; ?>>
							<span><?php echo esc_html( $option ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
				<?php if ( $scale ) : ?>
					<div class="nfg-ends" id="<?php echo esc_attr( $id ); ?>-ends"><small><?php echo esc_html( $q['low'] ? $q['min'] . ' — ' . $q['low'] : '' ); ?></small>
						<small><?php echo esc_html( $q['high'] ? $q['max'] . ' — ' . $q['high'] : '' ); ?></small></div>
				<?php endif; ?>
			<?php endif; ?>
			<div class="nfg-error" id="<?php echo esc_attr( $id ); ?>-error" hidden></div>
		</fieldset>
		</div>
		<?php
	}
}
