<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ACF7IC_Storage_Local {

    /**
     * Obtiene la ruta absoluta de la carpeta de almacenamiento
     */
    public static function get_folder_path( $form_id = 0 ) {
        $folder     = $form_id
            ? ACF7IC_Core::get_form_option( $form_id, 'local_folder', 'adjuntos-cf7' )
            : ACF7IC_Core::get_option( 'local_folder', 'adjuntos-cf7' );
        $upload_dir = wp_upload_dir();
        return trailingslashit( $upload_dir['basedir'] ) . sanitize_file_name( $folder );
    }

    /**
     * Obtiene la URL pública de la carpeta
     */
    public static function get_folder_url( $form_id = 0 ) {
        $folder     = $form_id
            ? ACF7IC_Core::get_form_option( $form_id, 'local_folder', 'adjuntos-cf7' )
            : ACF7IC_Core::get_option( 'local_folder', 'adjuntos-cf7' );
        $upload_dir = wp_upload_dir();
        return trailingslashit( $upload_dir['baseurl'] ) . sanitize_file_name( $folder );
    }

    /**
     * Crea la carpeta y la protege
     */
    public static function ensure_folder( $form_id = 0 ) {
        $path = self::get_folder_path( $form_id );
        if ( ! file_exists( $path ) ) {
            wp_mkdir_p( $path );
            ACF7IC_Security::protect_folder( $path );
        }
        return $path;
    }

    /**
     * Elimina archivos expirados de la carpeta local
     */
    public static function delete_expired_files() {
        global $wpdb;

        $expired = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}acf7ic_log
             WHERE expires_at IS NOT NULL
               AND expires_at < NOW()
               AND destination IN ('local','local+drive')"
        );

        $deleted = 0;
        foreach ( $expired as $row ) {
            if ( file_exists( $row->file_url ) ) {
                if ( @unlink( $row->file_url ) ) {
                    $deleted++;
                    // Marcar como eliminado en el log
                    $wpdb->update(
                        $wpdb->prefix . 'acf7ic_log',
                        [ 'file_url' => '[ELIMINADO]' ],
                        [ 'id' => $row->id ]
                    );
                }
            }
        }

        if ( $deleted > 0 ) {
            // Registrar en el log del sistema
            error_log( "ACF7IC: Se eliminaron {$deleted} archivo(s) expirado(s)" );
        }

        return $deleted;
    }

    /**
     * Obtiene el tamaño total de la carpeta en bytes
     */
    public static function get_folder_size( $form_id = 0 ) {
        $path = self::get_folder_path( $form_id );
        if ( ! is_dir( $path ) ) return 0;

        $size  = 0;
        $files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $path, FilesystemIterator::SKIP_DOTS ) );
        foreach ( $files as $file ) {
            $size += $file->getSize();
        }
        return $size;
    }

    /**
     * Obtiene estadísticas de la carpeta
     */
    public static function get_stats( $form_id = 0 ) {
        $path = self::get_folder_path( $form_id );
        $url  = self::get_folder_url( $form_id );

        return [
            'path'       => $path,
            'url'        => $url,
            'exists'     => is_dir( $path ),
            'size_bytes' => self::get_folder_size( $form_id ),
            'size_human' => size_format( self::get_folder_size( $form_id ) ),
            'protected'  => file_exists( $path . '/.htaccess' ),
        ];
    }
}
