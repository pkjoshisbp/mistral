<?php
/**
 * Plugin Name: AI Chat Support - Admin Panel
 * Description: Secure companion administration dashboard for AI Chat Support.
 * Version: 0.2.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */
defined('ABSPATH') || exit;

add_action('admin_menu', function () {
    add_submenu_page('ai-chat-support', 'AI Chat Support Dashboard', 'Dashboard', 'manage_options', 'aics-partner-dashboard', 'aics_partner_render');
    // Support installation independently from the storefront widget plugin.
    if (!class_exists('AIChatSupport')) {
        add_menu_page('AI Chat Support Dashboard', 'AI Chat Support', 'manage_options', 'aics-partner-dashboard', 'aics_partner_render', 'dashicons-format-chat', 32);
    }
});

add_action('admin_init', function () {
    register_setting('aics_partner_settings', 'aics_partner_slug', ['sanitize_callback' => 'sanitize_title']);
    register_setting('aics_partner_settings', 'aics_partner_token', ['sanitize_callback' => 'sanitize_text_field']);
});

function aics_partner_get($path) {
    $slug = get_option('aics_partner_slug', '');
    $token = get_option('aics_partner_token', '');
    if (!$slug || !$token) {
        return new WP_Error('not_configured', 'Enter organization slug and API token under Connection.');
    }
    $url = 'https://ai-chat.support/api/v1/partner/' . rawurlencode($slug) . '/' . ltrim($path, '/');
    $response = wp_remote_get($url, [
        'timeout' => 15,
        'redirection' => 0,
        'headers' => ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json'],
    ]);
    if (is_wp_error($response)) return $response;
    if (wp_remote_retrieve_response_code($response) !== 200) {
        return new WP_Error('remote_failure', 'API returned HTTP ' . wp_remote_retrieve_response_code($response));
    }
    $body = json_decode(wp_remote_retrieve_body($response), true);
    return is_array($body) ? $body : new WP_Error('bad_response', 'Invalid API response.');
}


function aics_partner_write($path, $method, $payload) {
    $slug = get_option('aics_partner_slug', '');
    $token = get_option('aics_partner_token', '');
    if (!$slug || !$token) return new WP_Error('not_configured', 'Connection settings are missing.');
    $url = 'https://ai-chat.support/api/v1/partner/' . rawurlencode($slug) . '/' . ltrim($path, '/');
    $response = wp_remote_request($url, [
        'method' => $method,
        'timeout' => 25,
        'redirection' => 0,
        'headers' => ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json', 'Content-Type' => 'application/json'],
        'body' => wp_json_encode($payload),
    ]);
    if (is_wp_error($response)) return $response;
    $status = wp_remote_retrieve_response_code($response);
    if ($status < 200 || $status >= 300) return new WP_Error('remote_failure', 'API returned HTTP ' . $status);
    return json_decode(wp_remote_retrieve_body($response), true);
}

add_action('admin_post_aics_partner_mutate', function () {
    if (!current_user_can('manage_options')) wp_die('Not authorized.');
    check_admin_referer('aics_partner_mutate');
    $action = isset($_POST['aics_action']) ? sanitize_key(wp_unslash($_POST['aics_action'])) : '';
    $tab = 'overview';
    $actor = wp_get_current_user()->user_email;
    $payload = ['agent_email' => $actor];
    $result = new WP_Error('bad_action', 'Unknown action.');
    if (in_array($action, ['claim','release','reply','close'], true)) {
        $tab = 'chats';
        $id = isset($_POST['conversation_id']) ? absint($_POST['conversation_id']) : 0;
        if ($id) {
            if ($action === 'reply') $payload['message'] = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
            $result = aics_partner_write('conversations/'.$id.'/'.$action, 'POST', $payload);
        }
    } elseif ($action === 'faq_save') {
        $tab = 'faqs';
        $id = absint($_POST['faq_id'] ?? 0);
        $payload['question'] = sanitize_text_field(wp_unslash($_POST['question'] ?? ''));
        $payload['answer'] = wp_kses_post(wp_unslash($_POST['answer'] ?? ''));
        $payload['category'] = sanitize_text_field(wp_unslash($_POST['category'] ?? ''));
        $payload['keywords'] = sanitize_text_field(wp_unslash($_POST['keywords'] ?? ''));
        $result = aics_partner_write('faqs'.($id ? '/'.$id : ''), $id ? 'PUT' : 'POST', $payload);
    } elseif ($action === 'faq_delete') {
        $tab = 'faqs';
        $id = absint($_POST['faq_id'] ?? 0);
        if ($id) $result = aics_partner_write('faqs/'.$id, 'DELETE', $payload);
    } elseif ($action === 'widget_update') {
        $tab = 'widget';
        $payload['widget_position'] = sanitize_text_field(wp_unslash($_POST['widget_position'] ?? 'bottom-right'));
        $payload['primary_color'] = sanitize_hex_color(wp_unslash($_POST['primary_color'] ?? '#007bff'));
        $payload['welcome_message'] = sanitize_textarea_field(wp_unslash($_POST['welcome_message'] ?? ''));
        $payload['widget_enabled'] = !empty($_POST['widget_enabled']);
        $result = aics_partner_write('settings', 'PUT', $payload);
    }
    $redirect = add_query_arg(['page'=>'aics-partner-dashboard','aics_tab'=>$tab,
        'aics_result'=> is_wp_error($result) ? 'error' : 'success',
        'aics_notice'=>is_wp_error($result) ? $result->get_error_message() : 'Saved successfully.'], admin_url('admin.php'));
    wp_safe_redirect($redirect);
    exit;
});

