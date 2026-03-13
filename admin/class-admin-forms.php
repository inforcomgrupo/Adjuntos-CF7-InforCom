<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/* ============================================================
   Admin Forms — Config por formulario
============================================================ */
class ACF7IC_Admin_Forms {
    private static $instance = null;
    public static function get_instance() {
        if ( null === self::$instance ) self::$instance = new self();
        return self::$instance;
    }
    public function render() {
        $forms         = get_posts( [ 'post_type' => 'wpcf7_contact_form', 'numberposts' => -1 ] );
        $form_id       = intval( $_GET['form_id'] ?? 0 );
        $options       = $form_id ? ( get_post_meta( $form_id, ACF7IC_PREFIX . 'form_settings', true ) ?: [] ) : [];
        $selected_form = $form_id ? get_post( $form_id ) : null;
        include ACF7IC_PATH . 'templates/admin/form-settings.php';
    }
    public static function ajax_save() {
        check_ajax_referer( 'acf7ic_admin', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $form_id = intval( $_POST['form_id'] ?? 0 );
        if ( ! $form_id ) wp_send_json_error( [ 'message' => 'Formulario inválido' ] );

        $data    = $_POST['settings'] ?? [];
        $current = get_post_meta( $form_id, ACF7IC_PREFIX . 'form_settings', true ) ?: [];

        // use_global es '1' (string) cuando se activa, '0' o ausente cuando no
        if ( isset( $data['use_global'] ) && $data['use_global'] === '1' ) {
            $current = [ 'use_global' => true ];
        } else {
            $current = ACF7IC_Admin_Global::sanitize_settings( $data, $current );
            $current['use_global'] = false;
            // Drive folder por formulario
            if ( isset( $data['drive_folder_id'] ) ) {
                $current['drive_folder_id'] = sanitize_text_field( $data['drive_folder_id'] );
            }
        }

        update_post_meta( $form_id, ACF7IC_PREFIX . 'form_settings', $current );
        wp_send_json_success( [ 'message' => '✓ Configuración del formulario guardada' ] );
    }
}

/* ============================================================
   Admin Log — Historial de archivos
============================================================ */
class ACF7IC_Admin_Log {
    private static $instance = null;
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
            add_action( 'wp_ajax_acf7ic_delete_log',    [ self::$instance, 'ajax_delete' ] );
            add_action( 'wp_ajax_acf7ic_clear_log',     [ self::$instance, 'ajax_clear' ] );
        }
        return self::$instance;
    }
    public function render() {
        $args = [
            'form_id'     => intval( $_GET['form_id']     ?? 0 ),
            'destination' => sanitize_text_field( $_GET['destination'] ?? '' ),
            'date_from'   => sanitize_text_field( $_GET['date_from']   ?? '' ),
            'date_to'     => sanitize_text_field( $_GET['date_to']     ?? '' ),
            'per_page'    => 25,
            'page'        => max( 1, intval( $_GET['paged'] ?? 1 ) ),
        ];
        $logs  = ACF7IC_Log::get( $args );
        $total = ACF7IC_Log::count( $args );
        $forms = get_posts( [ 'post_type' => 'wpcf7_contact_form', 'numberposts' => -1 ] );
        include ACF7IC_PATH . 'templates/admin/log.php';
    }
    public function ajax_delete() {
        check_ajax_referer( 'acf7ic_admin', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();
        $ids = array_map( 'intval', (array) ( $_POST['ids'] ?? [] ) );
        // Eliminar archivos físicos también
        if ( ! empty( $ids ) ) {
            global $wpdb;
            $ids_str = implode( ',', $ids );
            $rows = $wpdb->get_results( "SELECT file_url, file_saved FROM {$wpdb->prefix}acf7ic_log WHERE id IN ({$ids_str})" );
            $upload_dir = wp_upload_dir();
            foreach ( $rows as $row ) {
                // Intentar eliminar archivo local
                if ( ! empty( $row->file_saved ) ) {
                    $folder = ACF7IC_Core::get_option( 'local_folder', 'adjuntos-cf7' );
                    $path   = trailingslashit( $upload_dir['basedir'] ) . $folder . '/' . $row->file_saved;
                    if ( file_exists( $path ) ) @unlink( $path );
                }
            }
        }
        ACF7IC_Log::delete( $ids );
        wp_send_json_success( [ 'message' => 'Eliminado correctamente' ] );
    }
    public function ajax_clear() {
        check_ajax_referer( 'acf7ic_admin', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();
        ACF7IC_Log::clear_all();
        wp_send_json_success();
    }
}

/* ============================================================
   Admin Notifications
============================================================ */
class ACF7IC_Admin_Notifications {
    private static $instance = null;
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
            add_action( 'wp_ajax_acf7ic_mark_read',      [ self::$instance, 'ajax_mark_read' ] );
            add_action( 'wp_ajax_acf7ic_mark_all_read',  [ self::$instance, 'ajax_mark_all_read' ] );
            add_action( 'wp_ajax_acf7ic_delete_notif',   [ self::$instance, 'ajax_delete' ] );
            add_action( 'wp_ajax_acf7ic_clear_notifs',   [ self::$instance, 'ajax_clear' ] );
        }
        return self::$instance;
    }
    public function render() {
        $filter   = sanitize_text_field( $_GET['filter']  ?? 'all' );
        $form_id  = intval( $_GET['form_id']  ?? 0 );
        $page     = max( 1, intval( $_GET['paged'] ?? 1 ) );
        $notifications = ACF7IC_Notifications::get( [ 'filter' => $filter, 'form_id' => $form_id, 'per_page' => 20, 'page' => $page ] );
        $unread        = ACF7IC_Notifications::count_unread();
        $forms         = get_posts( [ 'post_type' => 'wpcf7_contact_form', 'numberposts' => -1 ] );
        include ACF7IC_PATH . 'templates/admin/notifications.php';
    }
    public function ajax_mark_read() {
        check_ajax_referer( 'acf7ic_admin', 'nonce' );
        $ids = array_map( 'intval', (array) ( $_POST['ids'] ?? [] ) );
        ACF7IC_Notifications::mark_read( $ids );
        wp_send_json_success( [ 'unread' => ACF7IC_Notifications::count_unread() ] );
    }
    public function ajax_mark_all_read() {
        check_ajax_referer( 'acf7ic_admin', 'nonce' );
        ACF7IC_Notifications::mark_all_read();
        wp_send_json_success( [ 'unread' => 0 ] );
    }
    public function ajax_delete() {
        check_ajax_referer( 'acf7ic_admin', 'nonce' );
        $ids = array_map( 'intval', (array) ( $_POST['ids'] ?? [] ) );
        ACF7IC_Notifications::delete( $ids );
        wp_send_json_success();
    }
    public function ajax_clear() {
        check_ajax_referer( 'acf7ic_admin', 'nonce' );
        ACF7IC_Notifications::clear_all();
        wp_send_json_success();
    }
}

