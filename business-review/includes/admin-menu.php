<?php
namespace BusinessReview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\AdminMenu' ) ) {

	// The "Help & Demos" dashboard under Business Reviews. It sends no request of its own: pricing and
	// the Free vs Pro list are bundled with the plugin, and its pictures ship in assets/images/.
	class AdminMenu {

		private $hook = '';

		// Where "Delete data on uninstall" is kept.
		const OPTIONS_KEY      = 'business_review_options';
		const UNINSTALL_ACTION = 'business_review_save_uninstall_option';

		public function __construct() {
			add_action( 'admin_enqueue_scripts', [ $this, 'adminEnqueueScripts' ] );
			add_action( 'admin_menu', [ $this, 'adminMenu' ] );
			add_action( 'wp_ajax_' . self::UNINSTALL_ACTION, [ $this, 'saveUninstallOption' ] );
		}

		public static function deleteDataOnUninstall() {
			return ! empty( ( (array) get_option( self::OPTIONS_KEY, [] ) )['delete_data_on_uninstall'] );
		}

		// The Settings page's "Delete data on uninstall" switch. Administrators only.
		public function saveUninstallOption() {
			check_ajax_referer( self::UNINSTALL_ACTION, 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( __( 'Permission denied.', 'business-review' ), 403 );
			}

			$enabled = isset( $_POST['enabled'] ) && 'true' === sanitize_text_field( wp_unslash( $_POST['enabled'] ) );

			$options                             = (array) get_option( self::OPTIONS_KEY, [] );
			$options['delete_data_on_uninstall'] = $enabled;
			update_option( self::OPTIONS_KEY, $options );

			wp_send_json_success( [
				'enabled' => $enabled,
				'message' => $enabled
					? __( 'All plugin data will be deleted when uninstalled.', 'business-review' )
					: __( 'Plugin data will be preserved when uninstalled.', 'business-review' ),
			] );
		}

		public function adminEnqueueScripts( $hook ) {
			if ( ! $this->hook || $hook !== $this->hook ) {
				return;
			}
			$asset = require BUSINESS_REVIEW_DIR_PATH . 'build/admin-dashboard.asset.php';

			wp_enqueue_style( 'business-review-admin-dashboard', BUSINESS_REVIEW_DIR . 'build/admin-dashboard.css', [], BUSINESS_REVIEW_VERSION );
			// wp-util is added because the bundle calls the wp.ajax global.
			wp_enqueue_script( 'business-review-admin-dashboard', BUSINESS_REVIEW_DIR . 'build/admin-dashboard.js', array_unique( array_merge( $asset['dependencies'], [ 'wp-util' ] ) ), $asset['version'], true );
			wp_set_script_translations( 'business-review-admin-dashboard', 'business-review', BUSINESS_REVIEW_DIR_PATH . 'languages' );
			// The dashboard's logo, banner and video picture ship with the plugin.
			wp_add_inline_script( 'business-review-admin-dashboard', 'window.businessReviewImagesUrl = ' . wp_json_encode( BUSINESS_REVIEW_ASSETS_DIR . 'images/' ) . ';', 'before' );
		}

		public function adminMenu() {
			$this->hook = add_submenu_page(
				'edit.php?post_type=grbb',
				__( 'Help & Demos', 'business-review' ),
				__( 'Help & Demos', 'business-review' ),
				'manage_options',
				'business-review',
				[ $this, 'helpPage' ]
			);
		}

		public function helpPage() {
			?>
			<div
				id="businessReviewDashboard"
				data-info="<?php echo esc_attr( wp_json_encode( [
					'version'               => BUSINESS_REVIEW_VERSION,
					'adminUrl'              => admin_url(),
					'deleteDataOnUninstall' => self::deleteDataOnUninstall(),
					'uninstallNonce'        => wp_create_nonce( self::UNINSTALL_ACTION ),
				] ) ); ?>"
			></div>
			<?php
		}
	}
	new AdminMenu();
}