function aics_partner_form_start($action, $additional = []) {
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    wp_nonce_field('aics_partner_mutate');
    echo '<input type="hidden" name="action" value="aics_partner_mutate">';
    echo '<input type="hidden" name="aics_action" value="'.esc_attr($action).'">';
    foreach ($additional as $key => $value) echo '<input type="hidden" name="'.esc_attr($key).'" value="'.esc_attr($value).'">';
}

function aics_partner_render() {
    if (!current_user_can('manage_options')) wp_die('Not authorized.');
    $tabs = ['overview'=>'Overview', 'chats'=>'Live Chats', 'faqs'=>'FAQs', 'widget'=>'Widget', 'connection'=>'Connection'];
    $tab = isset($_GET['aics_tab']) ? sanitize_key(wp_unslash($_GET['aics_tab'])) : 'overview';
    if (!isset($tabs[$tab])) $tab = 'overview';
    echo '<div class="wrap"><h1>AI Chat Support</h1><nav class="nav-tab-wrapper">';
    foreach ($tabs as $key => $label) {
        $url = add_query_arg(['page'=>'aics-partner-dashboard','aics_tab'=>$key], admin_url('admin.php'));
        echo '<a class="nav-tab '.($tab === $key ? 'nav-tab-active' : '').'" href="'.esc_url($url).'">'.esc_html($label).'</a>';
    }
    echo '</nav><div style="padding-top:20px">';
    if (isset($_GET['aics_result'], $_GET['aics_notice'])) {
        $status = sanitize_key(wp_unslash($_GET['aics_result']));
        echo '<div class="notice '.($status === 'success' ? 'notice-success' : 'notice-error').'"><p>'.esc_html(sanitize_text_field(wp_unslash($_GET['aics_notice']))).'</p></div>';
    }
    if ($tab === 'connection') {
        echo '<form method="post" action="options.php">';
        settings_fields('aics_partner_settings');
        echo '<table class="form-table"><tr><th>Organization slug</th><td><input class="regular-text" name="aics_partner_slug" value="'.esc_attr(get_option('aics_partner_slug','')).'"></td></tr>';
        echo '<tr><th>Organization API token</th><td><input class="regular-text" type="password" autocomplete="new-password" name="aics_partner_token" value="'.esc_attr(get_option('aics_partner_token','')).'"><p class="description">Stored on this WordPress server and sent only to https://ai-chat.support over HTTPS. Do not publish this token.</p></td></tr></table>';
        submit_button('Save connection');
    } else {
        $resource = ['overview'=>'overview','chats'=>'conversations','faqs'=>'faqs','widget'=>'settings'][$tab];
        $data = aics_partner_get($resource);
        if (is_wp_error($data)) {
            echo '<div class="notice notice-error"><p>'.esc_html($data->get_error_message()).'</p></div>';
        } elseif ($tab === 'overview') {
            echo '<h2>'.esc_html($data['organization']['name'] ?? 'Organization').' — Overview</h2><table class="widefat striped"><tbody>';
            foreach (['conversations'=>'Total conversations','escalated'=>'Escalated','agent_active'=>'Agent handling','ai_active'=>'AI handling','closed'=>'Closed','active_faqs'=>'Active FAQs'] as $key=>$label) {
                echo '<tr><th>'.esc_html($label).'</th><td>'.esc_html((string)($data[$key] ?? 0)).'</td></tr>';
            }
            echo '</tbody></table>';
        } elseif ($tab === 'chats') {
            echo '<h2>Recent conversations</h2><table class="widefat striped"><thead><tr><th>Visitor</th><th>Status</th><th>Last activity</th><th>Actions</th></tr></thead><tbody>';
            foreach (($data['data'] ?? []) as $chat) {
                echo '<tr><td>'.esc_html($chat['visitor_name'] ?: ($chat['visitor_email'] ?: 'Visitor')).'</td><td>'.esc_html($chat['agent_status'] ?? '').'</td><td>'.esc_html($chat['last_activity_at'] ?? '').'</td><td>';
                foreach (['claim'=>'Take ownership','release'=>'Return to AI','close'=>'Close'] as $action=>$label) {
                    aics_partner_form_start($action, ['conversation_id'=>$chat['id']]);
                    echo '<button type="submit" class="button button-small">'.esc_html($label).'</button></form> ';
                }
                $messageUrl = add_query_arg(['page'=>'aics-partner-dashboard','aics_tab'=>'chats','conversation_id'=>(int)$chat['id']], admin_url('admin.php'));
                echo '<p><a href="'.esc_url($messageUrl).'">View messages</a></p>';
                aics_partner_form_start('reply', ['conversation_id'=>$chat['id']]);
                echo '<input name="message" placeholder="Reply to visitor" required style="width:220px"> <button type="submit" class="button button-primary">Send</button></form></td></tr>';
            }
            echo '</tbody></table>';
            if (!empty($_GET['conversation_id'])) {
                $id = absint($_GET['conversation_id']);
                $history = aics_partner_get('conversations/'.$id.'/messages');
                echo '<h3>Conversation messages</h3>';
                if (is_wp_error($history)) {
                    echo '<p>'.esc_html($history->get_error_message()).'</p>';
                } else {
                    foreach (($history['messages'] ?? []) as $message) {
                        echo '<p><strong>'.esc_html($message['sender_name'] ?: $message['sender_type']).': </strong>'.esc_html($message['message'] ?? '').'</p>';
                    }
                }
            }
            echo '<p>Actions require a WordPress administrator whose email is registered as staff for this organization in AI Chat Support.</p>';
        } elseif ($tab === 'faqs') {
            echo '<h2>FAQs</h2><table class="widefat striped"><thead><tr><th>Question</th><th>Category</th><th>Active</th><th>Manage</th></tr></thead><tbody>';
            foreach (($data['data'] ?? []) as $faq) {
                echo '<tr><td>'.esc_html($faq['question'] ?? '').'</td><td>'.esc_html($faq['category'] ?? '').'</td><td>'.(!empty($faq['is_active']) ? 'Yes' : 'No').'</td><td>';
                echo '<details><summary>Edit</summary>';
                aics_partner_form_start('faq_save', ['faq_id'=>$faq['id']]);
                echo '<p><input name="question" required class="regular-text" value="'.esc_attr($faq['question'] ?? '').'"></p>';
                echo '<p><textarea name="answer" required rows="4" cols="55">'.esc_textarea($faq['answer'] ?? '').'</textarea></p>';
                echo '<p><input name="category" value="'.esc_attr($faq['category'] ?? '').'" placeholder="Category"></p>';
                echo '<p><input name="keywords" value="'.esc_attr($faq['keywords'] ?? '').'" placeholder="Keywords"></p>';
                echo '<button type="submit" class="button button-primary">Save FAQ</button></form></details>';
                aics_partner_form_start('faq_delete', ['faq_id'=>$faq['id']]);
                echo '<button type="submit" class="button button-link-delete" onclick="return window.confirm(&quot;Delete this FAQ?&quot;)">Delete</button></form></td></tr>';
            }
            echo '</tbody></table><h3>Add FAQ</h3>';
            aics_partner_form_start('faq_save');
            echo '<p><input class="regular-text" name="question" required placeholder="Question"></p>';
            echo '<p><textarea name="answer" rows="4" cols="70" required placeholder="Answer"></textarea></p>';
            echo '<p><input name="category" placeholder="Category"> <input name="keywords" placeholder="Keywords, comma separated"></p>';
            submit_button('Add FAQ', 'primary', 'submit', false);
            echo '</form>';
        } else {
            echo '<h2>Current widget settings</h2><table class="widefat striped"><tbody>';
            foreach (['organization','widget_position','primary_color','welcome_message','widget_enabled'] as $key) {
                echo '<tr><th>'.esc_html(ucwords(str_replace('_',' ',$key))).'</th><td>'.esc_html(is_bool($data[$key] ?? null) ? ($data[$key] ? 'Yes' : 'No') : (string)($data[$key] ?? '')).'</td></tr>';
            }
            echo '</tbody></table><h3>Update widget settings</h3>';
            aics_partner_form_start('widget_update');
            echo '<p><label>Position <select name="widget_position">';
            foreach (['bottom-right','bottom-left','top-right','top-left'] as $position) {
                echo '<option value="'.esc_attr($position).'" '.selected($data['widget_position'] ?? '', $position, false).'>'.esc_html($position).'</option>';
            }
            echo '</select></label></p>';
            echo '<p><label>Primary color <input type="text" name="primary_color" value="'.esc_attr($data['primary_color'] ?? '#007bff').'"></label></p>';
            echo '<p><label>Welcome message <input class="regular-text" name="welcome_message" value="'.esc_attr($data['welcome_message'] ?? '').'"></label></p>';
            echo '<p><label><input type="checkbox" name="widget_enabled" value="1" '.checked(!empty($data['widget_enabled']), true, false).'> Widget enabled</label></p>';
            submit_button('Update widget', 'primary', 'submit', false);
            echo '</form>';
        }
    }
    echo '</div></div>';
}
