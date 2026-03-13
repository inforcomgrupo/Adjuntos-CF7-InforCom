<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ACF7IC_Security {

    /**
     * Genera un token único para un archivo
     */
    public static function generate_token( $file_path ) {
        return hash_hmac( 'sha256', $file_path . time() . wp_generate_uuid4(), AUTH_KEY );
    }

    /**
     * Genera URL segura con token para un archivo
     */
    public static function get_file_url( $file ) {
        if ( empty( $file['token'] ) ) return '';

        return add_query_arg( [
            'acf7ic_file'  => $file['token'],
            'acf7ic_nonce' => wp_create_nonce( 'acf7ic_view_' . $file['token'] ),
        ], home_url( '/' ) );
    }

    /**
     * Verifica y sirve un archivo mediante token
     */
    public static function handle_file_request() {
        if ( ! isset( $_GET['acf7ic_file'] ) ) return;

        $token = sanitize_text_field( $_GET['acf7ic_file'] );
        $nonce = isset( $_GET['acf7ic_nonce'] ) ? sanitize_text_field( $_GET['acf7ic_nonce'] ) : '';

        if ( ! wp_verify_nonce( $nonce, 'acf7ic_view_' . $token ) ) {
            wp_die( 'Acceso no autorizado.', 403 );
        }

        global $wpdb;
        $log = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}acf7ic_log WHERE token = %s LIMIT 1",
            $token
        ) );

        if ( ! $log ) {
            wp_die( 'Archivo no encontrado.', 404 );
        }

        // Verificar expiración
        if ( $log->expires_at && strtotime( $log->expires_at ) < time() ) {
            wp_die( 'El enlace ha expirado.', 410 );
        }

        $file_path = $log->file_url; // Ruta local del archivo
        if ( ! file_exists( $file_path ) ) {
            wp_die( 'El archivo ya no está disponible.', 404 );
        }

        // Servir el archivo de forma segura
        $mime = mime_content_type( $file_path );
        header( 'Content-Type: ' . $mime );
        header( 'Content-Disposition: inline; filename="' . basename( $file_path ) . '"' );
        header( 'Content-Length: ' . filesize( $file_path ) );
        header( 'X-Content-Type-Options: nosniff' );
        readfile( $file_path );
        exit;
    }

    /**
     * Valida que el archivo sea seguro (extensión + contenido real)
     */
    public static function validate_file( $tmp_path, $original_name ) {
        $errors = [];

        // Extensión declarada
        $ext = strtolower( pathinfo( $original_name, PATHINFO_EXTENSION ) );

        // Tipos MIME permitidos por extensión
        $mime_map = [
            'jpg'  => [ 'image/jpeg' ],
            'jpeg' => [ 'image/jpeg' ],
            'png'  => [ 'image/png' ],
            'gif'  => [ 'image/gif' ],
            'webp' => [ 'image/webp' ],
            'svg'  => [ 'image/svg+xml' ],
            'heic' => [ 'image/heic' ],
            'pdf'  => [ 'application/pdf' ],
            'doc'  => [ 'application/msword' ],
            'docx' => [ 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ],
            'xls'  => [ 'application/vnd.ms-excel' ],
            'xlsx' => [ 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' ],
            'ppt'  => [ 'application/vnd.ms-powerpoint' ],
            'pptx' => [ 'application/vnd.openxmlformats-officedocument.presentationml.presentation' ],
            'txt'  => [ 'text/plain' ],
            'zip'  => [ 'application/zip', 'application/x-zip-compressed' ],
            'rar'  => [ 'application/x-rar-compressed', 'application/vnd.rar' ],
            '7z'   => [ 'application/x-7z-compressed' ],
            'mp3'  => [ 'audio/mpeg' ],
            'wav'  => [ 'audio/wav', 'audio/x-wav' ],
            'mp4'  => [ 'video/mp4' ],
            'mov'  => [ 'video/quicktime' ],
            'csv'  => [ 'text/csv', 'text/plain' ],
            'json' => [ 'application/json', 'text/plain' ],
            'xml'  => [ 'application/xml', 'text/xml' ],
        ];

        // Verificar que el contenido real coincida con la extensión
        $real_mime = mime_content_type( $tmp_path );

        if ( isset( $mime_map[ $ext ] ) ) {
            if ( ! in_array( $real_mime, $mime_map[ $ext ] ) ) {
                $errors[] = 'contenido_invalido';
            }
        }

        // Bloquear archivos ejecutables disfrazados
        $blocked_mimes = [
            'application/x-php', 'text/x-php', 'application/x-httpd-php',
            'application/x-sh', 'application/x-bash', 'text/x-sh',
            'application/x-executable', 'application/x-msdownload',
        ];
        if ( in_array( $real_mime, $blocked_mimes ) ) {
            $errors[] = 'tipo_bloqueado';
        }

        // Verificar firmas de archivos PHP en el contenido
        $content = file_get_contents( $tmp_path, false, null, 0, 100 );
        if ( strpos( $content, '<?php' ) !== false || strpos( $content, '<?' ) !== false ) {
            $errors[] = 'contenido_php';
        }

        return $errors;
    }

    /**
     * Proteger carpeta de uploads con .htaccess
     */
    public static function protect_folder( $folder_path ) {
        $htaccess = $folder_path . '/.htaccess';
        if ( file_exists( $htaccess ) ) return;

        $rules = "Options -Indexes\n"
               . "<FilesMatch '\.(php|php3|php4|php5|phtml|pl|py|jsp|asp|sh|cgi)$'>\n"
               . "  Order Allow,Deny\n"
               . "  Deny from all\n"
               . "</FilesMatch>\n";

        file_put_contents( $htaccess, $rules );
    }

    /**
     * Sanitiza el nombre del archivo para guardarlo
     */
    public static function sanitize_filename( $original_name ) {
        $ext      = strtolower( pathinfo( $original_name, PATHINFO_EXTENSION ) );
        $basename = pathinfo( $original_name, PATHINFO_FILENAME );

        // Reemplazar espacios y caracteres especiales con guiones
        $basename = preg_replace( '/[^a-zA-Z0-9\-_áéíóúüñÁÉÍÓÚÜÑ]/', '-', $basename );
        $basename = preg_replace( '/-+/', '-', $basename );
        $basename = trim( $basename, '-' );

        // Fecha y hora
        $datetime = date( 'dmY-Hi' );

        return $basename . '-' . $datetime . '.' . $ext;
    }
}

// Registrar handler de archivos por token
add_action( 'init', function() {
    if ( isset( $_GET['acf7ic_file'] ) ) {
        ACF7IC_Security::handle_file_request();
    }
} );
