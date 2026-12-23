<?php
/**
 * Plugin Name:       Clean BO
 * Plugin URI:        https://github.com/Melazhari1/clean-bo
 * Description:       Choose which items of the admin menu administrators see, without changing roles or permissions.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Mohamed Elazhari
 * Author URI:        https://melazhari.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       clean-bo
 *
 * @package Clean_BO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLEAN_BO_VERSION', '1.1.0' );

/**
 * Hides admin menu items for administrators.
 */
class Clean_BO {

	const OPTION     = 'clean_bo_hidden_menus';
	const PAGE       = 'clean-bo-settings';
	const NONCE      = 'clean_bo_settings';
	const CAPABILITY = 'manage_options';

	/**
	 * Hook suffix of the settings page.
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	/**
	 * Register the hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		// Runs last, so that items added late by other plugins are included.
		add_action( 'admin_menu', array( $this, 'mark_hidden_items' ), PHP_INT_MAX );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_action_link' ) );
	}

	/**
	 * Add the settings page to the admin menu.
	 */
	public function add_settings_page() {
		$this->hook_suffix = (string) add_menu_page(
			__( 'Clean BO Settings', 'clean-bo' ),
			__( 'Clean BO', 'clean-bo' ),
			self::CAPABILITY,
			self::PAGE,
			array( $this, 'render_settings_page' ),
			'dashicons-visibility',
			100
		);

		if ( $this->hook_suffix ) {
			add_action( 'load-' . $this->hook_suffix, array( $this, 'save_settings' ) );
		}
	}

	/**
	 * Register the option and its sanitization.
	 */
	public function register_settings() {
		register_setting(
			self::NONCE,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_hidden_menus' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Sanitize the list of hidden menu slugs.
	 *
	 * @param mixed $hidden_menus Raw value.
	 * @return string[]
	 */
	public function sanitize_hidden_menus( $hidden_menus ) {
		if ( ! is_array( $hidden_menus ) ) {
			return array();
		}
		return array_values( array_unique( array_map( 'sanitize_text_field', $hidden_menus ) ) );
	}

	/**
	 * Get the hidden menu slugs.
	 *
	 * @return string[]
	 */
	private function get_hidden_menus() {
		$hidden_menus = get_option( self::OPTION, array() );
		return is_array( $hidden_menus ) ? $hidden_menus : array();
	}

	/**
	 * Save the form of the settings page.
	 */
	public function save_settings() {
		if ( ! isset( $_POST['clean_bo_save'] ) ) {
			return;
		}

		check_admin_referer( self::NONCE );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'clean-bo' ) );
		}

		$visible = isset( $_POST['visible_menus'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['visible_menus'] ) ) : array();
		$listed  = array_map( 'sanitize_text_field', array_column( $this->get_menu_items(), 'slug' ) );

		// Keep the choice for items that are absent now, such as those of a deactivated plugin.
		$absent = array_diff( $this->get_hidden_menus(), $listed );

