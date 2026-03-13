<?php
/**
 * Plugin Name: Adjuntos CF7 - InforCom
 * Plugin URI:  https://www.inforcom.pe/plugins
 * Description: Carga de archivos múltiples para Contact Form 7 con panel de configuración completo.
 * Version:     1.11.0
 * Author:      InforCom Soluciones Web
 * Author URI:  https://www.inforcom.pe
 * License:     GPL-2.0+
 * Text Domain: adjuntos-cf7-inforcom
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// Constantes del plugin
define( 'ACF7IC_VERSION',   '1.11.0' );
define( 'ACF7IC_DB_VERSION','1.10.0' );
define( 'ACF7IC_FILE',      __FILE__ );
define( 'ACF7IC_PATH',      plugin_dir_path( __FILE__ ) );
define( 'ACF7IC_URL',       plugin_dir_url( __FILE__ ) );
define( 'ACF7IC_SLUG',      'adjuntos-cf7-inforcom' );
define( 'ACF7IC_PREFIX',    'acf7ic_' );

// Autoloader
spl_autoload_register( function( $class ) {
    $prefix = 'ACF7IC_';
    if ( strpos( $class, $prefix ) !== 0 ) return;
    $map = [
        'ACF7IC_Core'          => 'includes/class-core.php',
        'ACF7IC_CF7_Field'     => 'includes/class-cf7-field.php',
        'ACF7IC_Uploader'      => 'includes/class-uploader.php',
        'ACF7IC_Storage_Local' => 'includes/class-storage-local.php',
        'ACF7IC_Storage_Drive' => 'includes/class-storage-drive.php',
        'ACF7IC_Security'      => 'includes/class-security.php',
        'ACF7IC_Cron'          => 'includes/class-cron.php',
        'ACF7IC_Log'           => 'includes/class-log.php',
        'ACF7IC_Notifications' => 'includes/class-notifications.php',
        'ACF7IC_Shortcode'     => 'includes/class-shortcode.php',
        'ACF7IC_Migrator'      => 'includes/class-migrator.php',
        'ACF7IC_Setup_Wizard'  => 'includes/class-setup-wizard.php',
        'ACF7IC_Admin'         => 'admin/class-admin.php',
        'ACF7IC_Admin_Global'  => 'admin/class-admin-global.php',
        'ACF7IC_Admin_Forms'   => 'admin/class-admin-forms.php',
        'ACF7IC_Admin_Log'     => 'admin/class-admin-log.php',
        'ACF7IC_Admin_Notifications' => 'admin/class-admin-notifications.php',
        'ACF7IC_Admin_Drive'   => 'admin/class-admin-drive.php',
    ];
    if ( isset( $map[ $class ] ) ) {
        require_once ACF7IC_PATH . $map[ $class ];
    }
} );

// Activación
register_activation_hook( __FILE__, function() {
    require_once ACF7IC_PATH . 'includes/class-migrator.php';
    ACF7IC_Migrator::install();
    set_transient( 'acf7ic_show_wizard', true, 30 );
} );

// Desactivación
register_deactivation_hook( __FILE__, function() {
    require_once ACF7IC_PATH . 'includes/class-cron.php';
    ACF7IC_Cron::deactivate();
} );

// Desinstalación
register_uninstall_hook( __FILE__, 'acf7ic_uninstall' );
function acf7ic_uninstall() {
    require_once ACF7IC_PATH . 'uninstall.php';
}

// Arranque
add_action( 'plugins_loaded', function() {
    if ( ! class_exists( 'WPCF7' ) ) {
        add_action( 'admin_notices', function() {
            echo '<div class="notice notice-error"><p><strong>Adjuntos CF7 - InforCom:</strong> Requiere que Contact Form 7 esté instalado y activo.</p></div>';
        } );
        return;
    }
    ACF7IC_Core::get_instance();
} );
