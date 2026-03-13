<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ACF7IC_Storage_Drive {

    private static $client_id;
    private static $client_secret;
    private static $redirect_uri;

    public static function init() {
        self::$client_id     = ACF7IC_Core::get_option( 'drive_client_id', '' );
        self::$client_secret = ACF7IC_Core::get_option( 'drive_client_secret', '' );
        self::$redirect_uri  = admin_url( 'admin.php?page=acf7ic-drive&acf7ic_oauth=callback' );
    }

    /**
     * URL para iniciar autenticación con Google
     */
    public static function get_auth_url() {
        self::init();
        $params = [
            'client_id'     => self::$client_id,
            'redirect_uri'  => self::$redirect_uri,
            'response_type' => 'code',
            'scope'         => 'https://www.googleapis.com/auth/drive.file',
            'access_type'   => 'offline',
            'prompt'        => 'consent',
            'state'         => wp_create_nonce( 'acf7ic_drive_oauth' ),
        ];
        return 'https://accounts.google.com/o/oauth2/auth?' . http_build_query( $params );
    }

    /**
     * Intercambia el código por tokens de acceso
     */
    public static function handle_oauth_callback( $code ) {
        self::init();

        $response = wp_remote_post( 'https://oauth2.googleapis.com/token', [
            'body' => [
                'code'          => $code,
                'client_id'     => self::$client_id,
                'client_secret' => self::$client_secret,
                'redirect_uri'  => self::$redirect_uri,
                'grant_type'    => 'authorization_code',
            ],
        ] );

        if ( is_wp_error( $response ) ) {
            return [ 'error' => $response->get_error_message() ];
        }

        $body   = json_decode( wp_remote_retrieve_body( $response ), true );
        $expiry = time() + ( $body['expires_in'] ?? 3600 );

        // Guardar tokens
        update_option( ACF7IC_PREFIX . 'drive_access_token',  $body['access_token'] ?? '' );
        update_option( ACF7IC_PREFIX . 'drive_refresh_token', $body['refresh_token'] ?? '' );
        update_option( ACF7IC_PREFIX . 'drive_token_expiry',  $expiry );

        return $body;
    }

    /**
     * Obtiene un token de acceso válido (refresca si expiró)
     */
    public static function get_valid_token() {
        self::init();

        $token   = get_option( ACF7IC_PREFIX . 'drive_access_token', '' );
        $expiry  = get_option( ACF7IC_PREFIX . 'drive_token_expiry', 0 );
        $refresh = get_option( ACF7IC_PREFIX . 'drive_refresh_token', '' );

        if ( ! $token || ! $refresh ) return false;

        // Si el token expira en menos de 60 segundos, refrescar
        if ( time() > ( $expiry - 60 ) ) {
            $response = wp_remote_post( 'https://oauth2.googleapis.com/token', [
                'body' => [
                    'client_id'     => self::$client_id,
                    'client_secret' => self::$client_secret,
                    'refresh_token' => $refresh,
                    'grant_type'    => 'refresh_token',
                ],
            ] );

            if ( is_wp_error( $response ) ) return false;

            $body = json_decode( wp_remote_retrieve_body( $response ), true );
            if ( empty( $body['access_token'] ) ) return false;

            $token  = $body['access_token'];
            $expiry = time() + ( $body['expires_in'] ?? 3600 );

            update_option( ACF7IC_PREFIX . 'drive_access_token', $token );
            update_option( ACF7IC_PREFIX . 'drive_token_expiry', $expiry );
        }

        return $token;
    }

    /**
     * Sube un archivo a Google Drive
     */
    public static function upload( $local_path, $saved_name, $form_id = 0 ) {
        $token = self::get_valid_token();
        if ( ! $token ) return null;

        $folder_id = ACF7IC_Core::get_form_option( $form_id, 'drive_folder_id', ACF7IC_Core::get_option( 'drive_folder_id', '' ) );
        if ( ! $folder_id ) return null;

        $mime = mime_content_type( $local_path );

        // Metadata del archivo
        $metadata = json_encode( [
            'name'    => $saved_name,
            'parents' => [ $folder_id ],
        ] );

        // Multipart upload
        $boundary = wp_generate_uuid4();
        $body     = "--{$boundary}\r\n"
                  . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
                  . $metadata . "\r\n"
                  . "--{$boundary}\r\n"
                  . "Content-Type: {$mime}\r\n\r\n"
                  . file_get_contents( $local_path ) . "\r\n"
                  . "--{$boundary}--";

        $response = wp_remote_post(
            'https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id,webViewLink',
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type'  => 'multipart/related; boundary=' . $boundary,
                ],
                'body'    => $body,
                'timeout' => 60,
            ]
        );

        if ( is_wp_error( $response ) ) return null;

        $result = json_decode( wp_remote_retrieve_body( $response ), true );

        // Hacer el archivo accesible mediante link
        if ( ! empty( $result['id'] ) ) {
            self::make_public( $result['id'], $token );
            return $result['webViewLink'] ?? null;
        }

        return null;
    }

    /**
     * Hace el archivo accesible con link
     */
    private static function make_public( $file_id, $token ) {
        wp_remote_request(
            "https://www.googleapis.com/drive/v3/files/{$file_id}/permissions",
            [
                'method'  => 'POST',
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type'  => 'application/json',
                ],
                'body' => json_encode( [ 'role' => 'reader', 'type' => 'anyone' ] ),
            ]
        );
    }

    /**
     * Lista carpetas del Drive del usuario
     */
    public static function list_folders( $parent_id = 'root' ) {
        $token = self::get_valid_token();
        if ( ! $token ) return [];

        $query    = urlencode( "mimeType='application/vnd.google-apps.folder' and '{$parent_id}' in parents and trashed=false" );
        $response = wp_remote_get(
            "https://www.googleapis.com/drive/v3/files?q={$query}&fields=files(id,name)&orderBy=name",
            [ 'headers' => [ 'Authorization' => 'Bearer ' . $token ] ]
        );

        if ( is_wp_error( $response ) ) return [];
        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        return $body['files'] ?? [];
    }

    /**
     * Verifica si Drive está conectado
     */
    public static function is_connected() {
        $token   = get_option( ACF7IC_PREFIX . 'drive_access_token', '' );
        $refresh = get_option( ACF7IC_PREFIX . 'drive_refresh_token', '' );
        return ! empty( $token ) && ! empty( $refresh );
    }

    /**
     * Desconectar Drive
     */
    public static function disconnect() {
        delete_option( ACF7IC_PREFIX . 'drive_access_token' );
        delete_option( ACF7IC_PREFIX . 'drive_refresh_token' );
        delete_option( ACF7IC_PREFIX . 'drive_token_expiry' );
    }
}

// Manejar callback OAuth2
add_action( 'admin_init', function() {
    if ( isset( $_GET['acf7ic_oauth'] ) && $_GET['acf7ic_oauth'] === 'callback' ) {
        if ( ! wp_verify_nonce( $_GET['state'] ?? '', 'acf7ic_drive_oauth' ) ) {
            wp_die( 'Nonce inválido', 403 );
        }
        if ( isset( $_GET['code'] ) ) {
            ACF7IC_Storage_Drive::handle_oauth_callback( sanitize_text_field( $_GET['code'] ) );
            wp_redirect( admin_url( 'admin.php?page=acf7ic-drive&connected=1' ) );
            exit;
        }
    }
} );
