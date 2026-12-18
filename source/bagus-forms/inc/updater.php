<?php
/**
 * Self-update from the public GitHub repository arimpranata/bagus-design-system.
 *
 * Reads <slug>-update.json: { "version": "1.2.1", "download_url": "https://…/<slug>.zip",
 * "requires": "6.0", "requires_php": "7.4", "tested": "6.8", "changelog": "<h4>…</h4>" }.
 * When "version" is newer, WordPress shows "Update available" under Plugins / Dashboard → Updates
 * and installs it with one click (or automatically when auto-updates are on).
 * "Check again" on Dashboard → Updates skips the 6-hour cache.
 *
 * @package Bagus
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Bagus_GitHub_Plugin_Updater' ) ) {
	/** One plugin's updater. */
	class Bagus_GitHub_Plugin_Updater {
		/** @var string plugin basename, e.g. bagus-forms/bagus-forms.php */
		private $basename;
		/** @var string folder name */
		private $slug;
		/** @var string manifest URL */
		private $url;
		/** @var string installed version */
		private $version;
		/** @var string plugin name */
		private $name;

		/**
		 * @param string $file    Main plugin file.
		 * @param string $version Installed version.
		 * @param string $url     Manifest URL.
		 * @param string $name    Plugin name.
		 */
		public function __construct( $file, $version, $url, $name ) {
			$this->basename = plugin_basename( $file );
			$this->slug     = dirname( $this->basename );
			$this->url      = $url;
			$this->version  = $version;
			$this->name     = $name;
			add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check' ) );
			add_filter( 'plugins_api', array( $this, 'details' ), 10, 3 );
			add_filter( 'upgrader_source_selection', array( $this, 'fix_dir' ), 10, 4 );
			add_action( 'upgrader_process_complete', array( $this, 'flush' ) );
		}

		/** Transient key. */
		private function key() {
			return 'bagus_upd_' . md5( $this->url );
		}

		/**
		 * Manifest, cached 6 h (a failed check 1 h).
		 *
		 * @return array|null
		 */
		public function info() {
			$force = is_admin() && isset( $_GET['force-check'] ); // phpcs:ignore WordPress.Security.NonceVerification
			if ( ! $force ) {
				$c = get_site_transient( $this->key() );
				if ( false !== $c ) {
					return is_array( $c ) ? $c : null;
				}
			}
			$res  = wp_remote_get( add_query_arg( 't', time(), $this->url ), array( 'timeout' => 8 ) );
			$info = null;
			if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
				$d = json_decode( wp_remote_retrieve_body( $res ), true );
				if ( is_array( $d ) && ! empty( $d['version'] ) && ! empty( $d['download_url'] )
					&& preg_match( '/^\d+(\.\d+){0,3}$/', (string) $d['version'] ) && 0 === strpos( (string) $d['download_url'], 'https://' ) ) {
					$info = array(
						'version'      => (string) $d['version'],
						'download_url' => esc_url_raw( (string) $d['download_url'] ),
						'requires'     => sanitize_text_field( (string) ( $d['requires'] ?? '' ) ),
						'requires_php' => sanitize_text_field( (string) ( $d['requires_php'] ?? '' ) ),
						'tested'       => sanitize_text_field( (string) ( $d['tested'] ?? '' ) ),
						'changelog'    => wp_kses_post( (string) ( $d['changelog'] ?? '' ) ),
					);
				}
			}
			set_site_transient( $this->key(), $info ? $info : 'none', $info ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
			return $info;
		}

		/**
		 * Tell WordPress about a newer version.
		 *
		 * @param object $t Update transient.
		 * @return object
		 */
		public function check( $t ) {
			if ( ! is_object( $t ) ) {
				$t = new stdClass();
			}
			$info = $this->info();
			$item = (object) array(
				'id'           => $this->basename,
				'slug'         => $this->slug,
				'plugin'       => $this->basename,
				'new_version'  => $info ? $info['version'] : $this->version,
				'url'          => 'https://github.com/arimpranata/bagus-design-system',
				'package'      => $info ? $info['download_url'] : '',
				'requires'     => $info ? $info['requires'] : '',
				'requires_php' => $info ? $info['requires_php'] : '',
				'tested'       => $info ? $info['tested'] : '',
			);
			if ( $info && version_compare( $info['version'], $this->version, '>' ) ) {
				$t->response[ $this->basename ] = $item;
				if ( isset( $t->no_update ) ) { unset( $t->no_update[ $this->basename ] ); }
			} else {
				$t->no_update[ $this->basename ] = $item; // Shows the auto-update toggle.
				if ( isset( $t->response ) ) { unset( $t->response[ $this->basename ] ); }
			}
			return $t;
		}

		/**
		 * "View details" popup.
		 *
		 * @param mixed  $res    Result.
		 * @param string $action Action.
		 * @param object $args   Args.
		 * @return mixed
		 */
		public function details( $res, $action, $args ) {
			if ( 'plugin_information' !== $action || ( $args->slug ?? '' ) !== $this->slug ) {
				return $res;
			}
			$info = $this->info();
			if ( ! $info ) {
				return $res;
			}
			return (object) array(
				'name'          => $this->name,
				'slug'          => $this->slug,
				'version'       => $info['version'],
				'requires'      => $info['requires'],
				'requires_php'  => $info['requires_php'],
				'tested'        => $info['tested'],
				'download_link' => $info['download_url'],
				'sections'      => array( 'changelog' => $info['changelog'] ? $info['changelog'] : '<p>' . esc_html( $info['version'] ) . '</p>' ),
			);
		}

		/**
		 * Keep the plugin folder name whatever the zip's top folder is called.
		 *
		 * @param string $source        Unpacked source.
		 * @param string $remote_source Remote source.
		 * @param object $upgrader      Upgrader.
		 * @param array  $extra         Extra.
		 * @return string|WP_Error
		 */
		public function fix_dir( $source, $remote_source, $upgrader, $extra = array() ) {
			global $wp_filesystem;
			if ( ( $extra['plugin'] ?? '' ) !== $this->basename || ! $wp_filesystem ) {
				return $source;
			}
			$wanted = trailingslashit( $remote_source ) . $this->slug . '/';
			if ( untrailingslashit( $source ) === untrailingslashit( $wanted ) ) {
				return $source;
			}
			return $wp_filesystem->move( $source, $wanted, true ) ? $wanted : new WP_Error( 'bagus_rename', $this->name . ': could not rename the update folder.' );
		}

		/** Fresh check after any update. */
		public function flush() {
			delete_site_transient( $this->key() );
		}
	}
}
