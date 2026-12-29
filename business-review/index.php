<?php
/**
 * Plugin Name: Business Reviews – build trust with real customer feedback
 * Plugin URI: https://bplugins.com/products/business-reviews/
 * Description: Display your Google, Facebook and Yelp business reviews in your posts and pages.
 * Version: 1.2.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: bPlugins
 * Author URI: https://bplugins.com
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: business-review
 */

namespace BusinessReview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Business Reviews Pro is a separate plugin that loads before this one and has everything this one has.
// While Pro is loaded, this plugin stands aside, so the two never clash.
if ( function_exists( 'grbb_fs' ) ) {
	return;
}

define( 'BUSINESS_REVIEW_VERSION', '1.2.0' );
define( 'BUSINESS_REVIEW_FILE', __FILE__ );
define( 'BUSINESS_REVIEW_DIR', plugin_dir_url( __FILE__ ) );
define( 'BUSINESS_REVIEW_DIR_PATH', plugin_dir_path( __FILE__ ) );
define( 'BUSINESS_REVIEW_ASSETS_DIR', plugin_dir_url( __FILE__ ) . 'assets/' );

// Business Reviews Pro (1.0.20) looks for grbb_fs() to tell that this plugin is loaded. When Pro is
// activated while this plugin is active, Pro calls grbb_fs()->set_basename(): this plugin then
// deactivates itself (never Pro), as earlier versions did. It does nothing else.
if ( ! class_exists( __NAMESPACE__ . '\ProHandoff' ) ) {
	class ProHandoff {
		public function set_basename( $is_premium = true, $file = '' ) {
			if ( ! function_exists( 'deactivate_plugins' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			deactivate_plugins( plugin_basename( BUSINESS_REVIEW_FILE ) );
		}

		public function can_use_premium_code() {
			return false;
		}
	}
}

require_once BUSINESS_REVIEW_DIR_PATH . 'includes/grbb-fs.php';
require_once BUSINESS_REVIEW_DIR_PATH . 'includes/api/BusinessReviewAPI.php';
require_once BUSINESS_REVIEW_DIR_PATH . 'includes/custom-post.php';
require_once BUSINESS_REVIEW_DIR_PATH . 'includes/admin-menu.php';

if ( ! class_exists( __NAMESPACE__ . '\Plugin' ) ) {
	class Plugin {

		private static $instance;

		public static function get_instance() {
			if ( ! self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		private function __construct() {
			new CustomPost();

			add_action( 'init', [ $this, 'onInit' ] );
			add_action( 'init', [ $this, 'registerSetting' ] );
			add_action( 'enqueue_block_assets', [ $this, 'enqueueBlockAssets' ] );
			add_action( 'admin_enqueue_scripts', [ $this, 'adminEnqueueScripts' ] );
			add_filter( 'plugin_action_links', [ $this, 'pluginActionLinks' ], 10, 2 );
			add_filter( 'plugin_row_meta', [ $this, 'pluginRowMeta' ], 10, 2 );
		}

		public function onInit() {
			register_block_type( BUSINESS_REVIEW_DIR_PATH . 'build' );
		}

		// The API keys and the Facebook connection. Kept under its old name: Business Reviews Pro reads it too.
		// Only administrators can read or change it through the REST API (/wp/v2/settings).
		public function registerSetting() {
			register_setting( 'grbb_apis', 'grbb_apis', [
				'show_in_rest'      => [
					'name'   => 'grbb_apis',
					'schema' => [ 'type' => 'string' ],
				],
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => [ $this, 'sanitizeApis' ],
			] );
		}

		// A JSON object of plain values. Keys this plugin does not use are kept (cleaned), because
		// Business Reviews Pro keeps its settings in the same option.
		public function sanitizeApis( $value ) {
			$data = json_decode( (string) $value, true );
			if ( ! is_array( $data ) ) {
				return '';
			}
			return wp_json_encode( self::sanitizeApiValues( $data ) );
		}

		private static function sanitizeApiValues( array $data ) {
			$clean = [];
			foreach ( $data as $key => $item ) {
				$key = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $key );
				if ( '' === $key ) {
					continue;
				}
				if ( is_array( $item ) ) {
					$clean[ $key ] = self::sanitizeApiValues( $item );
				} elseif ( is_bool( $item ) || is_int( $item ) || is_float( $item ) ) {
					$clean[ $key ] = $item;
				} elseif ( 'yelpBusinessURL' === $key ) {
					$clean[ $key ] = esc_url_raw( (string) $item );
				} elseif ( null !== $item ) {
					$clean[ $key ] = sanitize_text_field( (string) $item );
				}
			}
			return $clean;
		}

		// What the block's editor and front-end scripts need: the AJAX URL, and a nonce for logged-in users.
		public static function scriptData() {
			return [
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => is_user_logged_in() ? wp_create_nonce( Api::NONCE_ACTION ) : '',
			];
		}

		public function enqueueBlockAssets() {
			static $done = false;
			if ( $done ) {
				return;
			}
			$done = true;

			foreach ( [ 'editorScript', 'viewScript' ] as $field ) {
				$handle = generate_block_asset_handle( 'grbb/business-review', $field );
				if ( ! wp_script_is( $handle, 'registered' ) ) {
					continue;
				}
				$data = self::scriptData();
				if ( 'editorScript' === $field ) {
					// The API keys and the Facebook login are for administrators only (they save site settings).
					$data['canConnect'] = current_user_can( 'manage_options' );
				}
				wp_add_inline_script( $handle, 'window.businessReviewData = ' . wp_json_encode( $data ) . ';', 'before' );
			}
		}

		// The "Copy shortcode" field in the All Reviews list.
		public function adminEnqueueScripts( $hook ) {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( 'edit.php' !== $hook || ! $screen || CustomPost::POST_TYPE !== $screen->post_type ) {
				return;
			}
			wp_enqueue_style( 'business-review-admin', BUSINESS_REVIEW_ASSETS_DIR . 'css/admin.css', [], BUSINESS_REVIEW_VERSION );
			wp_enqueue_script( 'business-review-admin', BUSINESS_REVIEW_ASSETS_DIR . 'js/admin.js', [ 'wp-i18n' ], BUSINESS_REVIEW_VERSION, true );
			wp_set_script_translations( 'business-review-admin', 'business-review', BUSINESS_REVIEW_DIR_PATH . 'languages' );
		}

		public function pluginActionLinks( $links, $file ) {
			if ( plugin_basename( BUSINESS_REVIEW_FILE ) === $file ) {
				$links['business-review-dashboard'] = sprintf(
					'<a href="%s">%s</a>',
					esc_url( admin_url( 'edit.php?post_type=grbb&page=business-review' ) ),
					esc_html__( 'Help & Demos', 'business-review' )
				);
				$links['business-review-pro'] = sprintf(
					'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
					esc_url( 'https://bplugins.com/products/business-reviews/pricing/' ),
					esc_html__( 'Business Reviews Pro', 'business-review' )
				);
			}
			return $links;
		}

		public function pluginRowMeta( $links, $file ) {
			if ( plugin_basename( BUSINESS_REVIEW_FILE ) === $file ) {
				$links[] = sprintf( '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>', esc_url( 'https://bplugins.com/docs/business-reviews/' ), esc_html__( 'Docs & FAQs', 'business-review' ) );
				$links[] = sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'edit.php?post_type=grbb&page=business-review#/demos' ) ), esc_html__( 'Demos', 'business-review' ) );
			}
			return $links;
		}
	}
	Plugin::get_instance();
}
