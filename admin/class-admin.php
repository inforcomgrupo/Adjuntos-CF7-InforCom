<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ACF7IC_Admin {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu',            [ $this, 'register_menus' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'admin_head',            [ $this, 'inject_menu_styles' ] );
        add_action( 'wp_ajax_acf7ic_export_config', [ $this, 'ajax_export' ] );
        add_action( 'wp_ajax_acf7ic_import_config', [ $this, 'ajax_import' ] );
        add_action( 'wp_ajax_acf7ic_save_global',   [ ACF7IC_Admin_Global::class, 'ajax_save' ] );
        add_action( 'wp_ajax_acf7ic_save_form',     [ ACF7IC_Admin_Forms::class,  'ajax_save' ] );
        add_action( 'wp_ajax_acf7ic_get_drive_folders', [ ACF7IC_Admin_Drive::class, 'ajax_get_folders' ] );

        // Instanciar sub-paneles
        ACF7IC_Admin_Global::get_instance();
        ACF7IC_Admin_Forms::get_instance();
        ACF7IC_Admin_Log::get_instance();
        ACF7IC_Admin_Notifications::get_instance();
        ACF7IC_Admin_Drive::get_instance();
    }

    public function register_menus() {
        $unread = ACF7IC_Notifications::count_unread();
        $badge  = $unread > 0 ? ' <span class="acf7ic-badge">' . $unread . '</span>' : '';

        // Menú principal
        add_menu_page(
            'Adjuntos CF7 - InforCom',
            'Adjuntos CF7' . $badge,
            'manage_options',
            'acf7ic',
            [ $this, 'render_dashboard' ],
            'dashicons-cloud-upload',
            58
        );

        // Submenús
        add_submenu_page( 'acf7ic', 'Dashboard',            'Dashboard',                 'manage_options', 'acf7ic',               [ $this, 'render_dashboard' ] );
        add_submenu_page( 'acf7ic', 'Configuración',        'Configuración',             'manage_options', 'acf7ic-config',         [ ACF7IC_Admin_Global::get_instance(), 'render' ] );
        add_submenu_page( 'acf7ic', 'Config Global',        '↳ Global',                  'manage_options', 'acf7ic-global',         [ ACF7IC_Admin_Global::get_instance(), 'render' ] );
        add_submenu_page( 'acf7ic', 'Por Formulario',       '↳ Por Formulario',          'manage_options', 'acf7ic-forms',          [ ACF7IC_Admin_Forms::get_instance(),  'render' ] );
        add_submenu_page( 'acf7ic', 'Historial de Archivos','Historial',                 'manage_options', 'acf7ic-log',            [ ACF7IC_Admin_Log::get_instance(),    'render' ] );
        add_submenu_page( 'acf7ic', 'Notificaciones',       'Notificaciones' . $badge,   'manage_options', 'acf7ic-notifications',  [ ACF7IC_Admin_Notifications::get_instance(), 'render' ] );
        add_submenu_page( 'acf7ic', 'Google Drive',         'Google Drive',              'manage_options', 'acf7ic-drive',          [ ACF7IC_Admin_Drive::get_instance(),  'render' ] );
    }

    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, 'acf7ic' ) === false ) return;

        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_style(
            'acf7ic-admin',
            ACF7IC_URL . 'assets/css/admin.css',
            [ 'wp-color-picker' ],
            ACF7IC_VERSION
        );
        wp_enqueue_script( 'wp-color-picker' );
        wp_enqueue_media();
        wp_enqueue_script(
            'acf7ic-admin',
            ACF7IC_URL . 'assets/js/admin.js',
            [ 'jquery', 'wp-color-picker' ],
            ACF7IC_VERSION,
            true
        );
        wp_enqueue_script(
            'acf7ic-preview',
            ACF7IC_URL . 'assets/js/preview.js',
            [ 'jquery', 'acf7ic-admin' ],
            ACF7IC_VERSION,
            true
        );
        wp_localize_script( 'acf7ic-admin', 'acf7ic_admin', [
            'ajax_url'    => admin_url( 'admin-ajax.php' ),
            'nonce'       => wp_create_nonce( 'acf7ic_admin' ),
            'drive_connected' => ACF7IC_Storage_Drive::is_connected(),
            'strings'     => [
                'saved'       => '✓ Cambios guardados',
                'error'       => '✗ Error al guardar',
                'confirm_del' => '¿Estás seguro de eliminar?',
                'exporting'   => 'Exportando...',
                'importing'   => 'Importando...',
            ],
        ] );
    }

    public function inject_menu_styles() {
        $screen = get_current_screen();
        if ( ! $screen || strpos( $screen->id, 'acf7ic' ) === false ) return;
        echo '<style>
        #dolly{display:none!important}
        #adminmenu a[href="admin.php?page=acf7ic-config"]{font-weight:700!important;color:rgba(255,255,255,.9)!important;pointer-events:none;cursor:default}
        #adminmenu a[href="admin.php?page=acf7ic-global"],
        #adminmenu a[href="admin.php?page=acf7ic-forms"]{padding-left:26px!important;font-size:12px!important}
        </style>';
    }

    public function add_admin_bar_badge( $wp_admin_bar ) {
        /* Notificaciones solo dentro del plugin */
    }

    public function render_dashboard() {
        include ACF7IC_PATH . 'templates/admin/dashboard.php';
    }

    public function ajax_export() {
        check_ajax_referer( 'acf7ic_admin', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $config = [
            'version'  => ACF7IC_VERSION,
            'exported' => current_time( 'mysql' ),
            'global'   => get_option( ACF7IC_PREFIX . 'global_settings', [] ),
        ];

        // Incluir configs por formulario
        $forms = get_posts( [ 'post_type' => 'wpcf7_contact_form', 'numberposts' => -1 ] );
        foreach ( $forms as $form ) {
            $config['forms'][ $form->ID ] = get_post_meta( $form->ID, ACF7IC_PREFIX . 'form_settings', true );
        }

        wp_send_json_success( [ 'json' => json_encode( $config, JSON_PRETTY_PRINT ) ] );
    }

    public function ajax_import() {
        check_ajax_referer( 'acf7ic_admin', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $json   = stripslashes( $_POST['json'] ?? '' );
        $config = json_decode( $json, true );

        if ( ! $config || ! isset( $config['global'] ) ) {
            wp_send_json_error( [ 'message' => 'JSON inválido o corrupto' ] );
        }

        update_option( ACF7IC_PREFIX . 'global_settings', $config['global'] );

        if ( ! empty( $config['forms'] ) ) {
            foreach ( $config['forms'] as $form_id => $form_config ) {
                update_post_meta( intval( $form_id ), ACF7IC_PREFIX . 'form_settings', $form_config );
            }
        }

        wp_send_json_success( [ 'message' => 'Configuración importada correctamente' ] );
    }
}