/* ============================================================
   Admin Drive — Configuración Google Drive
============================================================ */
class ACF7IC_Admin_Drive {
    private static $instance = null;
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
            add_action( 'wp_ajax_acf7ic_drive_disconnect', [ self::$instance, 'ajax_disconnect' ] );
            add_action( 'wp_ajax_acf7ic_save_drive_config', [ self::$instance, 'ajax_save_config' ] );
        }
        return self::$instance;
    }
    public function render() {
        $connected   = ACF7IC_Storage_Drive::is_connected();
        $client_id   = ACF7IC_Core::get_option( 'drive_client_id', '' );
        $client_sec  = ACF7IC_Core::get_option( 'drive_client_secret', '' );
        $folder_id   = ACF7IC_Core::get_option( 'drive_folder_id', '' );
        $auth_url    = ( $client_id && $client_sec ) ? ACF7IC_Storage_Drive::get_auth_url() : '';
        include ACF7IC_PATH . 'templates/admin/drive.php';
    }
    public static function ajax_get_folders() {
        check_ajax_referer( 'acf7ic_admin', 'nonce' );
        $parent = sanitize_text_field( $_POST['parent'] ?? 'root' );
        $folders = ACF7IC_Storage_Drive::list_folders( $parent );
        wp_send_json_success( $folders );
    }
    public function ajax_disconnect() {
        check_ajax_referer( 'acf7ic_admin', 'nonce' );
        ACF7IC_Storage_Drive::disconnect();
        wp_send_json_success();
    }
    public function ajax_save_config() {
        check_ajax_referer( 'acf7ic_admin', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $options = get_option( ACF7IC_PREFIX . 'global_settings', [] );
        $options['drive_client_id']     = sanitize_text_field( $_POST['client_id']     ?? '' );
        $options['drive_client_secret'] = sanitize_text_field( $_POST['client_secret'] ?? '' );
        $options['drive_folder_id']     = sanitize_text_field( $_POST['folder_id']     ?? '' );
        update_option( ACF7IC_PREFIX . 'global_settings', $options );
        wp_send_json_success( [ 'message' => '✓ Configuración de Drive guardada' ] );
    }
}
