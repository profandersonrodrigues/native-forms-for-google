<?php
/**
 * Registro privado de formulários e migração da beta.1.
 *
 * @package NativeFormsForGoogle
 */

namespace NativeFormsForGoogle;

defined( 'ABSPATH' ) || exit;

final class Forms {
	public static function register(): void {
		register_post_type(
			'nfg_form',
			array(
				'public'           => false,
				'map_meta_cap'     => false,
				'capabilities'     => array_fill_keys(
					array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'create_posts', 'delete_posts' ),
					'manage_options'
				),
				'show_ui'          => false,
				'show_in_rest'     => false,
				'can_export'       => false,
				'delete_with_user' => false,
				'supports'         => false,
			)
		);
	}

	public static function index(): array {
		return get_option(
			'nfg_registry',
			array(
				'deployment' => '',
				'posts'      => array(),
			)
		);
	}

	public static function url(): string {
		$id = self::index()['deployment'];
		return $id ? 'https://script.google.com/macros/s/' . $id . '/exec' : '';
	}

	public static function get( int $id ): array {
		$index = self::index();
		$post  = $index['posts'][ $id ] ?? 0;
		if ( ! $post ) {
			return 1 === $id && ! $index['posts'] ? get_option( 'nfg_connection', array() ) : array();
		}
		if ( 'nfg_form' !== get_post_type( $post ) || 'private' !== get_post_status( $post ) ) {
			return array();
		}
		$config = get_post_meta( $post, '_nfg_config', true );
		return is_array( $config ) && isset( $config['form'] ) ? $config + array( 'deployment' => $index['deployment'] ) : array();
	}

	public static function migrate(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$old = get_option( 'nfg_connection', array() );
		if ( ! empty( $old['form'] ) && ! self::index()['posts'] ) {
			self::create( $old );
		} elseif ( ! empty( $old['form'] ) ) {
			$current = self::get( 1 );
			ksort( $current );
			ksort( $old );
			if ( $old === $current ) {
				delete_option( 'nfg_connection' );
			}
		}
	}

	/** Serializa mudanças no índice. Os IDs públicos são independentes dos posts. */
	public static function create( array $config, bool $settings = false ): int {
		if ( ! add_option( 'nfg_registry_lock', time(), '', false ) ) {
			if ( (int) get_option( 'nfg_registry_lock' ) < time() - 120 ) {
				delete_option( 'nfg_registry_lock' );
			}
			return 0;
		}
		try {
			$index = self::index();
			$old   = get_option( 'nfg_connection', array() );
			if ( $old && ( $old !== $config || $index['posts'] ) ) {
				return 0;
			}
			foreach ( $index['posts'] as $id => $post ) {
				$current = self::get( $id );
				if ( $settings ? ! empty( $current['public'] ) : ( $current['form'] ?? '' ) === $config['form'] ) {
					return 0;
				}
			}
			if ( $settings ) {
				$index['deployment'] = $config['deployment'];
				update_option( 'nfg_registry', $index, false );
				return self::index() === $index ? 1 : 0;
			}
			if ( $index['deployment'] && $index['deployment'] !== $config['deployment'] ) {
				return 0;
			}
			$index['deployment'] = $config['deployment'];
			$id                  = count( $index['posts'] ) + 1;
			$post                = wp_insert_post(
				array(
					'post_type'   => 'nfg_form',
					'post_status' => 'private',
					'post_title'  => 'NFG ' . $id,
				)
			);
			if ( ! $post ) {
				return 0;
			}
			unset( $config['deployment'] );
			update_post_meta( $post, '_nfg_config', wp_slash( $config ) );
			if ( get_post_meta( $post, '_nfg_config', true ) !== $config ) {
				wp_delete_post( $post, true );
				return 0;
			}
			$index['posts'][ $id ] = $post;
			update_option( 'nfg_registry', $index, false );
			if ( self::index() !== $index ) {
				wp_delete_post( $post, true );
				return 0;
			}
			if ( $old && array_diff_key( $old, array( 'deployment' => true ) ) === $config ) {
				delete_option( 'nfg_connection' );
			}
			return $id;
		} finally {
			delete_option( 'nfg_registry_lock' );
		}
	}

	public static function save( int $id, array $config ): array {
		$index = self::index();
		$post  = $index['posts'][ $id ] ?? 0;
		if ( ! $post || $index['deployment'] !== $config['deployment'] || ( self::get( $id )['form'] ?? '' ) !== $config['form'] ) {
			return array( 'error' => 'storage' );
		}
		unset( $config['deployment'] );
		update_post_meta( $post, '_nfg_config', wp_slash( $config ) );
		return get_post_meta( $post, '_nfg_config', true ) === $config ? array() : array( 'error' => 'storage' );
	}
}
