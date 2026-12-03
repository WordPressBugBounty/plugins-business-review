<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'GRBB_Deal' ) ) {
    class GRBB_Deal {

        const SLUG = 'business-review-deal';

        const PARENT = 'edit.php?post_type=grbb';

        const END = '2026-12-07 23:59:59 UTC';

        const DISCOUNT = 45;

        const UP_TO = 0;

        const COUPON = 'BFCM2026';

        public static $hookSuffix = null;

        public function __construct() {
            add_action( 'admin_menu', [ $this, 'adminMenu' ], 20 );
        }

        public static function endTime() {
            return (int) strtotime( self::END );
        }

        public static function isActive() {
            if ( time() > self::endTime() ) {
                return false;
            }

            return ! ( function_exists( 'grbb_fs' ) && grbb_fs()->can_use_premium_code() );
        }

        public static function isUpTo() {
            return self::UP_TO > self::DISCOUNT;
        }

        public static function offText() {
            return self::isUpTo()
                /* translators: %d: Lifetime discount percentage. */
                ? sprintf( __( 'up to %d%%', 'business-review' ), self::UP_TO )
                /* translators: %d: Discount percentage. */
                : sprintf( __( '%d%%', 'business-review' ), self::DISCOUNT );
        }

        public static function url() {
            $base = false === strpos( self::PARENT, '.php' ) ? 'admin.php' : self::PARENT;

            return add_query_arg( 'page', self::SLUG, admin_url( $base ) );
        }

        public function adminMenu() {
            if ( ! self::isActive() ) {
                return;
            }

            $badge = self::isUpTo()
                /* translators: %d: Lifetime discount percentage. */
                ? sprintf( __( 'UP TO %d%%', 'business-review' ), self::UP_TO )
                /* translators: %d: Discount percentage. */
                : sprintf( __( '%d%% OFF', 'business-review' ), self::DISCOUNT );

            self::$hookSuffix = add_submenu_page(
                self::PARENT,
                __( 'Black Friday Deal', 'business-review' ),
                esc_html__( 'Black Friday', 'business-review' ) . ' <span style="display:inline-block;margin-left:2px;padding:0 5px;border-radius:9px;background:#7047eb;color:#fff;font-size:9px;font-weight:700;line-height:17px;vertical-align:1px;">' . esc_html( $badge ) . '</span>',
                'manage_options',
                self::SLUG,
                [ $this, 'renderPage' ]
            );
        }

        public function renderPage() {
            $info = [
                'version'      => GRBB_PLUGIN_VERSION,
                'endTime'      => self::endTime() * 1000,
                'discount'     => self::DISCOUNT,
                'upTo'         => self::isUpTo() ? self::UP_TO : 0,
                'coupon'       => self::COUPON,
                'dashboardUrl' => admin_url( 'edit.php?post_type=grbb&page=business-review#/welcome' ),
            ];
            ?>
            <div id='grbbDeal' data-info='<?php echo esc_attr( wp_json_encode( $info ) ); ?>'></div>
            <?php
        }
    }
    new GRBB_Deal();
}
