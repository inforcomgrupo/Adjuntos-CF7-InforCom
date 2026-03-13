<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Clase de activación del plugin
 * Crea tablas, carpetas y configuración por defecto
 */
class ACF7I_Activator {

    public static function activate() {
        self::check_requirements();
        self::create_tables();
        self::create_upload_folder();
        self::set_default_options();
        self::schedule_cleanup();
        flush_rewrite_rules();
    }

    /**
     * Verifica requisitos mínimos
     */
    private static function check_requirements() {
        if ( version_compare( PHP_VERSION, ACF7I_MIN_PHP, '<' ) ) {
            deactivate_plugins( ACF7I_PLUGIN_BASE );
            wp_die( sprintf(
                __( 'Adjuntos CF7 - InforCom requiere PHP %s o superior.', ACF7I_TEXT_DOMAIN ),
                ACF7I_MIN_PHP
            ));
        }
    }

    /**
     * Crea las tablas necesarias en la base de datos
     */
    private static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        // Tabla de log de archivos
        $table_log = $wpdb->prefix . 'acf7i_log';
        $sql_log = "CREATE TABLE IF NOT EXISTS {$table_log} (
            id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            form_id       BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            form_title    VARCHAR(255)        NOT NULL DEFAULT '',
            filename      VARCHAR(255)        NOT NULL DEFAULT '',
            original_name VARCHAR(255)        NOT NULL DEFAULT '',
            filesize      BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            filetype      VARCHAR(100)        NOT NULL DEFAULT '',
            storage       VARCHAR(20)         NOT NULL DEFAULT 'local',
            local_path    TEXT                         DEFAULT NULL,
            local_url     TEXT                         DEFAULT NULL,
            drive_id      VARCHAR(255)                 DEFAULT NULL,
            drive_url     TEXT                         DEFAULT NULL,
            view_token    VARCHAR(64)                  DEFAULT NULL,
            token_expires DATETIME                     DEFAULT NULL,
            sender_email  VARCHAR(255)                 DEFAULT NULL,
            sender_name   VARCHAR(255)                 DEFAULT NULL,
            status        VARCHAR(20)         NOT NULL DEFAULT 'uploaded',
            uploaded_at   DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY   (id),
            KEY form_id   (form_id),
            KEY status    (status),
            KEY uploaded_at (uploaded_at),
            KEY view_token  (view_token)
        ) {$charset_collate};";

        // Tabla de archivos temporales (huérfanos)
        $table_temp = $wpdb->prefix . 'acf7i_temp';
        $sql_temp = "CREATE TABLE IF NOT EXISTS {$table_temp} (
            id          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            session_id  VARCHAR(64)         NOT NULL DEFAULT '',
            filename    VARCHAR(255)        NOT NULL DEFAULT '',
            filepath    TEXT                NOT NULL,
            filesize    BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            created_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY session_id  (session_id),
            KEY created_at  (created_at)
        ) {$charset_collate};";

        // Tabla de notificaciones
        $table_notifications = $wpdb->prefix . 'acf7i_notifications';
        $sql_notifications = "CREATE TABLE IF NOT EXISTS {$table_notifications} (
            id          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            type        VARCHAR(50)         NOT NULL DEFAULT 'info',
            message     TEXT                NOT NULL,
            read_status TINYINT(1)          NOT NULL DEFAULT 0,
            created_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY read_status (read_status)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql_log );
        dbDelta( $sql_temp );
        dbDelta( $sql_notifications );

        update_option( 'acf7i_db_version', ACF7I_DB_VERSION );
    }

    /**
     * Crea la carpeta de uploads con protección
     */
    private static function create_upload_folder() {
        $upload_dir = ACF7I_UPLOAD_DIR;

        if ( ! file_exists( $upload_dir ) ) {
            wp_mkdir_p( $upload_dir );
        }

        // Crear .htaccess de protección
        $htaccess = $upload_dir . '.htaccess';
        if ( ! file_exists( $htaccess ) ) {
            $htaccess_content = "# Adjuntos CF7 - InforCom\n";
            $htaccess_content .= "# Bloquear acceso directo a archivos\n";
            $htaccess_content .= "Options -Indexes\n";
            $htaccess_content .= "<FilesMatch \"\.(php|php3|php4|php5|phtml|pl|py|jsp|asp|sh|cgi)$\">\n";
            $htaccess_content .= "    Order allow,deny\n";
            $htaccess_content .= "    Deny from all\n";
            $htaccess_content .= "</FilesMatch>\n";
            file_put_contents( $htaccess, $htaccess_content );
        }

        // Crear index.php de protección
        $index = $upload_dir . 'index.php';
        if ( ! file_exists( $index ) ) {
            file_put_contents( $index, '<?php // Silence is golden.' );
        }
    }

    /**
     * Establece las opciones por defecto del plugin
     */
    private static function set_default_options() {

        $defaults = array(

            // === GENERAL ===
            'version'           => ACF7I_VERSION,
            'installed_at'      => current_time( 'mysql' ),

            // === ALMACENAMIENTO ===
            'storage_local'     => true,
            'storage_drive'     => false,
            'local_folder'      => 'cf7-adjuntos',
            'subfolder_by_form' => true,
            'subfolder_by_date' => false,

            // === NOMENCLATURA ===
            'filename_date_format' => 'dmY',
            'filename_time_format' => 'Hi',
            'filename_separator'   => ' ',
            'filename_spaces'      => 'keep',
            'filename_prefix'      => '',
            'filename_suffix'      => '',

            // === ARCHIVOS ===
            'allowed_types'     => array( 'jpg', 'jpeg', 'png', 'pdf', 'docx', 'xlsx', 'mp4', 'zip' ),
            'min_files'         => 0,
            'max_files'         => 5,
            'max_filesize'      => 5,
            'max_filesize_unit' => 'MB',
            'max_total_size'    => 25,
            'max_total_unit'    => 'MB',

            // === CORREO ===
            'mail_send_mode'    => 'link',
            'mail_link_expires' => 'never',
            'mail_expire_value' => 30,
            'mail_expire_unit'  => 'days',

            // === TEXTOS FRONTEND ===
            'text_main'         => 'Arrastra tus archivos aquí',
            'text_secondary'    => 'o haz clic para seleccionar',
            'text_button'       => 'Selecciona tus archivos',
            'text_limits'       => '',
            'text_allowed'      => '',
            'icon_show'         => true,
            'icon_type'         => 'upload-cloud',

            // === LIMPIEZA ===
            'cleanup_enabled'   => true,
            'cleanup_interval'  => 24,
            'cleanup_unit'      => 'hours',

            // === NOTIFICACIONES ===
            'notifications_enabled' => true,

            // === ACCESIBILIDAD ===
            'accessibility_enabled' => true,
        );

        if ( ! get_option( 'acf7i_settings' ) ) {
            add_option( 'acf7i_settings', $defaults );
        }
    }

    /**
     * Programa la limpieza automática
     */
    private static function schedule_cleanup() {
        if ( ! wp_next_scheduled( 'acf7i_auto_cleanup' ) ) {
            wp_schedule_event( time(), 'hourly', 'acf7i_auto_cleanup' );
        }
    }
}