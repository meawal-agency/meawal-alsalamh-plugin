<?php
/**
 * Plugin Name: Alsalamh Custom Styles
 * Description: يضيف أنماط CSS مخصصة للموقع مع أولوية تحميل عالية لضمان الـ overwrite. يمكنك تعديل الإضافات من الإعدادات.
 * Version: 1.0.4
 * Author: Alsalamh
 * Text Domain: alsalamh-plugin
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ALSALAMH_PLUGIN_FILE', __FILE__ );
define( 'ALSALAMH_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ALSALAMH_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ALSALAMH_PLUGIN_VERSION', '1.0.4' );
define( 'ALSALAMH_PLUGIN_OPTION', 'alsalamh_plugin_custom_css' );
define( 'ALSALAMH_PLUGIN_WHATSAPP_OPTION', 'alsalamh_plugin_whatsapp_phone' );

/**
 * تحميل الملفات بعد اكتمال نواة ووردبريس لتفادي أي تعارض مع التوقيت أو دوال غير جاهزة.
 */
function alsalamh_plugin_bootstrap() {
	$dir = ALSALAMH_PLUGIN_DIR;

	$helpers = $dir . 'includes/helpers.php';
	$styles  = $dir . 'includes/styles.php';
	$admin   = $dir . 'includes/admin.php';

	if ( ! is_readable( $helpers ) || ! is_readable( $styles ) ) {
		add_action(
			'admin_notices',
			static function () {
				if ( ! current_user_can( 'activate_plugins' ) ) {
					return;
				}
				echo '<div class="notice notice-error"><p>';
				esc_html_e( 'بلجن Alsalamh: ملفات includes ناقصة أو غير قابلة للقراءة. أعد رفع المجلد كاملاً.', 'alsalamh-plugin' );
				echo '</p></div>';
			}
		);
		return;
	}

	require_once $helpers;
	require_once $styles;

	if ( is_admin() && is_readable( $admin ) ) {
		require_once $admin;
	}
}
add_action( 'plugins_loaded', 'alsalamh_plugin_bootstrap', 1 );
