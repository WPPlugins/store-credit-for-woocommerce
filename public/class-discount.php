<?php
if ( ! defined( 'WPINC' ) ) {
	die;
}

class Pi_store_credit_discount{

    protected static $instance = null;

    public static function get_instance( ) {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

    protected function __construct( ){
       add_filter('woocommerce_coupon_get_discount_amount', [ __CLASS__,'discountAmount' ], 10, 5 );

        add_filter( 'woocommerce_cart_coupon_types', [ __CLASS__, 'cartSupportDiscountType'], 10);
    }

    static function discountAmount($discount, $discounting_amount, $cart_item, $single, $coupon ){

        if( ! self::isCreditCoupon( $coupon->get_id() ) ) return $discount;

        /**
         * This part is form WooCommerce \includes\class-wc-coupon.php fixed_cart discount type
         */
        $cart_item_qty = is_null( $cart_item ) ? 1 : $cart_item['quantity'];

        if ( wc_prices_include_tax() ) {
            $discount_percent = ( wc_get_price_including_tax( $cart_item['data'] ) * $cart_item_qty ) / WC()->cart->subtotal;
        } else {
            $discount_percent = ( wc_get_price_excluding_tax( $cart_item['data'] ) * $cart_item_qty ) / WC()->cart->subtotal_ex_tax;
        }

        $amount = self::getUserAvailableDiscountAmount( $coupon );

        $discount = ( (float) $amount * $discount_percent ) / $cart_item_qty;
        
        return $discount;
    }

    static function isCreditCoupon( $id ){
        $type = get_post_meta($id, 'discount_type', true);

        if($type == 'pi_store_credit') return true;

        return false;
    }

    static function cartSupportDiscountType( $discount_types ){
        $discount_types[] = 'pi_store_credit';
        return $discount_types;
    }

    static function getUserAvailableDiscountAmount( $coupon, $email_id = '' ){
        if(empty($email_id)){
            $email_id = self::getEmailId( $coupon );
        }

        if(empty($email_id)) return 0;

        $orders = get_post_meta($coupon->get_id(), $email_id);

        $amount = $coupon->get_amount();
        
        if(empty( $orders )) return $amount;

        $total_discount_given = self::getTotalDiscountAmount( $orders );

        return $amount >= $total_discount_given ? ($amount - $total_discount_given) : 0;

    }

    static function getTotalDiscountAmount( $orders_id ){
        $total_discount = 0;
        foreach( $orders_id as $order_id){
            $order = wc_get_order( $order_id );

            if(! $order ) continue;

            $discount_given = $order->get_discount_total();

            $total_discount += $discount_given;
        }
        return $total_discount;
    }

    static function getEmailId($coupon){
        if(isset($_POST['billing_email'])) {
            $billing_email_id = sanitize_text_field($_POST['billing_email']);
        }elseif(function_exists('WC') && is_object(WC()->session)){
            $billing_email_id = WC()->session->get('billing_email', '');
        }

        if(empty($billing_email_id)) return ;

        $coupon_email_id = get_post_meta($coupon->get_id(), 'customer_email', true);

        if(in_array($billing_email_id, $coupon_email_id)) return $billing_email_id;

        return ;
    }

    static function getAllEmailId( $coupon_id ){
        $all_meta_data = get_post_meta( $coupon_id );
        $direct_email = get_post_meta( $coupon_id, 'customer_email', true );
        $emails = [];
        foreach($all_meta_data as $key => $data){
            if( is_email( $key ) ){
                $emails[] = $key;
            }
        }
        $final_list = is_array($direct_email) ? array_merge($emails, $direct_email) : $emails;
        return array_unique( $final_list );
    }
}

Pi_store_credit_discount::get_instance();