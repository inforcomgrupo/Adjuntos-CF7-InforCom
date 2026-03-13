<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ACF7IC_Uploader {

    private static $instance   = null;
    private static $session_files = [];
    private        $finalized_files = [];

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'wp_ajax_acf7ic_validate_file',        [ $this, 'ajax_validate_file' ] );
        add_action( 'wp_ajax_nopriv_acf7ic_validate_file', [ $this, 'ajax_validate_file' ] );
        add_action( 'wp_ajax_acf7ic_upload_file',          [ $this, 'ajax_upload_file' ] );
        add_action( 'wp_ajax_nopriv_acf7ic_upload_file',   [ $this, 'ajax_upload_file' ] );
        add_action( 'wp_ajax_acf7ic_remove_file',          [ $this, 'ajax_remove_file' ] );
        add_action( 'wp_ajax_nopriv_acf7ic_remove_file',   [ $this, 'ajax_remove_file' ] );
    }

    /**
     * Valida un archivo ANTES de subirlo (llamado en el envío del formulario)
     */
    public function ajax_validate_file() {
        check_ajax_referer( 'acf7ic_upload', 'nonce' );

        $field_name = sanitize_text_field( $_POST['field'] ?? '' );
        $form_id    = intval( $_POST['form_id'] ?? 0 );
        $file_name  = sanitize_file_name( $_POST['file_name'] ?? '' );
        $file_size  = intval( $_POST['file_size'] ?? 0 );
        $file_ext   = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );

        $allowed = ACF7IC_Core::get_form_option( $form_id, 'allowed_types', ['jpg','png','pdf'] );
        $max_mb  = (float) ACF7IC_Core::get_form_option( $form_id, 'max_size_mb', 10 );
        $max_files = (int) ACF7IC_Core::get_form_option( $form_id, 'max_files', 5 );

        // Verificar tipo
        if ( ! in_array( $file_ext, $allowed ) ) {
            $msg = ACF7IC_Core::get_form_option( $form_id, 'err_type', 'Tipo no permitido' );
            $msg = str_replace(
                [ '{archivo}', '{tipos}' ],
                [ $file_name, implode( ', ', array_map( fn($t) => '.'.$t, $allowed ) ) ],
                $msg
            );
            wp_send_json_error( [ 'code' => 'err_type', 'message' => $msg ] );
        }

        // Verificar tamaño
        $max_bytes = $max_mb * 1024 * 1024;
        if ( $file_size > $max_bytes ) {
            $msg = ACF7IC_Core::get_form_option( $form_id, 'err_size', 'Archivo muy grande' );
            $msg = str_replace(
                [ '{archivo}', '{peso}', '{maximo}' ],
                [ $file_name, round( $file_size / 1024 / 1024, 2 ) . 'MB', $max_mb . 'MB' ],
                $msg
            );
            wp_send_json_error( [ 'code' => 'err_size', 'message' => $msg ] );
        }

        // Verificar cantidad máxima
        $current = self::get_session_files( $field_name );
        if ( count( $current ) >= $max_files ) {
            $msg = ACF7IC_Core::get_form_option( $form_id, 'err_max', 'Máximo {maximo} archivos' );
            $msg = str_replace( '{maximo}', $max_files, $msg );
            wp_send_json_error( [ 'code' => 'err_max', 'message' => $msg ] );
        }

        wp_send_json_success( [ 'valid' => true ] );
    }

    /**
     * Sube un archivo al servidor (temporal, al enviar el formulario)
     */
    public function ajax_upload_file() {
        check_ajax_referer( 'acf7ic_upload', 'nonce' );

        if ( ! isset( $_FILES['file'] ) ) {
            wp_send_json_error( [ 'message' => 'No se recibió ningún archivo' ] );
        }

        $field_name = sanitize_text_field( $_POST['field'] ?? '' );
        $form_id    = intval( $_POST['form_id'] ?? 0 );
        $file       = $_FILES['file'];

        // Validaciones de seguridad en el contenido real
        $sec_errors = ACF7IC_Security::validate_file( $file['tmp_name'], $file['name'] );
        if ( ! empty( $sec_errors ) ) {
            wp_send_json_error( [ 'code' => 'err_security', 'message' => 'Archivo no permitido por razones de seguridad' ] );
        }

        // Obtener carpeta de destino
        $folder      = ACF7IC_Core::get_form_option( $form_id, 'local_folder', 'adjuntos-cf7' );
        $upload_dir  = wp_upload_dir();
        $dest_folder = trailingslashit( $upload_dir['basedir'] ) . $folder;

        if ( ! file_exists( $dest_folder ) ) {
            wp_mkdir_p( $dest_folder );
            ACF7IC_Security::protect_folder( $dest_folder );
        }

        // Nombre final del archivo
        $saved_name = ACF7IC_Security::sanitize_filename( $file['name'] );
        $dest_path  = $dest_folder . '/' . $saved_name;

        if ( ! move_uploaded_file( $file['tmp_name'], $dest_path ) ) {
            wp_send_json_error( [ 'message' => 'Error al mover el archivo al destino' ] );
        }

        // Generar token seguro
        $token = ACF7IC_Security::generate_token( $dest_path );

        // Calcular expiración
        $expires_at = self::calculate_expiry( $form_id );

        // Registrar en sesión temporal
        $file_data = [
            'original_name' => sanitize_file_name( $file['name'] ),
            'saved_name'    => $saved_name,
            'local_path'    => $dest_path,
            'local_url'     => trailingslashit( $upload_dir['baseurl'] ) . $folder . '/' . $saved_name,
            'size'          => $file['size'],
            'token'         => $token,
            'expires_at'    => $expires_at,
            'field'         => $field_name,
            'form_id'       => $form_id,
        ];

        // Guardar en sesión temporal (transient por IP+nonce)
        $session_key = 'acf7ic_session_' . md5( $_SERVER['REMOTE_ADDR'] );
        $session     = get_transient( $session_key ) ?: [];
        if ( ! isset( $session[ $field_name ] ) ) $session[ $field_name ] = [];
        $session[ $field_name ][] = $file_data;
        set_transient( $session_key, $session, HOUR_IN_SECONDS );

        // Subir a Drive si está configurado
        $drive_url = null;
        if ( ACF7IC_Core::get_form_option( $form_id, 'storage_drive', false ) ) {
            $drive_url = ACF7IC_Storage_Drive::upload( $dest_path, $saved_name, $form_id );
        }
        if ( $drive_url ) $file_data['drive_url'] = $drive_url;

        wp_send_json_success( [
            'file'      => $file_data,
            'file_url'  => ACF7IC_Security::get_file_url( $file_data ),
            'drive_url' => $drive_url,
        ] );
    }

    /**
     * Elimina un archivo de la sesión
     */
    public function ajax_remove_file() {
        check_ajax_referer( 'acf7ic_upload', 'nonce' );

        $field_name = sanitize_text_field( $_POST['field'] ?? '' );
        $token      = sanitize_text_field( $_POST['token'] ?? '' );

        $session_key = 'acf7ic_session_' . md5( $_SERVER['REMOTE_ADDR'] );
        $session     = get_transient( $session_key ) ?: [];

        if ( isset( $session[ $field_name ] ) ) {
            foreach ( $session[ $field_name ] as $k => $f ) {
                if ( $f['token'] === $token ) {
                    // Eliminar archivo físico si existe
                    if ( file_exists( $f['local_path'] ) ) {
                        @unlink( $f['local_path'] );
                    }
                    unset( $session[ $field_name ][ $k ] );
                    break;
                }
            }
            $session[ $field_name ] = array_values( $session[ $field_name ] );
        }

        set_transient( $session_key, $session, HOUR_IN_SECONDS );
        wp_send_json_success();
    }

    /**
     * Finaliza la subida al enviar el formulario — registra en log y notificaciones
     */
    public function finalize_upload( $contact_form ) {
        $session_key = 'acf7ic_session_' . md5( $_SERVER['REMOTE_ADDR'] );
        $session     = get_transient( $session_key ) ?: [];
        $form_id     = $contact_form->id();

        foreach ( $session as $field => $files ) {
            foreach ( $files as $file ) {
                // Registrar en log
                ACF7IC_Log::add( [
                    'form_id'     => $form_id,
                    'form_title'  => $contact_form->title(),
                    'field_name'  => $field,
                    'file_name'   => $file['original_name'],
                    'file_saved'  => $file['saved_name'],
                    'file_size'   => $file['size'],
                    'destination' => $this->get_destination_label( $form_id, $file ),
                    'file_url'    => $file['local_url'] ?? '',
                    'drive_url'   => $file['drive_url'] ?? '',
                    'ip_address'  => $_SERVER['REMOTE_ADDR'],
                    'token'       => $file['token'],
                    'expires_at'  => $file['expires_at'],
                ] );

                $this->finalized_files[] = $file;
            }
        }

        // Notificación interna
        if ( ! empty( $this->finalized_files ) ) {
            ACF7IC_Notifications::add( $form_id, $contact_form->title(), $this->finalized_files );
        }

        // Limpiar sesión
        delete_transient( $session_key );
    }

    public function get_finalized_files() {
        return $this->finalized_files;
    }

    public static function get_session_files( $field_name ) {
        $session_key = 'acf7ic_session_' . md5( $_SERVER['REMOTE_ADDR'] );
        $session     = get_transient( $session_key ) ?: [];
        return $session[ $field_name ] ?? [];
    }

    /**
     * Busca archivos en TODAS las sesiones activas usando los tokens.
     * Fallback para entornos con proxy/CDN donde la IP puede variar entre requests.
     */
    public static function get_files_by_tokens( array $tokens ) {
        global $wpdb;
        if ( empty( $tokens ) ) return [];

        // Buscar en todos los transients de sesión del plugin
        $prefix  = '_transient_acf7ic_session_';
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT option_value FROM {$wpdb->options} WHERE option_name LIKE %s",
                $wpdb->esc_like( $prefix ) . '%'
            )
        );

        $found = [];
        foreach ( $results as $row ) {
            $session = maybe_unserialize( $row->option_value );
            if ( ! is_array( $session ) ) continue;
            foreach ( $session as $field => $files ) {
                if ( ! is_array( $files ) ) continue;
                foreach ( $files as $file ) {
                    if ( isset( $file['token'] ) && in_array( $file['token'], $tokens, true ) ) {
                        $found[] = $file;
                    }
                }
            }
        }
        return $found;
    }

    private function get_destination_label( $form_id, $file ) {
        $local = ACF7IC_Core::get_form_option( $form_id, 'storage_local', true );
        $drive = ACF7IC_Core::get_form_option( $form_id, 'storage_drive', false );

        if ( $local && $drive ) return 'local+drive';
        if ( $drive && ! empty( $file['drive_url'] ) ) return 'drive';
        return 'local';
    }

    private static function calculate_expiry( $form_id ) {
        $enabled = ACF7IC_Core::get_form_option( $form_id, 'auto_delete_enabled', false );
        if ( ! $enabled ) return null;

        $value = (int) ACF7IC_Core::get_form_option( $form_id, 'auto_delete_value', 30 );
        $unit  = ACF7IC_Core::get_form_option( $form_id, 'auto_delete_unit', 'days' );

        switch ( $unit ) {
            case 'weeks':  return date( 'Y-m-d H:i:s', strtotime( "+{$value} weeks" ) );
            case 'months': return date( 'Y-m-d H:i:s', strtotime( "+{$value} months" ) );
            default:       return date( 'Y-m-d H:i:s', strtotime( "+{$value} days" ) );
        }
    }
}
