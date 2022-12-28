<?php
if ( ! defined( 'WPINC' ) ) {
	die;
}

class Pi_store_credit_coupon{
    protected static $instance = null;

    public static function get_instance( ) {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

    protected function __construct( ){
        add_filter( 'woocommerce_coupon_discount_types', [ $this,'customDiscountType' ], 10, 1 );

        add_filter( 'woocommerce_coupon_data_tabs', [ $this, 'storeCreditUsedDetailTab' ]);

        add_action( 'woocommerce_coupon_data_panels', [ $this, 'storeCreditDetailsPanel' ], 10, 2);

        add_action('admin_notices',  [ $this, 'checkOffer' ] );
    }

    function customDiscountType( $discount_types ){
        $discount_types[ 'pi_store_credit' ] = __( 'Store credit', 'store-credit-for-woocommerce' );
        return $discount_types;
    }

    function storeCreditUsedDetailTab( $tabs ){
        $tabs['store_credit_usage'] = array(
            'label'  => __( 'Credit usage', 'store-credit-for-woocommerce' ),
            'target' => 'store_credit_coupon_data',
            'class'  => 'store_credit_coupon_data',
        );
        return $tabs;
    }

    function storeCreditDetailsPanel( $id, $coupon ){
        $allowed_emails = get_post_meta( $id, 'customer_email', true );
        $usage_data = $this->couponUsageDetail( $coupon );
        $coupon_amt = $coupon->get_amount();
        ?>
        <div id="store_credit_coupon_data" class="panel woocommerce_options_panel">
            <table id="store_credit_detail_table">
                <tr>
                    <th><?php _e('State', 'store-credit-for-woocommerce'); ?></th>
                    <th><?php _e('Email id', 'store-credit-for-woocommerce'); ?></th>
                    <th><?php _e('Credit remaining', 'store-credit-for-woocommerce'); ?></th>
                </tr>
                <?php
                    if(!empty($usage_data) && is_array($usage_data)){
                        foreach($usage_data as $email => $data){
                            $state = in_array($email, $allowed_emails ) ? __('Active', 'store-credit-for-woocommerce') : __('Disabled', 'store-credit-for-woocommerce');
                            echo '<tr>';
                                echo '<td>'.esc_html($state).'</td>';
                                echo '<td>'.esc_html($email).'</td>';
                                echo '<td>'.esc_html($data['credit_available']).'</td>';
                            echo '</tr>';
                        }
                    }else{
                ?>
                    <tr><td colspan="3"><?php _e('No data found', 'store-credit-for-woocommerce'); ?></td></tr>
                <?php } ?>
            </table>
        </div>
        <?php
    }

    function couponUsageDetail( $coupon ){
        
        $emails = Pi_store_credit_discount::getAllEmailId( $coupon->get_id() );
        
        $usage_data = [];

        if(!empty($emails)){
            foreach($emails as $email){
                    $usage_data[$email] = [
                        'credit_available' => Pi_store_credit_discount::getUserAvailableDiscountAmount($coupon, $email)
                    ];
            }
        }

        return $usage_data;
    }



    function checkOffer( ){
        $screen = get_current_screen();
        if ( $screen->id == 'shop_coupon' ){
            global $post;
            $id = $post->ID;
            $errors = $this->checkErrors( $id );

            if(!empty($errors)){
                $this->displayError( $errors, __('Error in Store credit coupon', 'store-credit-for-woocommerce') );
            }
        }
    }

    function checkErrors( $id ){
        $errors = [];

        if( ! Pi_store_credit_discount::isCreditCoupon( $id ) ) return $errors;

        $this->customEmailPresent( $id, $errors );

        return $errors;
    }

    function customEmailPresent( $id, &$errors ){
       $email = get_post_meta( $id, 'customer_email', true );
       if(empty( $email )){
        $errors[] = __('Usage restriction >> Allowed emails cant be left empty', 'store-credit-for-woocommerce');
       }
    }

    function displayError( $errors, $title ){
        $error_msg = '<ol>';
        foreach($errors as $error){
            $error_msg .= '<li>'.$error.'</li>';
        }
        $error_msg .= '</ol>';
        echo '<div class="error">';
        echo '<h4>'.esc_html($title).'</h4>';
        echo wp_kses($error_msg, ['li'=>[], 'strong' => []]);
        echo '</div>';
    }
}

Pi_store_credit_coupon::get_instance();