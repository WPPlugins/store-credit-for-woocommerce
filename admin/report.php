<?php

class pi_store_credit_report{

    public $plugin_name;

    private $setting = array();

    private $active_tab;

    private $this_tab = 'report';

    private $setting_key = 'pi_store_credit_main_report';


    function __construct($plugin_name){
        $this->plugin_name = $plugin_name;

        $this->tab_name = __("Report",'store-credit-for-woocommerce');

        $this->tab = sanitize_text_field(filter_input( INPUT_GET, 'tab'));

        $this->active_tab = $this->tab != "" ? $this->tab : 'default';

        $this->settings = array(
              
        );

        if($this->this_tab == $this->active_tab){
            add_action($this->plugin_name.'_tab_content', array($this,'tab_content'));
        }

        add_action($this->plugin_name.'_tab', array($this,'tab'),1);

        $this->register_settings();
        
    }

    function register_settings(){   

        foreach($this->settings as $setting){
            register_setting( $this->setting_key, $setting['field']);
        }
    
    }

    function tab(){
        ?>
        <a class=" pi-side-menu  <?php echo ($this->active_tab == $this->this_tab ? 'bg-primary' : 'bg-secondary'); ?>" href="<?php echo admin_url( 'admin.php?page='.sanitize_text_field($_GET['page']).'&tab='.$this->this_tab ); ?>">
        <span class="dashicons dashicons-filter"></span> <?php echo $this->tab_name; ?> 
        </a>
        <?php
    }

    function tab_content(){
       $page = isset($_GET['page_no']) ? absint($_GET['page_no']) : 1;
       $per_page = abs(apply_filters('psiol_scfw_report_per_page', 50)); 
       $all_coupons_ids = $this->get_all_store_credit($page, $per_page);
       echo '<table class="table table-striped mt-3" id="pisol-credit-report">';
       echo $this->table_heading();
       echo '<tbody  class="text-center">';
       foreach($all_coupons_ids as $coupon_id){
           $coupon = new WC_Coupon($coupon_id);
           echo $this->table_row($coupon);
        }
       echo '</tbody>';
       echo '</table>';
       echo '<nav aria-label="Page navigation example">';
       echo '<ul class="pagination">';
        if ($page > 1) {
            $previous = admin_url('admin.php?page=pisol-store-credit-setting&tab=report&page_no='.($page - 1));
            echo '<li class="page-item"><a  class="page-link" href="'.$previous.'">Previous</a></li>';
        }

        if (count($all_coupons_ids) != 0) {
            $next = admin_url('admin.php?page=pisol-store-credit-setting&tab=report&page_no='.($page + 1));
            echo '<li class="page-item"><a  class="page-link"  href="'.$next.'">Next</a></li>';
        }
        echo '</ul>';
        echo '</nav>';
    }

    function get_all_store_credit($page = 1, $per_page = 10){
        $args = array(
            'post_type'      => 'shop_coupon', 
            'posts_per_page' => -1, 
            'posts_per_page' => $per_page, 
            'paged'          => $page,
            'fields'         => 'ids',
            'meta_query'     => array(
                array(
                    'key'   => 'discount_type', 
                    'value' => 'pi_store_credit'
                ),
            'orderby'        => 'ID',
            'order'          => 'DESC'
            ),
        );
        $coupons = get_posts($args);
        return $coupons;
    }

    function couponUsageDetail( $coupon ){
        
        $emails = Pi_store_credit_discount::getAllEmailId( $coupon->get_id() );
        
        $usage_data = [];

        $date_format = get_option( 'date_format', 'Y-m-d' );

        if(!empty($emails)){
            foreach($emails as $email){
                    $total_credit = get_post_meta($coupon->get_id(), 'coupon_amount', true);
                    $credit_available = Pi_store_credit_discount::getUserAvailableDiscountAmount($coupon, $email);
                    $credit_spend = $total_credit - $credit_available;
                    $orders = Pi_store_credit_discount::get_orders( $coupon->get_id(), $email );
                    $creation_date = $coupon->get_date_created();

                    
                    if($creation_date !== null && $creation_date instanceof WC_DateTime){
                        $creation_date = $creation_date->date_i18n($date_format);
                    }

                    $expiry_date = $coupon->get_date_expires();
                    if($expiry_date !== null && $expiry_date instanceof WC_DateTime){
                        $expiry_date = $expiry_date->date_i18n($date_format);
                    }else{
                        $expiry_date = __('Never','store-credit-for-woocommerce');
                    }

                    $usage_data[$email] = apply_filters('psiol_scfw_report_columns_values', [
                        'creation_date' => $creation_date,
                        'coupon_code' => $coupon->get_code(), 
                        'email' => $email,
                        'total_credit' => $total_credit,
                        'credit_available' => $credit_available,
                        'credit_spend' => $credit_spend,
                        'orders' => self::order_links($orders),
                        'expiry_date' => $expiry_date,
                        'desc' => $coupon->get_description()
                    ], $coupon, $email);
            }
        }

        return $usage_data;
    }

    static function order_links($orders){
        $links = [];
        foreach($orders as $order){
            $links[] = '<a href="'.admin_url('post.php?post='.$order.'&action=edit').'" target="_blank">#'.$order.'</a>';
        }
        return implode(', ',$links);
    }

    function table_columns(){
        $columns = [
            'creation_date' => __('Creation Date','store-credit-for-woocommerce'),
            'coupon_code' => __('Coupon Code','store-credit-for-woocommerce'),
            'email' => __('Email','store-credit-for-woocommerce'),
            'total_credit' => __('Total Credit','store-credit-for-woocommerce'),
            'credit_available' => __('Credit Available','store-credit-for-woocommerce'),
            'credit_spend' => __('Credit Spend','store-credit-for-woocommerce'),
            'orders' => __('Credit used in Orders','store-credit-for-woocommerce'),
            'expiry_date' => __('Expiry Date','store-credit-for-woocommerce'),
            'desc' => __('Description','store-credit-for-woocommerce'), 
        ];
        return apply_filters('psiol_scfw_report_columns', $columns);
    }

    function table_heading(){
        $columns = $this->table_columns();
        $heading = '<thead class="text-center">';
        $heading .= '<tr>';
        foreach($columns as $key => $column){
            $heading .= '<th  class="'.esc_attr($key).'">'.$column.'</th>';
        }
        $heading .= '</tr>';
        $heading .= '</thead>';
        return $heading;
    }

    function table_row($coupon){
        $columns = $this->table_columns();
        $body = '';
        $usage_data = $this->couponUsageDetail($coupon);
        foreach($usage_data as $data){
            $body .= '<tr>';
            foreach($columns as $key => $column){
                if($key == 'coupon_code'){
                    $body .= '<td class="'.esc_attr($key).'"><a href="'.admin_url('post.php?post='.$coupon->get_id().'&action=edit').'" target="_blank">'.$data[$key].'</a></td>';
                    continue;
                }else{
                    $body .= '<td class="'.esc_attr($key).'">'.$data[$key].'</td>';
                }
            }
            $body .= '</tr>';
        }
        return $body;
    }

}

new pi_store_credit_report( $this->plugin_name );
