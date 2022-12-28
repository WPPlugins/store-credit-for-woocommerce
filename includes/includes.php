<?php
if ( ! defined( 'WPINC' ) ) {
	die;
}

require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-coupon.php';
require_once plugin_dir_path( dirname( __FILE__ ) ) . 'public/class-discount.php';
require_once plugin_dir_path( dirname( __FILE__ ) ) . 'public/class-discount-validation.php';
require_once plugin_dir_path( dirname( __FILE__ ) ) . 'public/class-apply-coupon-overwrite.php';
require_once plugin_dir_path( dirname( __FILE__ ) ) . 'public/class-credit-score-counting.php';