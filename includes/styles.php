<?php
/**
 * تحميل ودمج أنماط الواجهة الأمامية.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * هل نحمّل ملف خط Inter (صفحات إنجليزية فقط لتوفير الطلبات على العربي).
 */
function alsalamh_plugin_should_load_inter_font() {
	if ( is_admin() ) {
		$load = false;
	} elseif ( function_exists( 'trp_get_current_language' ) ) {
		$lang = trp_get_current_language();
		$load = is_string( $lang ) && '' !== $lang && 0 === stripos( $lang, 'en' );
	} elseif ( function_exists( 'pll_current_language' ) && function_exists( 'pll_default_language' ) ) {
		$slug = pll_current_language( 'slug' );
		$load = is_string( $slug ) && 'en' === $slug;
	} else {
		$locale = get_locale();
		$load   = is_string( $locale ) && 0 === stripos( $locale, 'en' );
	}

	// احتياط لمسارات مثل /en/ لو لم تُعرَف اللغة بعد.
	if ( ! $load && isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ) {
		$uri = wp_unslash( $_SERVER['REQUEST_URI'] );
		if ( is_string( $uri ) && preg_match( '#/(en)(/|$|\?)#i', $uri ) ) {
			$load = true;
		}
	}

	return (bool) apply_filters( 'alsalamh_plugin_load_inter_font', $load );
}

/**
 * Preconnect لتسريع جلب الخط من Google.
 */
function alsalamh_plugin_font_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' !== $relation_type || ! alsalamh_plugin_should_load_inter_font() ) {
		return $urls;
	}

	$urls[] = 'https://fonts.googleapis.com';
	$urls[] = array(
		'href'        => 'https://fonts.gstatic.com',
		'crossorigin' => 'anonymous',
	);

	return $urls;
}
add_filter( 'wp_resource_hints', 'alsalamh_plugin_font_resource_hints', 10, 2 );

/**
 * محتوى ملف الأنماط الافتراضية.
 */
function alsalamh_plugin_get_default_css() {
	$path = ALSALAMH_PLUGIN_DIR . 'assets/css/default.css';

	return function_exists( 'alsalamh_plugin_read_local_file' )
		? alsalamh_plugin_read_local_file( $path )
		: '';
}

/**
 * دمج CSS الافتراضي مع ما يُدخل من الإعدادات (الإضافات تُطبّق بعد الافتراضي).
 */
function alsalamh_plugin_get_combined_css() {
	$default = alsalamh_plugin_get_default_css();
	$extra   = get_option( ALSALAMH_PLUGIN_OPTION, '' );
	$extra   = is_string( $extra ) ? $extra : '';

	return $default . "\n\n/* --- إضافات من لوحة الإعدادات --- */\n" . $extra;
}

/**
 * تحميل خط Inter (ملفات @font-face) — بدونها يظهر الاسم في CSS لكن الشكل يبقى خط احتياطي.
 */
function alsalamh_plugin_enqueue_inter_font( $deps ) {
	if ( ! alsalamh_plugin_should_load_inter_font() ) {
		return $deps;
	}

	$font_handle = 'alsalamh-inter-font';
	$font_url    = 'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap';

	wp_enqueue_style(
		$font_handle,
		esc_url_raw( $font_url ),
		array(),
		null
	);

	$deps[] = $font_handle;

	return $deps;
}

/**
 * تحميل الأنماط في آخر مرحلة ممكنة من wp_enqueue_scripts لزيادة فرض الـ overwrite.
 */
function alsalamh_plugin_enqueue_styles() {
	$css = alsalamh_plugin_get_combined_css();

	if ( '' === trim( $css ) ) {
		return;
	}

	$deps   = array();
	$deps   = alsalamh_plugin_enqueue_inter_font( $deps );
	$handle = 'alsalamh-custom-overrides';

	wp_register_style( $handle, false, $deps, ALSALAMH_PLUGIN_VERSION );
	wp_enqueue_style( $handle );
	wp_add_inline_style( $handle, $css );
}
add_action( 'wp_enqueue_scripts', 'alsalamh_plugin_enqueue_styles', PHP_INT_MAX );

/**
 * رابط فتح محادثة واتساب (رقم دولي بدون + أو أصفار زائدة).
 *
 * @return string
 */
function alsalamh_plugin_whatsapp_float_default_phone() {
	return '966599914496';
}

/**
 * أرقام رقم واتساب المستخدم في الرابط (بعد قراءة الإعدادات).
 *
 * @return string
 */
function alsalamh_plugin_whatsapp_float_phone_digits() {
	$default = alsalamh_plugin_whatsapp_float_default_phone();
	$phone   = $default;

	if ( defined( 'ALSALAMH_PLUGIN_WHATSAPP_OPTION' ) ) {
		$saved = get_option( ALSALAMH_PLUGIN_WHATSAPP_OPTION, '' );
		$saved = is_string( $saved ) ? preg_replace( '/\D+/', '', $saved ) : '';
		if ( '' !== $saved ) {
			$phone = $saved;
		}
	}

	$phone = apply_filters( 'alsalamh_plugin_whatsapp_float_phone', $phone );
	$phone = is_string( $phone ) ? preg_replace( '/\D+/', '', $phone ) : '';
	if ( '' === $phone ) {
		$phone = $default;
	}

	return $phone;
}

/**
 * @return string
 */
function alsalamh_plugin_whatsapp_float_wa_url() {
	return 'https://wa.me/' . alsalamh_plugin_whatsapp_float_phone_digits();
}

/**
 * زر واتساب ثابت أسفل يمين الموقع (واجهة أمامية فقط).
 */
function alsalamh_plugin_render_whatsapp_float() {
	if ( is_admin() ) {
		return;
	}

	$url = alsalamh_plugin_whatsapp_float_wa_url();
	$url = esc_url( $url, array( 'https' ) );

	$label = __( 'تواصل عبر واتساب', 'alsalamh-plugin' );
	?>
	<a class="alsalamh-wa-float" href="<?php echo $url; ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $label ); ?>">
		<span class="alsalamh-wa-float__sr-only"><?php echo esc_html( $label ); ?></span>
		<svg class="alsalamh-wa-float__icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="28" height="28" aria-hidden="true" focusable="false">
			<path fill="currentColor" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.881 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
		</svg>
	</a>
	<?php
}
add_action( 'wp_footer', 'alsalamh_plugin_render_whatsapp_float', 99 );
