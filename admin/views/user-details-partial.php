<?php
/**
 * Partial for displaying user details.
 * Expects a $user object to be in scope.
 */
if (!defined('ABSPATH') || !isset($user) || !$user) {
    return;
}
?>
<ul>
    <li><strong><?php esc_html_e('ID:', 'jrvt-user-management'); ?></strong> <?php echo esc_html($user->ID); ?></li>
    <li><strong><?php esc_html_e('Username:', 'jrvt-user-management'); ?></strong> <?php echo esc_html($user->user_login); ?></li>
    <li><strong><?php esc_html_e('Email:', 'jrvt-user-management'); ?></strong> <?php echo esc_html($user->user_email); ?></li>
    <li><strong><?php esc_html_e('Role:', 'jrvt-user-management'); ?></strong> <?php echo esc_html(implode(', ', array_map('ucfirst', $user->roles))); ?></li>
    <li><strong><?php esc_html_e('Posts:', 'jrvt-user-management'); ?></strong> <?php echo esc_html(count_user_posts($user->ID)); ?></li>
    <?php if (class_exists('WooCommerce')) : ?>
        <li><strong><?php esc_html_e('WooCommerce Orders:', 'jrvt-user-management'); ?></strong> <?php echo esc_html(count(wc_get_orders(['customer_id' => $user->ID]))); ?></li>
    <?php endif; ?>
</ul>