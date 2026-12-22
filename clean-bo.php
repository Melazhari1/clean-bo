<?php
/**
 * Plugin Name: Clean BO
 * Plugin URI: https://www.melazhari.com
 * Description: Hide/show WordPress admin menu items for administrators
 * Version: 1.0.0
 * Author: Melazhari
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: clean-bo
 */

if (!defined('ABSPATH')) {
    exit;
}

class Clean_BO {
    
    private $option_name = 'clean_bo_hidden_menus';
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_settings_page'));
        add_action('admin_menu', array($this, 'init_save_settings'), 999);
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_styles'));
        add_action('admin_enqueue_scripts', array($this, 'hide_menu_items_css'));
    }

    public function init_save_settings() {
        if (isset($_POST['clean_bo_save'])) {
            if (!current_user_can('manage_options')) {
                wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'clean-bo'));
            }
            
            check_admin_referer('clean_bo_settings');
            
            // Get all visible (checked) menus
            $visible_menus = isset($_POST['visible_menus']) ? array_map('sanitize_text_field', wp_unslash($_POST['visible_menus'])) : array();
            
            // Get all available menu slugs
            $all_menu_items = $this->get_all_menu_items();
            $all_slugs = array_column($all_menu_items, 'slug');
            
            // Calculate hidden menus (those NOT in visible list)
            $hidden_menus = array_diff($all_slugs, $visible_menus);
            update_option($this->option_name, array_values($hidden_menus));
            
            // Redirect to avoid resubmission and ensure options are fresh
            wp_safe_redirect(admin_url('admin.php?page=clean-bo-settings&settings-updated=true'));
            exit;
        }
    }
    
    public function add_settings_page() {
        add_menu_page(
            'Clean BO Settings',
            'Clean BO',
            'manage_options',
            'clean-bo-settings',
            array($this, 'render_settings_page'),
            'dashicons-visibility',
            100
        );
    }
    
    public function register_settings() {
        register_setting('clean_bo_settings', $this->option_name, array(
            'type' => 'array',
            'sanitize_callback' => array($this, 'sanitize_hidden_menus'),
            'default' => array(),
        ));
    }

    public function sanitize_hidden_menus($hidden_menus) {
        return is_array($hidden_menus) ? array_values(array_map('sanitize_text_field', $hidden_menus)) : array();
    }
    
    public function enqueue_styles($hook) {
        if ($hook !== 'toplevel_page_clean-bo-settings') {
            return;
        }
        
        wp_add_inline_style('wp-admin', '
            .clean-bo-menu-list {
                max-width: 800px;
                margin: 20px 0;
            }
            .clean-bo-menu-item {
                display: flex;
                align-items: center;
                padding: 12px;
                background: #fff;
                border: 1px solid #ddd;
                margin-bottom: 8px;
                border-radius: 4px;
            }
            .clean-bo-menu-item:hover {
                background: #f9f9f9;
            }
            .clean-bo-checkbox {
                margin-right: 12px;
            }
            .clean-bo-menu-icon {
                margin-right: 12px;
                width: 20px;
                height: 20px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .clean-bo-menu-icon img {
                max-width: 20px;
                max-height: 20px;
            }
            .clean-bo-menu-name {
                font-weight: 500;
                flex: 1;
            }
            .clean-bo-menu-slug {
                font-size: 12px;
                color: #666;
                font-family: monospace;
                background: #f0f0f0;
                padding: 2px 6px;
                border-radius: 3px;
            }
            .clean-bo-actions {
                margin: 20px 0;
            }
            .clean-bo-actions button {
                margin-right: 10px;
            }
        ');
    }
    
    public function get_all_menu_items() {
        global $menu;
        
        $menu_items = array();
        
        if (!empty($menu)) {
            foreach ($menu as $item) {
                if (!empty($item[0]) && $item[0] !== '') {
                    $menu_items[] = array(
                        'name' => wp_strip_all_tags($item[0]),
                        'slug' => $item[2],
                        'icon' => $item[6]
                    );
                }
            }
        }
        
        return $menu_items;
    }
    
    public function hide_menu_items_css() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        $hidden_menus = get_option($this->option_name, array());
        
        if (empty($hidden_menus)) {
            return;
        }

        $css = '';
        foreach ($hidden_menus as $menu_slug) {
            // Never hide the Clean BO settings page itself
            if ($menu_slug !== 'clean-bo-settings') {
                // Escape the slug for use in a CSS string
                $escaped_slug = str_replace(array('\\', '"', '<'), array('\\\\', '\\"', '\\3c '), $menu_slug);
                
                // Hide the parent li element using :has() selector
                $css .= '#adminmenu > li:has(> a[href="' . $escaped_slug . '"]) { display: none !important; }' . "\n";
                $css .= '#adminmenu > li:has(> a[href="admin.php?page=' . $escaped_slug . '"]) { display: none !important; }' . "\n";
            }
        }
        wp_add_inline_style('wp-admin', $css);
    }
    
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Only shows a message after the redirect: nothing is saved here.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (isset($_GET['settings-updated']) && $_GET['settings-updated'] === 'true') {
            echo '<div class="notice notice-success is-dismissible"><p>Settings saved successfully!</p></div>';
        }
        
        $menu_items = $this->get_all_menu_items();
        $hidden_menus = get_option($this->option_name, array());
        
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <p>Select which admin menu items to show in the sidebar. Unchecked items will be hidden. Only administrators can access this page.</p>
            
            <form method="post" action="">
                <?php wp_nonce_field('clean_bo_settings'); ?>
                
                <div class="clean-bo-actions">
                    <button type="button" class="button" onclick="cleanBOSelectAll()">Show All</button>
                    <button type="button" class="button" onclick="cleanBODeselectAll()">Hide All</button>
                </div>
                
                <div class="clean-bo-menu-list">
                    <?php foreach ($menu_items as $item): ?>
                        <?php 
                        $is_checked = !in_array($item['slug'], $hidden_menus);
                        $checkbox_id = 'menu_' . sanitize_title($item['slug']);
                        ?>
                        <div class="clean-bo-menu-item">
                            <input 
                                type="checkbox" 
                                class="clean-bo-checkbox" 
                                name="visible_menus[]" 
                                id="<?php echo esc_attr($checkbox_id); ?>"
                                value="<?php echo esc_attr($item['slug']); ?>"
                                <?php checked($is_checked); ?>
                            >
                            <label for="<?php echo esc_attr($checkbox_id); ?>" style="display: flex; align-items: center; flex: 1; cursor: pointer; margin: 0;">
                                <span class="clean-bo-menu-icon">
                                    <?php if (strpos($item['icon'], 'dashicons-') !== false): ?>
                                        <span class="dashicons <?php echo esc_attr($item['icon']); ?>"></span>
                                    <?php elseif (strpos($item['icon'], 'http') === 0): ?>
                                        <img src="<?php echo esc_url($item['icon']); ?>" alt="">
                                    <?php endif; ?>
                                </span>
                                <span class="clean-bo-menu-name"><?php echo esc_html($item['name']); ?></span>
                                <span class="clean-bo-menu-slug"><?php echo esc_html($item['slug']); ?></span>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php submit_button('Save Settings', 'primary', 'clean_bo_save'); ?>
            </form>
        </div>
        
        <script>
        function cleanBOSelectAll() {
            document.querySelectorAll('.clean-bo-checkbox').forEach(function(checkbox) {
                checkbox.checked = true;
            });
        }
        
        function cleanBODeselectAll() {
            document.querySelectorAll('.clean-bo-checkbox').forEach(function(checkbox) {
                checkbox.checked = false;
            });
        }
        </script>
        <?php
    }
}

// Initialize the plugin
new Clean_BO();