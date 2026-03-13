<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ACF7IC_Setup_Wizard {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu',  [ $this, 'register_page' ] );
        add_action( 'admin_init',  [ $this, 'maybe_redirect' ] );
        add_action( 'wp_ajax_acf7ic_wizard_save', [ $this, 'ajax_save' ] );
    }

    public function maybe_redirect() {
        // Solo redirigir si el transient existe y NO estamos ya en una página del plugin
        if ( ! get_transient( 'acf7ic_show_wizard' ) ) return;
        if ( ! current_user_can( 'manage_options' ) ) return;
        // Evitar redirect en AJAX o en páginas del propio plugin
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) return;
        $current_page = sanitize_text_field( $_GET['page'] ?? '' );
        if ( strpos( $current_page, 'acf7ic' ) !== false ) return;

        delete_transient( 'acf7ic_show_wizard' );
        wp_safe_redirect( admin_url( 'admin.php?page=acf7ic-wizard' ) );
        exit;
    }

    public function register_page() {
        add_submenu_page(
            null,
            'Asistente — Adjuntos CF7',
            'Asistente',
            'manage_options',
            'acf7ic-wizard',
            [ $this, 'render' ]
        );
    }

    public function ajax_save() {
        // Acepta nonce de admin O de wizard
        $nonce = sanitize_text_field( $_POST['nonce'] ?? '' );
        if ( ! wp_verify_nonce( $nonce, 'acf7ic_admin' ) &&
             ! wp_verify_nonce( $nonce, 'acf7ic_wizard' ) ) {
            wp_send_json_error( [ 'message' => 'Nonce inválido' ] );
        }
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $data    = $_POST['data'] ?? [];
        $options = get_option( ACF7IC_PREFIX . 'global_settings', [] );

        // Campos permitidos del wizard
        if ( isset( $data['storage_local'] ) )  $options['storage_local']  = ! empty( $data['storage_local'] );
        if ( isset( $data['storage_drive'] ) )  $options['storage_drive']  = ! empty( $data['storage_drive'] );
        if ( ! empty( $data['local_folder'] ) ) $options['local_folder']   = sanitize_file_name( $data['local_folder'] );
        if ( ! empty( $data['email_mode'] ) && in_array( $data['email_mode'], ['link','attachment','both'] ) ) {
            $options['email_mode'] = $data['email_mode'];
        }
        if ( ! empty( $data['max_files'] ) )    $options['max_files']    = max( 1, intval( $data['max_files'] ) );
        if ( ! empty( $data['max_size_mb'] ) )  $options['max_size_mb']  = max( 1, intval( $data['max_size_mb'] ) );
        if ( ! empty( $data['allowed_types'] ) && is_array( $data['allowed_types'] ) ) {
            $options['allowed_types'] = array_map( 'sanitize_text_field', $data['allowed_types'] );
        }

        update_option( ACF7IC_PREFIX . 'global_settings', $options );
        update_option( ACF7IC_PREFIX . 'wizard_completed', true );

        wp_send_json_success( [ 'redirect' => admin_url( 'admin.php?page=acf7ic' ) ] );
    }

    public function render() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Sin acceso' );
        // El wizard SE RENDERIZA dentro de WP admin (no como página completa)
        // para no romper el layout de WordPress
        include ACF7IC_PATH . 'templates/admin/wizard.php';
    }
}
