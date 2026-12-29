<?php
namespace BusinessReview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\CustomPost' ) ) {

	// The "Business Reviews" post type: each post holds one Business Review block, shown anywhere
	// with [business-review id="…"]. The post type, block and shortcode names stay as earlier
	// versions saved them.
	class CustomPost {

		const POST_TYPE  = 'grbb';
		const BLOCK_NAME = 'grbb/business-review';

		public function __construct() {
			add_action( 'init', [ $this, 'onInit' ], 20 );
			add_shortcode( 'business-review', [ $this, 'onAddShortcode' ] );
			add_filter( 'manage_grbb_posts_columns', [ $this, 'manageColumns' ], 10 );
			add_action( 'manage_grbb_posts_custom_column', [ $this, 'manageCustomColumns' ], 10, 2 );
			add_filter( 'use_block_editor_for_post', [ $this, 'useBlockEditorForPost' ], 999, 2 );
		}

		public function onInit() {
			$menuIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24" fill="#fff"><path d="M10.3 6.74a.75.75 0 01-.04 1.06l-2.908 2.7 2.908 2.7a.75.75 0 11-1.02 1.1l-3.5-3.25a.75.75 0 010-1.1l3.5-3.25a.75.75 0 011.06.04zm3.44 1.06a.75.75 0 111.02-1.1l3.5 3.25a.75.75 0 010 1.1l-3.5 3.25a.75.75 0 11-1.02-1.1l2.908-2.7-2.908-2.7z" /><path fillRule="evenodd" d="M1.5 4.25c0-.966.784-1.75 1.75-1.75h17.5c.966 0 1.75.784 1.75 1.75v12.5a1.75 1.75 0 01-1.75 1.75h-9.69l-3.573 3.573A1.457 1.457 0 015 21.043V18.5H3.25a1.75 1.75 0 01-1.75-1.75V4.25zM3.25 4a.25.25 0 00-.25.25v12.5c0 .138.112.25.25.25h2.5a.75.75 0 01.75.75v3.19l3.72-3.72a.75.75 0 01.53-.22h10a.25.25 0 00.25-.25V4.25a.25.25 0 00-.25-.25H3.25z" /></svg>';

			register_post_type( self::POST_TYPE, [
				'labels'              => [
					'name'          => __( 'Business Review', 'business-review' ),
					'singular_name' => __( 'Business Review', 'business-review' ),
					'menu_name'     => __( 'Business Reviews', 'business-review' ),
					'all_items'     => __( 'All Reviews', 'business-review' ),
					'add_new'       => __( 'Add New', 'business-review' ),
					'add_new_item'  => __( 'Add New Review', 'business-review' ),
					'edit_item'     => __( 'Edit', 'business-review' ),
					'new_item'      => __( 'New', 'business-review' ),
					'view_item'     => __( 'View', 'business-review' ),
					'search_items'  => __( 'Search', 'business-review' ),
					'not_found'     => __( 'No reviews found.', 'business-review' ),
				],
				'public'              => false,
				'show_ui'             => true,
				'show_in_rest'        => true,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'menu_icon'           => 'data:image/svg+xml;base64,' . base64_encode( $menuIcon ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- the menu icon is an inline SVG.
				'has_archive'         => false,
				'hierarchical'        => false,
				'capability_type'     => 'page',
				'rewrite'             => [ 'slug' => 'business-review' ],
				'supports'            => [ 'title', 'editor' ],
				'template'            => [ [ self::BLOCK_NAME ] ],
			] );
		}

		public function onAddShortcode( $atts ) {
			$atts    = shortcode_atts( [ 'id' => 0 ], $atts, 'business-review' );
			$post_id = absint( $atts['id'] );
			if ( ! $post_id ) {
				return '';
			}

			// Only Business Review posts, never other content by ID.
			$post = get_post( $post_id );
			if ( ! $post || self::POST_TYPE !== $post->post_type ) {
				return '';
			}
			if ( post_password_required( $post ) ) {
				return get_the_password_form( $post );
			}

			switch ( $post->post_status ) {
				case 'publish':
					return $this->displayContent( $post );
				case 'private':
					return current_user_can( 'read_post', $post_id ) ? $this->displayContent( $post ) : '';
				case 'draft':
				case 'pending':
				case 'future':
					return current_user_can( 'edit_post', $post_id ) ? $this->displayContent( $post ) : '';
				default:
					return '';
			}
		}

		// Renders the post's Business Review block (and nothing else), filtered through wp_kses_post().
		public function displayContent( $post ) {
			foreach ( parse_blocks( $post->post_content ) as $block ) {
				if ( self::BLOCK_NAME === ( $block['blockName'] ?? '' ) ) {
					return wp_kses_post( render_block( $block ) );
				}
			}
			return '';
		}

		public function manageColumns( $defaults ) {
			unset( $defaults['date'] );
			$defaults['shortcode'] = __( 'Shortcode', 'business-review' );
			$defaults['date']      = __( 'Date', 'business-review' );
			return $defaults;
		}

		public function manageCustomColumns( $column_name, $post_ID ) {
			if ( 'shortcode' === $column_name ) {
				$post_ID = absint( $post_ID );
				printf(
					'<div class="grbbFrontShortcode" id="grbbFrontShortcode-%1$d"><input value="[business-review id=%1$d]" data-business-review-shortcode="%1$d" readonly><span class="tooltip">%2$s</span></div>',
					absint( $post_ID ),
					esc_html__( 'Copy To Clipboard', 'business-review' )
				);
			}
		}

		public function useBlockEditorForPost( $use, $post ) {
			if ( $post && self::POST_TYPE === $post->post_type ) {
				return true;
			}
			return $use;
		}
	}
}
