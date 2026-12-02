<?php
/**
 * Plugin Name: Sugar & Sass Large Order Inquiries
 * Description: Secure large-order contact form, email notifications and a private follow-up dashboard.
 * Version: 1.2.2
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Update URI: https://github.com/justthescript/SugarAndSass
 * Text Domain: sass-inquiries
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/inc/class-sas-github-updater.php';

final class SAS_Large_Order_Inquiries {
    const CPT = 'sas_large_inquiry';
    const OPT = 'sas_inquiry_settings';
    const STATUSES = ['new'=>'New', 'contacted'=>'Contacted', 'quoted'=>'Quote Sent', 'confirmed'=>'Confirmed', 'closed'=>'Closed'];

    static function boot() {
        add_action('init', [__CLASS__, 'register_type']);
        add_shortcode('sass_large_order_form', [__CLASS__, 'render_form']);
        add_action('admin_post_nopriv_sas_submit_inquiry', [__CLASS__, 'submit']);
        add_action('admin_post_sas_submit_inquiry', [__CLASS__, 'submit']);
        add_action('save_post_'.self::CPT, [__CLASS__, 'save_status'], 10, 2);
        add_action('add_meta_boxes', [__CLASS__, 'meta_boxes']);
        add_filter('manage_'.self::CPT.'_posts_columns', [__CLASS__, 'columns']);
        add_action('manage_'.self::CPT.'_posts_custom_column', [__CLASS__, 'column_value'], 10, 2);
        add_filter('post_row_actions', [__CLASS__, 'remove_quick_actions'], 10, 2);
        add_action('wp_enqueue_scripts', [__CLASS__, 'assets']);
        add_action('admin_notices', [__CLASS__, 'notice']);
        add_action('admin_menu', [__CLASS__, 'settings_menu']);
        add_action('admin_notices', [__CLASS__, 'setup_notice']);
        add_action('admin_post_sas_inquiry_settings', [__CLASS__, 'save_settings']);
    }
    static function settings() {
        return wp_parse_args(get_option(self::OPT, []), ['notify'=>get_option('admin_email'), 'lead_days'=>0, 'ack'=>1]);
    }
    static function setup_notice() {
        if (!current_user_can('manage_options') || get_option(self::OPT, null) !== null) return;
        printf('<div class="notice notice-warning"><p><strong>Catering inquiries:</strong> new requests are being emailed to the site admin address (%s). <a href="%s">Set the notification email</a>.</p></div>', esc_html(get_option('admin_email')), esc_url(admin_url('edit.php?post_type='.self::CPT.'&page=sas-inquiry-settings')));
    }
    static function min_date() {
        $days = absint(self::settings()['lead_days']);
        return wp_date('Y-m-d', time() + $days * DAY_IN_SECONDS);
    }
    static function settings_menu() {
        add_submenu_page('edit.php?post_type='.self::CPT, 'Inquiry Settings', 'Settings', 'manage_options', 'sas-inquiry-settings', [__CLASS__, 'settings_screen']);
    }
    static function settings_screen() {
        if (!current_user_can('manage_options')) return;
        $s = self::settings(); ?>
        <div class="wrap"><h1>Large Order Inquiry Settings</h1>
        <?php if (isset($_GET['saved'])) echo '<div class="notice notice-success"><p>Settings saved.</p></div>'; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><?php wp_nonce_field('sas_inquiry_settings'); ?><input type="hidden" name="action" value="sas_inquiry_settings">
        <table class="form-table">
          <tr><th><label for="sas-notify">Notification email(s)</label></th><td><input id="sas-notify" class="regular-text" name="notify" value="<?php echo esc_attr($s['notify']); ?>"><p class="description">Comma-separated. New inquiries are emailed here.</p></td></tr>
          <tr><th><label for="sas-lead">Minimum notice (days)</label></th><td><input id="sas-lead" type="number" min="0" max="60" name="lead_days" value="<?php echo esc_attr(absint($s['lead_days'])); ?>"><p class="description">Earliest pickup date customers can request. 0 allows today.</p></td></tr>
          <tr><th>Customer confirmation</th><td><label><input type="checkbox" name="ack" value="1" <?php checked($s['ack']); ?>> Email customers a “we received your request” confirmation</label></td></tr>
        </table><?php submit_button(); ?></form></div>
    <?php }
    static function save_settings() {
        if (!current_user_can('manage_options')) wp_die('Access denied.');
        check_admin_referer('sas_inquiry_settings');
        $emails = array_filter(array_map('sanitize_email', array_map('trim', explode(',', wp_unslash($_POST['notify'] ?? '')))), 'is_email');
        update_option(self::OPT, ['notify'=>$emails ? implode(', ', $emails) : get_option('admin_email'), 'lead_days'=>min(60, absint($_POST['lead_days'] ?? 0)), 'ack'=>empty($_POST['ack']) ? 0 : 1], false);
        wp_safe_redirect(admin_url('edit.php?post_type='.self::CPT.'&page=sas-inquiry-settings&saved=1')); exit;
    }
    static function register_type() {
        register_post_type(self::CPT, [
            'labels'=>['name'=>'Large Order Inquiries', 'singular_name'=>'Large Order Inquiry', 'menu_name'=>'Large Orders',
              'all_items'=>'All Inquiries', 'edit_item'=>'View Inquiry', 'search_items'=>'Search Inquiries'],
            'public'=>false, 'publicly_queryable'=>false, 'exclude_from_search'=>true,
            'show_ui'=>true, 'show_in_menu'=>true, 'show_in_rest'=>false,
            'supports'=>['title'], 'capabilities'=>[
               'edit_post'=>'manage_options', 'read_post'=>'manage_options', 'delete_post'=>'manage_options',
               'edit_posts'=>'manage_options', 'edit_others_posts'=>'manage_options',
               'publish_posts'=>'manage_options', 'read_private_posts'=>'manage_options',
               'delete_posts'=>'manage_options', 'delete_private_posts'=>'manage_options',
               'delete_published_posts'=>'manage_options', 'delete_others_posts'=>'manage_options',
               'edit_private_posts'=>'manage_options', 'edit_published_posts'=>'manage_options',
               'create_posts'=>'do_not_allow',
            ], 'map_meta_cap'=>false,
            'menu_icon'=>'dashicons-clipboard', 'menu_position'=>26,
        ]);
    }
    static function assets() {
        if (is_page('large-orders')) {
            wp_enqueue_style('sass-inquiries', plugins_url('form.css', __FILE__), [], '1.0.0');
        }
    }
    static function render_form() {
        $state=isset($_GET['inquiry']) ? sanitize_key(wp_unslash($_GET['inquiry'])) : '';
        ob_start();
        if ($state==='received') echo '<div class="sas-form-feedback success" role="status"><strong>Thank you!</strong> Your inquiry has been received. The bakery will review your request and follow up. This is not a confirmed order.</div>';
        elseif($state==='wait') echo '<div class="sas-form-feedback error" role="alert">It looks like you just sent a request. Please wait a minute before sending another, or call the bakery.</div>';
        elseif($state==='error') echo '<div class="sas-form-feedback error" role="alert">We could not save your request. Please try again or contact the bakery by phone.</div>';
        ?>
        <form class="sas-inquiry-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
          <input type="hidden" name="action" value="sas_submit_inquiry">
          <?php wp_nonce_field('sas_public_inquiry', 'sas_nonce'); ?>
          <input type="hidden" name="sas_started" value="<?php echo esc_attr(time()); ?>">
          <div class="sas-hp" aria-hidden="true"><label for="sas_company_website">Leave this field empty</label><input id="sas_company_website" type="text" name="company_website" tabindex="-1" autocomplete="off"></div>
          <div class="sas-form-grid">
            <label>Full name <span aria-hidden="true">*</span><input name="customer_name" autocomplete="name" maxlength="120" required></label>
            <label>Email address <span aria-hidden="true">*</span><input type="email" name="customer_email" autocomplete="email" maxlength="190" required></label>
            <label>Phone number <span aria-hidden="true">*</span><input type="tel" name="customer_phone" autocomplete="tel" maxlength="35" required></label>
            <label>Requested pickup date<?php $ld=absint(self::settings()['lead_days']); if($ld) echo ' <small>('.esc_html(sprintf(_n('at least %d day notice','at least %d days notice',$ld,'sass-inquiries'),$ld)).')</small>'; ?> <input type="date" name="pickup_date" min="<?php echo esc_attr(self::min_date()); ?>"></label>
            <label>Approximate quantity <input type="number" name="quantity" min="1" max="10000" placeholder="e.g. 24"></label>
            <label>Occasion <select name="occasion"><option value="">Select one (optional)</option><option value="Office or workplace">Office or workplace</option><option value="Birthday or celebration">Birthday or celebration</option><option value="Holiday gathering">Holiday gathering</option><option value="Wedding or shower">Wedding or shower</option><option value="School or team event">School or team event</option><option value="Other">Other</option></select></label>
          </div>
          <label>What would you like to order? <span aria-hidden="true">*</span><textarea name="details" rows="5" maxlength="3000" placeholder="Tell us which treats, flavors, quantities, preferred pickup time, or other details you have in mind." required></textarea></label>
          <label class="sas-consent"><input type="checkbox" name="consent" value="1" required><span>I agree to Sugar &amp; Sass using the information I provide to respond to my inquiry and storing it in its private website inquiry records. <span aria-hidden="true">*</span></span></label>
          <p class="sas-form-note">Submitting this form does not place an order or guarantee availability or pricing. Please avoid including payment card details or sensitive medical information.</p>
          <button class="btn" type="submit">Send My Request</button>
        </form>
        <?php return ob_get_clean();
    }
    private static function redirect($state) {
        wp_safe_redirect(add_query_arg('inquiry', $state, home_url('/large-orders/')) . '#inquiry-form', 303);
        exit;
    }
    static function submit() {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') self::redirect('error');
        $nonce=isset($_POST['sas_nonce']) ? sanitize_text_field(wp_unslash($_POST['sas_nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'sas_public_inquiry')) self::redirect('error');
        if (!empty($_POST['company_website'])) self::redirect('received');
        $started=isset($_POST['sas_started'])?absint($_POST['sas_started']):0;
        if (!$started || time()-$started<2 || time()-$started>86400) self::redirect('error');
        $ip=(string)($_SERVER['REMOTE_ADDR'] ?? '');
        $key='sas_inq_'.substr(hash_hmac('sha256', $ip, wp_salt('nonce')), 0, 32);
        if (get_transient($key)) self::redirect('wait');
        $name=sanitize_text_field(wp_unslash($_POST['customer_name'] ?? ''));
        $email=sanitize_email(wp_unslash($_POST['customer_email'] ?? ''));
        $phone=sanitize_text_field(wp_unslash($_POST['customer_phone'] ?? ''));
        $details=sanitize_textarea_field(wp_unslash($_POST['details'] ?? ''));
        $date=sanitize_text_field(wp_unslash($_POST['pickup_date'] ?? ''));
        $quantity=absint($_POST['quantity'] ?? 0);
        $occasion=sanitize_text_field(wp_unslash($_POST['occasion'] ?? ''));
        if (empty($_POST['consent']) || !$name || !is_email($email) || !$phone || !$details || strlen($details)>3000 || strlen($name)>120 || strlen($phone)>35) self::redirect('error');
        if ($date && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < self::min_date() || !checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4)))) self::redirect('error');
        if ($quantity>10000) self::redirect('error');
        if (!in_array($occasion, ['','Office or workplace','Birthday or celebration','Holiday gathering','Wedding or shower','School or team event','Other'], true)) $occasion='Other';
        $post_id=wp_insert_post(['post_type'=>self::CPT, 'post_status'=>'private',
          'post_title'=>sprintf('%s - %s', $name, current_time('mysql'))], true);
        if (is_wp_error($post_id) || !$post_id) self::redirect('error');
        foreach (['name'=>$name,'email'=>$email,'phone'=>$phone,'date'=>$date,'quantity'=>$quantity,'occasion'=>$occasion,'details'=>$details,'status'=>'new'] as $field=>$value) {
            update_post_meta($post_id, '_sas_'.$field, $value);
        }
        set_transient($key, 1, 90);
        $subject='New Sugar & Sass large order inquiry #'.$post_id;
        $message="A new large-order inquiry has been submitted.\n\nName: $name\nEmail: $email\nPhone: $phone\nRequested date: $date\nApproximate quantity: $quantity\nOccasion: $occasion\n\nRequest:\n$details\n\nManage and update status: ".admin_url('post.php?post='.$post_id.'&action=edit')."\n\nThis inquiry is not a confirmed order.";
        $sent=wp_mail(self::settings()['notify'], $subject, $message, ['Content-Type: text/plain; charset=UTF-8', 'Reply-To: '. $email]);
        update_post_meta($post_id, '_sas_email_sent', $sent ? 'yes':'no');
        if (!$sent) update_option('sas_last_email_failure', $post_id, false);
        if (self::settings()['ack']) {
            // Only validated fields are echoed back, so the form can't be used to relay arbitrary text to third parties.
            $ack = "Hi there,\n\nThanks for reaching out to Sugar & Sass! We received your catering / large order request and will get back to you soon to confirm details, availability and pricing.\n\nHere's what you sent us:\nRequested date: ".($date ?: 'Not provided')."\nApproximate quantity: ".($quantity ?: 'Not provided')."\nOccasion: ".($occasion ?: 'Not provided')."\n\nPlease note this is not a confirmed order yet. If you have questions in the meantime, just reply to this email.\n\nSugar & Sass\n".home_url('/');
            $notify = array_map('trim', explode(',', self::settings()['notify']));
            wp_mail($email, 'We got your request! - Sugar & Sass', $ack, ['Content-Type: text/plain; charset=UTF-8', 'Reply-To: '.$notify[0]]);
        }
        self::redirect('received');
    }
    static function meta_boxes() {
        add_meta_box('sas-inquiry-detail', 'Inquiry Details & Follow-up', [__CLASS__, 'render_meta'], self::CPT, 'normal', 'high');
    }
    static function render_meta($post) {
        if (!current_user_can('manage_options')) return;
        $values=[];
        foreach (['name','email','phone','date','quantity','occasion','details','status','email_sent'] as $k) $values[$k]=get_post_meta($post->ID,'_sas_'.$k,true);
        echo '<table class="widefat striped"><tbody>';
        foreach(['name'=>'Customer','email'=>'Email','phone'=>'Phone','date'=>'Requested pickup','quantity'=>'Quantity','occasion'=>'Occasion','details'=>'Request','email_sent'=>'Email notification sent'] as $k=>$label) {
            echo '<tr><th scope="row" style="width:180px">'.esc_html($label).'</th><td>'.nl2br(esc_html((string)$values[$k])).'</td></tr>';
        }
        echo '</tbody></table><br>';
        wp_nonce_field('sas_status_'.$post->ID, 'sas_status_nonce');
        echo '<label for="sas_status"><strong>Follow-up status</strong></label> <select id="sas_status" name="sas_status">';
        foreach(self::STATUSES as $key=>$label) echo '<option value="'.esc_attr($key).'" '.selected($values['status'],$key,false).'>'.esc_html($label).'</option>';
        echo '</select><p class="description">Select a status and click Update in the Publish panel to save.</p>';
    }
    static function save_status($id, $post) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('manage_options')) return;
        if (!isset($_POST['sas_status'], $_POST['sas_status_nonce'])) return;
        $nonce=sanitize_text_field(wp_unslash($_POST['sas_status_nonce']));
        if (!wp_verify_nonce($nonce, 'sas_status_'.$id)) return;
        $status=sanitize_key(wp_unslash($_POST['sas_status']));
        if (isset(self::STATUSES[$status])) update_post_meta($id, '_sas_status', $status);
    }
    static function columns($columns) {
        return ['cb'=>'<input type="checkbox">','title'=>'Inquiry','customer'=>'Customer','pickup'=>'Pickup Date','status'=>'Status','notification'=>'Email','date'=>'Received'];
    }
    static function column_value($column,$id) {
        if ($column==='customer') echo esc_html(get_post_meta($id,'_sas_email',true));
        if ($column==='pickup') echo esc_html(get_post_meta($id,'_sas_date',true) ?: 'Not provided');
        if ($column==='status') { $v=get_post_meta($id,'_sas_status',true); echo esc_html(self::STATUSES[$v] ?? 'New'); }
        if ($column==='notification') echo get_post_meta($id,'_sas_email_sent',true)==='yes' ? 'Sent':'Check mail';
    }
    static function remove_quick_actions($actions, $post) {
        if ($post->post_type===self::CPT) {unset($actions['inline hide-if-no-js']); unset($actions['view']);}
        return $actions;
    }
    static function notice() {
        if (!current_user_can('manage_options')) return;
        if (get_option('sas_last_email_failure')) echo '<div class="notice notice-warning"><p><strong>Large Order Inquiries:</strong> At least one inquiry was saved but its email notification could not be sent. Review the Large Orders list and configure reliable WordPress SMTP/email delivery.</p></div>';
    }
}
SAS_Large_Order_Inquiries::boot();