		update_option( self::OPTION, array_merge( array_diff( $listed, $visible ), $absent ) );

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&settings-updated=true' ) );
		exit;
	}

	/**
	 * Add a CSS class to the hidden menu items. The pages themselves stay reachable.
	 */
	public function mark_hidden_items() {
		global $menu;

		$hidden_menus = $this->get_hidden_menus();

		if ( ! $hidden_menus || ! is_array( $menu ) || ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		foreach ( $menu as $position => $item ) {
			if ( empty( $item[2] ) || self::PAGE === $item[2] ) {
				continue;
			}
			if ( in_array( sanitize_text_field( $item[2] ), $hidden_menus, true ) ) {
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Adding a class is the supported way to style one item.
				$menu[ $position ][4] = ( isset( $item[4] ) ? $item[4] : '' ) . ' clean-bo-hidden';
			}
		}
	}

	/**
	 * Load the styles and scripts.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( current_user_can( self::CAPABILITY ) && $this->get_hidden_menus() ) {
			wp_add_inline_style( 'common', '#adminmenu > li.clean-bo-hidden { display: none !important; }' );
		}

		if ( $hook_suffix !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'clean-bo-admin', plugins_url( 'assets/css/admin.css', __FILE__ ), array(), CLEAN_BO_VERSION );
		wp_enqueue_script( 'clean-bo-admin', plugins_url( 'assets/js/admin.js', __FILE__ ), array(), CLEAN_BO_VERSION, true );
	}

	/**
	 * Add a Settings link in the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function add_action_link( $links ) {
		$link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ),
			esc_html__( 'Settings', 'clean-bo' )
		);
		array_unshift( $links, $link );
		return $links;
	}

	/**
	 * Get the top-level menu items, without separators and without this plugin's own page.
	 *
	 * @return array[]
	 */
	private function get_menu_items() {
		global $menu;

		$items = array();

		foreach ( (array) $menu as $item ) {
			if ( empty( $item[0] ) || empty( $item[2] ) || self::PAGE === $item[2] ) {
				continue;
			}

			// The title can end with a counter, such as "Comments <span>3</span>".
			$name = trim( wp_strip_all_tags( preg_replace( '/<span.*$/s', '', $item[0] ) ) );

			$items[] = array(
				'name' => '' !== $name ? $name : wp_strip_all_tags( $item[0] ),
				'slug' => $item[2],
				'icon' => isset( $item[6] ) ? (string) $item[6] : '',
			);
		}

		return $items;
	}

	/**
	 * Print the icon of a menu item.
	 *
	 * @param string $icon Dashicon class, image address or data URI.
	 */
	private function render_icon( $icon ) {
		if ( preg_match( '#^https?://#', $icon ) ) {
			printf( '<img src="%s" alt="">', esc_url( $icon ) );
			return;
		}
		$class = 0 === strpos( $icon, 'dashicons-' ) ? $icon : 'dashicons-admin-generic';
		printf( '<span class="dashicons %s" aria-hidden="true"></span>', esc_attr( $class ) );
	}

	/**
	 * Print the settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$items        = $this->get_menu_items();
		$hidden_menus = $this->get_hidden_menus();
		?>
		<div class="wrap clean-bo">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<hr class="wp-header-end">

			<?php // Only shows a message after the redirect: nothing is saved here. ?>
			<?php if ( isset( $_GET['settings-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'clean-bo' ); ?></p></div>
			<?php endif; ?>

			<p class="clean-bo-intro">
				<?php esc_html_e( 'Turn off the menu items you do not need. The change applies to all administrators. Hidden pages still open by their address.', 'clean-bo' ); ?>
			</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ); ?>">
				<?php wp_nonce_field( self::NONCE ); ?>

				<div class="clean-bo-toolbar">
					<label class="screen-reader-text" for="clean-bo-search"><?php esc_html_e( 'Search menu items', 'clean-bo' ); ?></label>
					<input type="search" id="clean-bo-search" placeholder="<?php esc_attr_e( 'Search menu items', 'clean-bo' ); ?>">
					<span class="clean-bo-count" aria-live="polite">
						<?php
						printf(
							/* translators: 1: number of visible items, 2: total number of items. */
							esc_html__( '%1$s of %2$s visible', 'clean-bo' ),
							'<strong id="clean-bo-visible">' . esc_html( (string) count( $items ) ) . '</strong>',
							esc_html( (string) count( $items ) )
						);
						?>
					</span>
					<button type="button" class="button" data-clean-bo-set="1"><?php esc_html_e( 'Show all', 'clean-bo' ); ?></button>
					<button type="button" class="button" data-clean-bo-set="0"><?php esc_html_e( 'Hide all', 'clean-bo' ); ?></button>
				</div>

				<ul class="clean-bo-list">
					<?php foreach ( $items as $item ) : ?>
						<li class="clean-bo-item">
							<label>
								<span class="clean-bo-icon"><?php $this->render_icon( $item['icon'] ); ?></span>
								<span class="clean-bo-name"><?php echo esc_html( $item['name'] ); ?></span>
								<code class="clean-bo-slug"><?php echo esc_html( $item['slug'] ); ?></code>
								<input
									type="checkbox"
									role="switch"
									class="clean-bo-switch"
									name="visible_menus[]"
									value="<?php echo esc_attr( $item['slug'] ); ?>"
									<?php checked( ! in_array( sanitize_text_field( $item['slug'] ), $hidden_menus, true ) ); ?>
								>
							</label>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="clean-bo-empty" hidden><?php esc_html_e( 'No menu item matches your search.', 'clean-bo' ); ?></p>

				<p class="clean-bo-note"><?php esc_html_e( 'Clean BO itself always stays in the menu, so you can come back here.', 'clean-bo' ); ?></p>

				<?php submit_button( __( 'Save changes', 'clean-bo' ), 'primary', 'clean_bo_save' ); ?>
			</form>

			<p class="clean-bo-credit">
				<?php
				printf(
					/* translators: %s: link to the author's website. */
					esc_html__( 'Clean BO is made by %s.', 'clean-bo' ),
					'<a href="https://melazhari.com" target="_blank" rel="noopener">Mohamed Elazhari</a>'
				);
				?>
			</p>
		</div>
		<?php
	}
}

if ( is_admin() ) {
	new Clean_BO();
}
