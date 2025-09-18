<?php
if (!defined('ABSPATH')) {
    exit;
}

class JRVT_User_Actions {

    public function __construct() {
        add_action('admin_menu', [$this, 'add_merge_page']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_filter('user_row_actions', [$this, 'add_user_row_actions'], 10, 2);
        add_action('admin_post_jrvt_merge_users', [$this, 'handle_merge_action']);
        add_action('admin_notices', [$this, 'show_admin_notices']);

        add_action('wp_ajax_jrvt_get_user_details', [$this, 'ajax_get_user_details']);
        add_action('wp_ajax_jrvt_user_search', [$this, 'ajax_jrvt_user_search']);
    }

 /**
     * Add "Copy Reset Link" and "Merge User" to the user row actions.
     */
    public function add_user_row_actions($actions, $user) {
        if (current_user_can('edit_users') && get_current_user_id() != $user->ID) {
            $reset_key = get_password_reset_key($user);
            $reset_url = network_site_url("wp-login.php?action=rp&key=$reset_key&login=" . rawurlencode($user->user_login), 'login');

            $actions['copy_reset_link'] = '<a href="#" class="jrvt-copy-reset-link" data-reset-link="' . esc_attr($reset_url) . '">' . esc_html__('Copy Reset Link', 'jrvt-user-management') . '</a>';
            
            $merge_url = add_query_arg(['page' => 'jrvt-merge-users', 'source_user_id' => $user->ID], admin_url('users.php'));
            $actions['merge_user'] = '<a href="' . esc_url($merge_url) . '">' . esc_html__('Merge User', 'jrvt-user-management') . '</a>';
        }
        return $actions;
    }

    /**
     * Enqueue JS and CSS.
     */
    public function enqueue_scripts($hook) {
        if ('users.php' !== $hook && 'users_page_jrvt-merge-users' !== $hook) {
            return;
        }
        
        if ('users_page_jrvt-merge-users' === $hook) {
            $dependencies = ['jquery', 'jquery-ui-autocomplete'];
            
            wp_enqueue_script('jrvt-admin-js', JRVT_USER_MANAGEMENT_PLUGIN_URL . 'admin/js/admin-scripts.js', $dependencies, JRVT_USER_MANAGEMENT_VERSION, true);
            
            wp_enqueue_style('wp-admin'); 

            wp_enqueue_style('jrvt-admin-css', JRVT_USER_MANAGEMENT_PLUGIN_URL . 'admin/css/admin-styles.css', [], JRVT_USER_MANAGEMENT_VERSION);
            
            wp_localize_script('jrvt-admin-js', 'jrvt_merge_vars', [
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('jrvt_get_user_details_nonce'),
                'search_nonce' => wp_create_nonce('jrvt_user_search_nonce')
            ]);
        } else {
             wp_enqueue_script('jrvt-admin-js', JRVT_USER_MANAGEMENT_PLUGIN_URL . 'admin/js/admin-scripts.js', ['jquery'], JRVT_USER_MANAGEMENT_VERSION, true);
        }
    }

    /**
     * AJAX function to handle custom user search.
     */
    public function ajax_jrvt_user_search() {
        check_ajax_referer('jrvt_user_search_nonce', 'nonce');

        if (!current_user_can('list_users')) {
            wp_send_json_error(null, 403);
        }

        $term = isset($_REQUEST['term']) ? sanitize_text_field(wp_unslash($_REQUEST['term'])) : '';
        $results = [];

        if (strlen($term) > 0) {
            $user_query = new WP_User_Query([
                'search'         => '*' . esc_attr($term) . '*',
                'search_columns' => ['user_login', 'user_email', 'user_nicename', 'display_name'],
                'number'         => 10,
            ]);
            
            $users = $user_query->get_results();
            
            if (!empty($users)) {
                foreach ($users as $user) {
                    $results[] = [
                        'label' => sprintf(
                            esc_html__('%1$s (%2$s)', 'jrvt-user-management'),
                            $user->display_name,
                            $user->user_login
                        ),
                        'value' => $user->user_login,
                    ];
                }
            }
        }
        
        wp_send_json($results);
    }

    /**
     * Add the hidden admin page for merging users.
     */
    public function add_merge_page() {
        add_users_page(
            __('Merge Users', 'jrvt-user-management'),
            __('Merge Users', 'jrvt-user-management'),
            'manage_options',
            'jrvt-merge-users',
            [$this, 'render_merge_page']
        );
    }

    /**
     * Render the UI for the merge page.
     */
    public function render_merge_page() {
        include_once JRVT_USER_MANAGEMENT_PLUGIN_DIR . 'admin/views/merge-users-page.php';
    }
    
    /**
     * AJAX handler to fetch target user details for comparison.
     */
    public function ajax_get_user_details() {
        check_ajax_referer('jrvt_get_user_details_nonce', 'nonce');

        if (!current_user_can('list_users')) {
            wp_send_json_error(['message' => 'Permission denied.'], 403);
        }

        $search_term = isset($_POST['search_term']) ? sanitize_text_field(wp_unslash($_POST['search_term'])) : '';
        
        $user = get_user_by('login', $search_term);
        if (!$user && is_email($search_term)) {
            $user = get_user_by('email', $search_term);
        }

        if (!$user) {
            wp_send_json_error(['message' => 'User not found.'], 404);
        }

        ob_start();
        include JRVT_USER_MANAGEMENT_PLUGIN_DIR . 'admin/views/user-details-partial.php';
        $html = ob_get_clean();

        wp_send_json_success(['html' => $html, 'userId' => $user->ID, 'userLogin' => $user->user_login]);
    }

    /**
     * Handle the user merge form submission.
     */
    public function handle_merge_action() {
        if (!isset($_POST['jrvt_merge_nonce']) || !wp_verify_nonce($_POST['jrvt_merge_nonce'], 'jrvt_merge_users_action')) {
            wp_die(__('Security check failed.', 'jrvt-user-management'));
        }

        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to merge users.', 'jrvt-user-management'));
        }

        $source_user_id = isset($_POST['source_user_id']) ? absint($_POST['source_user_id']) : 0;
        $target_user_id = isset($_POST['target_user_id']) ? absint($_POST['target_user_id']) : 0;
        $promote_role = isset($_POST['promote_role']);
        
        $source_user = get_userdata($source_user_id);
        $target_user = get_userdata($target_user_id);

        if (!$source_user || !$target_user || $source_user_id === $target_user_id) {
            wp_redirect(admin_url('users.php?page=jrvt-merge-users&source_user_id=' . $source_user_id . '&jrvt_notice=error_invalid_users'));
            exit;
        }

        global $wpdb;

        do_action('jrvt_before_user_merge', $source_user_id, $target_user_id);
        
        $wpdb->update($wpdb->posts, ['post_author' => $target_user_id], ['post_author' => $source_user_id]);
        $wpdb->update($wpdb->comments, ['user_id' => $target_user_id], ['user_id' => $source_user_id]);

        if (class_exists('WooCommerce')) {
            $orders = wc_get_orders(['customer_id' => $source_user_id, 'limit' => -1]);
            foreach ($orders as $order) {
                $order->set_customer_id($target_user_id);
                $order->save();
            }
        }
        
        $source_meta = get_user_meta($source_user_id);
        foreach ($source_meta as $key => $values) {
            if (strpos($key, 'wp_') === 0 || metadata_exists('user', $target_user_id, $key)) {
                continue;
            }
            foreach ($values as $value) {
                add_user_meta($target_user_id, $key, $value);
            }
        }
        
        if ($promote_role) {
            $source_roles = $source_user->roles;
            $target_roles = $target_user->roles;
            if (!empty($source_roles) && !in_array($source_roles[0], $target_roles)) {
                 $target_user->add_role($source_roles[0]);
            }
        }

        do_action('jrvt_after_data_reassigned', $source_user_id, $target_user_id);

        require_once(ABSPATH . 'wp-admin/includes/user.php');
        wp_delete_user($source_user_id, null);

        do_action('jrvt_after_user_deleted', $source_user_id, $target_user_id);

        wp_redirect(admin_url('users.php?jrvt_notice=merge_success'));
        exit;
    }
    
    /**
     * Show admin notices for feedback.
     */
    public function show_admin_notices() {
        if (isset($_GET['jrvt_notice'])) {
            $notice = sanitize_key($_GET['jrvt_notice']);
            $class = 'notice notice-success is-dismissible';
            $message = '';

            if ($notice === 'merge_success') {
                $message = __('Users merged successfully.', 'jrvt-user-management');
            } elseif ($notice === 'error_invalid_users') {
                $message = __('Error: Invalid source or target user. You cannot merge a user into themselves.', 'jrvt-user-management');
                $class = 'notice notice-error is-dismissible';
            }
            
            if ($message) {
                printf('<div class="%1$s"><p>%2$s</p></div>', esc_attr($class), esc_html($message));
            }
        }
    }
}