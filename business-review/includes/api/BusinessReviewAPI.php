<?php
namespace BusinessReview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\Api' ) ) {

	// Fetches the reviews from Google, Facebook and Yelp with the keys saved in the "Business Review"
	// editor sidebar, and caches them for a day.
	class Api {

		const NONCE_ACTION   = 'business_review_ajax';
		const FB_API_VERSION = 'v21.0';
		const CACHE_TIME     = DAY_IN_SECONDS;
		const RETRY_TIME     = 10 * MINUTE_IN_SECONDS;
		const ERRORS_OPTION  = 'business_review_api_errors';
		const PLATFORMS      = [ 'facebook', 'google', 'yelp' ];

		// Facebook returns the newest reviews first, up to this many per request.
		const FB_PAGE_SIZE = 500;

		public function __construct() {
			// Public: the block shows reviews to every visitor, so logged-out visitors can read them too.
			add_action( 'wp_ajax_business_review_get_reviews', [ $this, 'getReviews' ] );
			add_action( 'wp_ajax_nopriv_business_review_get_reviews', [ $this, 'getReviews' ] );

			add_action( 'wp_ajax_business_review_get_access_token', [ $this, 'getAccessToken' ] );
			add_action( 'wp_ajax_business_review_clear_cache', [ $this, 'clearCache' ] );

			// The names 1.0.23 used, for editor scripts cached before the update.
			add_action( 'wp_ajax_grbb_get_access_token', [ $this, 'getAccessToken' ] );
			add_action( 'wp_ajax_grbb_remove_cache', [ $this, 'clearCache' ] );
		}

		// Server-side requests say which plugin sends them, not which site.
		private static function requestArgs( array $args = [] ) {
			$args['user-agent'] = 'BusinessReviews/' . BUSINESS_REVIEW_VERSION;
			$args['timeout']    = 15;
			return $args;
		}

		private static function apiData() {
			$data = json_decode( (string) get_option( 'grbb_apis', '' ), true );
			return is_array( $data ) ? $data : [];
		}

		// The nonce printed with the block (or the one 1.0.23 printed, for pages cached before the update).
		private static function verifyNonce() {
			$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : '';
			return wp_verify_nonce( $nonce, self::NONCE_ACTION ) || wp_verify_nonce( $nonce, 'wp_rest' );
		}

		public function getReviews() {
			// Pages can be cached for logged-out visitors, and a cached nonce expires, so the nonce is
			// checked for logged-in users only. This handler reads public reviews and changes no setting.
			if ( is_user_logged_in() && ! self::verifyNonce() ) {
				wp_send_json_error( [ 'message' => __( 'Your session has expired. Please reload the page.', 'business-review' ) ], 403 );
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only request; a logged-in user's nonce is checked above.
			$requested = isset( $_GET['platform'] ) ? sanitize_text_field( wp_unslash( $_GET['platform'] ) ) : '';
			$platforms = array_intersect( self::PLATFORMS, array_map( 'trim', explode( ',', $requested ) ) );

			$reviews = [];
			foreach ( $platforms as $platform ) {
				$reviews[ $platform ] = $this->fetch( $platform );
			}

			// What went wrong is shown in the editor only.
			$reviews['errors'] = current_user_can( 'edit_posts' ) ? self::errors() : [];

			wp_send_json( $reviews );
		}

		private function fetch( $platform ) {
			switch ( $platform ) {
				case 'facebook':
					return $this->getFacebookReviews();
				case 'google':
					return $this->getGoogleReviews();
				case 'yelp':
					return $this->getYelpReviews();
			}
			return [];
		}

		private static function errors() {
			$errors = get_option( self::ERRORS_OPTION, [] );
			return is_array( $errors ) ? $errors : [];
		}

		// Errors are kept so that the editor can show them. Only a request from someone who can edit
		// posts records them; a visitor's request never writes a setting.
		private static function setError( $platform, $message = '' ) {
			if ( ! current_user_can( 'edit_posts' ) ) {
				return;
			}
			$errors = self::errors();
			if ( $message ) {
				$errors[ $platform ] = $message;
			} elseif ( isset( $errors[ $platform ] ) ) {
				unset( $errors[ $platform ] );
			} else {
				return;
			}
			update_option( self::ERRORS_OPTION, $errors, false );
		}

		private static function failedKey( $platform ) {
			return 'business_review_' . $platform . '_failed';
		}

		// After a failed request, visitors get no reviews for a few minutes instead of starting a new
		// request each time. Editors always try again.
		private static function backingOff( $platform ) {
			return ! current_user_can( 'edit_posts' ) && get_transient( self::failedKey( $platform ) );
		}

		private static function failed( $platform, $message ) {
			set_transient( self::failedKey( $platform ), 1, self::RETRY_TIME );
			self::setError( $platform, $message );
		}

		private static function succeeded( $platform ) {
			delete_transient( self::failedKey( $platform ) );
			self::setError( $platform );
		}

		private static function connectionError( $service ) {
			/* translators: %s: Service name, e.g. "Google". */
			return sprintf( __( 'Could not connect to %s. Please try again later.', 'business-review' ), $service );
		}

		private static function serviceError( $service, $code ) {
			$code = sanitize_text_field( (string) $code );
			return $code
				/* translators: 1: Service name, e.g. "Google", 2: Error code the service returned. */
				? sprintf( __( '%1$s did not return the reviews (%2$s). Please check the key and the business details.', 'business-review' ), $service, $code )
				/* translators: %s: Service name, e.g. "Google". */
				: sprintf( __( '%s did not return the reviews. Please check the key and the business details.', 'business-review' ), $service );
		}

		public function getYelpReviews() {
			$data    = self::apiData();
			$yelpKey = $data['yelpKey'] ?? '';
			$bizUrl  = $data['yelpBusinessURL'] ?? '';

			if ( ! $yelpKey || ! $bizUrl ) {
				self::setError( 'yelp' );
				return [];
			}

			$reviews = get_transient( 'business_review_yelp_reviews' );
			if ( is_array( $reviews ) ) {
				return $reviews;
			}
			if ( self::backingOff( 'yelp' ) ) {
				return [];
			}

			$path     = trim( (string) wp_parse_url( $bizUrl, PHP_URL_PATH ), '/' );
			$segments = $path ? explode( '/', $path ) : [];
			$bizIndex = array_search( 'biz', $segments, true );
			$alias    = false !== $bizIndex ? ( $segments[ $bizIndex + 1 ] ?? '' ) : '';

			if ( ! $alias ) {
				self::setError( 'yelp', __( 'Invalid Yelp Business URL. Expected a URL like https://www.yelp.com/biz/your-business-name.', 'business-review' ) );
				return [];
			}

			$url      = 'https://api.yelp.com/v3/businesses/' . rawurlencode( $alias ) . '/reviews?limit=20&sort_by=yelp_sort';
			$response = wp_safe_remote_get( $url, self::requestArgs( [ 'headers' => [ 'Authorization' => 'Bearer ' . $yelpKey ] ] ) );

			if ( is_wp_error( $response ) ) {
				self::failed( 'yelp', self::connectionError( 'Yelp' ) );
				return [];
			}

			$body = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( ! is_array( $body ) || isset( $body['error'] ) ) {
				self::failed( 'yelp', self::serviceError( 'Yelp', $body['error']['code'] ?? '' ) );
				return [];
			}

			$reviews = is_array( $body['reviews'] ?? null ) ? $body['reviews'] : [];
			self::succeeded( 'yelp' );
			set_transient( 'business_review_yelp_reviews', $reviews, self::CACHE_TIME );

			return $reviews;
		}

		// Google picks which five reviews to return by the requested language, so the language is sent
		// explicitly. Google accepts codes like 'nl', 'bn' and 'zh-CN'.
		private static function googleLanguage( array $data ) {
			$language = isset( $data['googleReviewLanguage'] ) ? trim( (string) $data['googleReviewLanguage'] ) : '';
			return substr( preg_replace( '/[^a-zA-Z\-]/', '', $language ), 0, 10 );
		}

		public function getGoogleReviews() {
			$data      = self::apiData();
			$placeId   = $data['googlePlaceID'] ?? '';
			$key       = $data['googlePlaceKey'] ?? '';
			$language  = self::googleLanguage( $data );
			$translate = ! empty( $data['googleTranslate'] );

			if ( ! $placeId || ! $key ) {
				self::setError( 'google' );
				return [];
			}

			// The cache remembers the language and translate mode it was fetched with.
			$cached = get_transient( 'business_review_google_reviews' );
			if ( is_array( $cached ) && isset( $cached['language'], $cached['translate'], $cached['reviews'] ) && $cached['language'] === $language && $cached['translate'] === $translate ) {
				return $cached['reviews'];
			}
			if ( self::backingOff( 'google' ) ) {
				return [];
			}

			// reviews_no_translations=true keeps each review's own language.
			$url = 'https://maps.googleapis.com/maps/api/place/details/json?place_id=' . rawurlencode( $placeId ) . '&fields=reviews&reviews_no_translations=' . ( $translate ? 'false' : 'true' ) . '&key=' . rawurlencode( $key );
			if ( $language ) {
				$url .= '&language=' . rawurlencode( $language );
			}

			$response = wp_safe_remote_get( $url, self::requestArgs() );

			if ( is_wp_error( $response ) ) {
				self::failed( 'google', self::connectionError( 'Google' ) );
				return [];
			}

			$body = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( ! is_array( $body ) || ( isset( $body['status'] ) && 'OK' !== $body['status'] ) ) {
				self::failed( 'google', self::serviceError( 'Google', $body['status'] ?? '' ) );
				return [];
			}

			$reviews = is_array( $body['result']['reviews'] ?? null ) ? $body['result']['reviews'] : [];
			self::succeeded( 'google' );
			set_transient( 'business_review_google_reviews', [ 'language' => $language, 'translate' => $translate, 'reviews' => $reviews ], self::CACHE_TIME );

			return $reviews;
		}

		private static function graphGet( $path, array $query ) {
			$url      = 'https://graph.facebook.com/' . self::FB_API_VERSION . '/' . $path . '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
			$response = wp_safe_remote_get( $url, self::requestArgs() );

			if ( is_wp_error( $response ) ) {
				self::failed( 'facebook', self::connectionError( 'Facebook' ) );
				return null;
			}

			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( ! is_array( $body ) || isset( $body['error'] ) ) {
				self::failed( 'facebook', self::serviceError( 'Facebook', $body['error']['code'] ?? '' ) );
				return null;
			}
			return $body;
		}

		public function getFacebookReviews() {
			$data            = self::apiData();
			$accessToken     = $data['fbAccessToken'] ?? '';
			$pageAccessToken = $data['fbPageAccessToken'] ?? '';
			$pageID          = $data['pageID'] ?? '';

			if ( ! $accessToken ) {
				self::setError( 'facebook' );
				return [];
			}

			$reviews = get_transient( 'business_review_fb_reviews' );

			if ( ! is_array( $reviews ) ) {
				if ( self::backingOff( 'facebook' ) ) {
					return [];
				}

				// Find the connected Page's token when it was not saved with the connection.
				if ( ! $pageAccessToken || ! $pageID ) {
					$body = self::graphGet( 'me/accounts', [ 'access_token' => $accessToken, 'limit' => 250 ] );
					if ( null === $body ) {
						return [];
					}
					foreach ( (array) ( $body['data'] ?? [] ) as $page ) {
						if ( empty( $page['access_token'] ) ) {
							continue;
						}
						if ( $pageID && isset( $page['id'] ) && (string) $page['id'] === (string) $pageID ) {
							$pageAccessToken = $page['access_token'];
							break;
						}
						if ( ! $pageAccessToken ) {
							$pageAccessToken = $page['access_token'];
							$pageID          = $page['id'] ?? '';
						}
					}
				}

				if ( ! $pageAccessToken || ! $pageID ) {
					self::failed( 'facebook', __( 'Could not read the connected Facebook Page. Please remove the authorization and connect the Page again.', 'business-review' ) );
					return [];
				}

				$body = self::graphGet( rawurlencode( (string) $pageID ) . '/ratings', [
					'access_token' => $pageAccessToken,
					'fields'       => 'reviewer{id,name,picture.width(120).height(120)},created_time,rating,recommendation_type,review_text',
					'limit'        => self::FB_PAGE_SIZE,
				] );
				if ( null === $body ) {
					return [];
				}

				$reviews = is_array( $body['data'] ?? null ) ? $body['data'] : [];
				self::succeeded( 'facebook' );
				set_transient( 'business_review_fb_reviews', $reviews, self::CACHE_TIME );
			}

			foreach ( $reviews as $key => $review ) {
				if ( isset( $review['review_text'] ) && is_string( $review['review_text'] ) ) {
					$reviews[ $key ]['review_text'] = wp_strip_all_tags( $review['review_text'] );
				}
			}

			return $reviews;
		}

		// After the user approves the Facebook login in the pop-up, bPlugins' connector hands the tokens
		// over once, for the random "state" this browser made. Administrators only.
		public function getAccessToken() {
			$nonce_ok = isset( $_GET['nonce'] ) && ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['nonce'] ) ), self::NONCE_ACTION ) || wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['nonce'] ) ), 'wp_rest' ) );
			if ( ! $nonce_ok || ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => __( 'You are not allowed to do this.', 'business-review' ) ], 403 );
			}

			$state = isset( $_GET['state'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_GET['state'] ) ) ) : '';
			if ( ! $state ) {
				wp_send_json_error( [ 'message' => __( 'The Facebook connection could not be completed. Please try again.', 'business-review' ) ], 400 );
			}

			$response = wp_safe_remote_get( 'https://api.bplugins.com/wp-json/facebook/v1/get-token?state=' . rawurlencode( $state ), self::requestArgs() );
			$body     = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );

			if ( ! is_array( $body ) || empty( $body['access_token'] ) ) {
				wp_send_json_error( [ 'message' => __( 'The Facebook connection could not be completed. Please try again.', 'business-review' ) ], 502 );
			}

			wp_send_json( [
				'access_token'      => sanitize_text_field( (string) $body['access_token'] ),
				'page_access_token' => sanitize_text_field( (string) ( $body['page_access_token'] ?? '' ) ),
				'page_id'           => sanitize_text_field( (string) ( $body['page_id'] ?? '' ) ),
			] );
		}

		public static function deleteCache() {
			foreach ( [ 'business_review_yelp_reviews', 'business_review_google_reviews', 'business_review_fb_reviews', 'grbb_yelp_reviews', 'grbb_google_reviews', 'grbb_fb_reviews' ] as $transient ) {
				delete_transient( $transient );
			}
			foreach ( self::PLATFORMS as $platform ) {
				delete_transient( self::failedKey( $platform ) );
			}
		}

		// Run when the keys are saved in the editor sidebar, so the next request fetches fresh reviews.
		public function clearCache() {
			if ( ! self::verifyNonce() || ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => __( 'You are not allowed to do this.', 'business-review' ) ], 403 );
			}

			self::deleteCache();
			wp_send_json_success();
		}
	}
	new Api();
}
