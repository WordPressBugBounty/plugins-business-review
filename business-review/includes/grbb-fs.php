<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Business Reviews Pro checks function_exists( 'grbb_fs' ) to tell that this plugin is loaded, so the
// name stays as earlier versions had it. It returns a small object; see BusinessReview\ProHandoff.
if ( ! function_exists( 'grbb_fs' ) ) {
	function grbb_fs() {
		static $business_review_handoff = null;
		if ( null === $business_review_handoff ) {
			$business_review_handoff = new BusinessReview\ProHandoff();
		}
		return $business_review_handoff;
	}
}
