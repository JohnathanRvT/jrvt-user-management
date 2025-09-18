<div class="wrap">
    <h1><?php esc_html_e('Merge Users', 'jrvt-user-management'); ?></h1>
    <?php
    $source_user_id = isset($_GET['source_user_id']) ? absint($_GET['source_user_id']) : 0;
    $source_user = get_userdata($source_user_id);

    if (!$source_user) {
        echo '<p>' . sprintf(
            wp_kses(
                __('Invalid source user selected. Please go back to the <a href="%s">Users list</a> and try again.', 'jrvt-user-management'),
                ['a' => ['href' => []]]
            ),
            esc_url(admin_url('users.php'))
        ) . '</p>';
        return;
    }
    ?>

    <p><?php esc_html_e('You are about to merge one user account into another. This action will reassign all posts, comments, user meta, and WooCommerce orders from the "Source User" to the "Target User".', 'jrvt-user-management'); ?></p>
    <p><strong><?php esc_html_e('This action cannot be undone. The source user account will be permanently deleted.', 'jrvt-user-management'); ?></strong></p>

    <form id="jrvt-merge-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="jrvt_merge_users">
        <input type="hidden" name="source_user_id" value="<?php echo esc_attr($source_user_id); ?>">
        <input type="hidden" name="target_user_id" id="target_user_id" value="0">
        <?php wp_nonce_field('jrvt_merge_users_action', 'jrvt_merge_nonce'); ?>

        <div class="jrvt-merge-container">
            <div class="jrvt-user-panel source-panel">
                <h2><?php esc_html_e('Source User (will be deleted)', 'jrvt-user-management'); ?></h2>
                <div id="jrvt-source-user-info" data-user-login="<?php echo esc_attr($source_user->user_login); ?>">
                    <?php 
                    // CORRECTED LINE: Define $user BEFORE including the partial.
                    $user = $source_user; 
                    include 'user-details-partial.php'; 
                    ?>
                </div>
            </div>

            <div class="jrvt-user-panel target-panel">
                 <h2><?php esc_html_e('Target User (will be kept)', 'jrvt-user-management'); ?></h2>
                 <p class="description"><?php esc_html_e('Search for the user account you want to merge into.', 'jrvt-user-management'); ?></p>
                 <input type="text" name="target_user_login" id="target_user_login" class="regular-text" value="" placeholder="<?php esc_attr_e('Search by username or email', 'jrvt-user-management'); ?>" autocomplete="off">
                 <div id="jrvt-target-user-details" class="jrvt-details-container">
                    <!-- Target user details will be loaded here via AJAX -->
                 </div>
            </div>
        </div>

        <table class="form-table">
            <tbody>
                 <tr>
                    <th scope="row"><?php esc_html_e('Merge Options', 'jrvt-user-management'); ?></th>
                    <td>
                        <fieldset>
                            <label for="promote_role">
                                <input name="promote_role" type="checkbox" id="promote_role" value="1">
                                <?php esc_html_e('Promote target user\'s role if the source user has a higher role.', 'jrvt-user-management'); ?>
                            </label>
                        </fieldset>
                    </td>
                </tr>
            </tbody>
        </table>

        <?php submit_button(__('Merge Users', 'jrvt-user-management'), 'primary', 'submit', true, ['id' => 'jrvt-merge-submit-button']); ?>
    </form>
</div>

<!-- Confirmation Modal -->
<div id="jrvt-merge-confirmation-modal" class="jrvt-modal" style="display:none;">
    <div class="jrvt-modal-content">
        <span class="jrvt-modal-close">&times;</span>
        <h2><?php esc_html_e('Are you sure?', 'jrvt-user-management'); ?></h2>
        <p><?php esc_html_e('You are about to permanently merge the user:', 'jrvt-user-management'); ?></p>
        <p><strong><span id="jrvt-confirm-source-user"></span></strong></p>
        <p><?php esc_html_e('into the user:', 'jrvt-user-management'); ?></p>
        <p><strong><span id="jrvt-confirm-target-user"></span></strong></p>
        <p class="warning"><strong><?php esc_html_e('This action cannot be undone.', 'jrvt-user-management'); ?></strong></p>
        <button id="jrvt-final-merge-button" class="button button-primary"><?php esc_html_e('Confirm Merge', 'jrvt-user-management'); ?></button>
        <button type="button" class="button jrvt-modal-close"><?php esc_html_e('Cancel', 'jrvt-user-management'); ?></button>
    </div>
</div>