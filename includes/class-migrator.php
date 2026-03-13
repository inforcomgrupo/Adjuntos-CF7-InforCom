<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ACF7IC_Migrator {

    public static function install() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();

        // Tabla de log de archivos
        $sql_log = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}acf7ic_log (
            id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            form_id     INT NOT NULL DEFAULT 0,
            form_title  VARCHAR(255) NOT NULL DEFAULT '',
            field_name  VARCHAR(255) NOT NULL DEFAULT '',
            file_name   VARCHAR(500) NOT NULL DEFAULT '',
            file_saved  VARCHAR(500) NOT NULL DEFAULT '',
            file_size   BIGINT NOT NULL DEFAULT 0,
            destination VARCHAR(50)  NOT NULL DEFAULT 'local',
            file_url    TEXT,
            drive_url   TEXT,
            ip_address  VARCHAR(100) NOT NULL DEFAULT '',
            token       VARCHAR(255) NOT NULL DEFAULT '',
            expires_at  DATETIME DEFAULT NULL,
            created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY form_id (form_id),
            KEY created_at (created_at)
        ) $charset;";

        // Tabla de notificaciones internas
        $sql_notif = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}acf7ic_notifications (
            id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            form_id    INT NOT NULL DEFAULT 0,
            form_title VARCHAR(255) NOT NULL DEFAULT '',
            files      TEXT,
            total_size BIGINT NOT NULL DEFAULT 0,
            ip_address VARCHAR(100) NOT NULL DEFAULT '',
            is_read    TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY is_read (is_read)
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql_log );
        dbDelta( $sql_notif );

        // Opciones por defecto
        self::set_defaults();

        update_option( ACF7IC_PREFIX . 'db_version', ACF7IC_DB_VERSION );
    }

    public static function maybe_upgrade() {
        $installed = get_option( ACF7IC_PREFIX . 'db_version', '0' );
        if ( version_compare( $installed, ACF7IC_DB_VERSION, '<' ) ) {
            self::install();
        }
    }

    private static function set_defaults() {
        $existing = get_option( ACF7IC_PREFIX . 'global_settings', [] );
        // Siempre hacer merge: agrega claves que faltan sin sobreescribir las existentes

        $defaults = [
            // Almacenamiento
            'storage_local'        => true,
            'storage_drive'        => false,
            'local_folder'         => 'adjuntos-cf7',
            'email_mode'           => 'link',  // link | attachment
            'auto_delete_enabled'  => false,
            'auto_delete_value'    => 30,
            'auto_delete_unit'     => 'days',  // days | weeks | months | never

            // Archivos
            'allowed_types'        => [ 'jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'zip' ],
            'max_files'            => 5,
            'min_files'            => 1,
            'max_size_mb'          => 10,

            // Textos del campo
            'txt_title'            => 'Arrastra tus archivos aquí',
            'txt_subtitle'         => 'o haz clic para seleccionar',
            'txt_btn'              => 'Selecciona tus archivos',
            'txt_drag_over'        => '¡Suelta aquí!',
            'txt_uploading'        => 'Subiendo...',
            'txt_waiting'          => 'En espera...',
            'txt_done'             => 'Listo ✓',
            'txt_error_upload'     => 'Error al subir',
            'txt_header_list'      => 'Archivos adjuntos',
            'txt_separator'        => '|',
            'show_limits_info'     => true,
            'show_types_info'      => true,

            // Textos email
            'txt_email_header'     => 'Archivos adjuntos:',
            'txt_email_link'       => 'Ver archivo',

            // Mensajes de error
            'err_type'             => 'El archivo "{archivo}" no está permitido. Solo se aceptan: {tipos}',
            'err_size'             => 'El archivo "{archivo}" supera el tamaño máximo de {maximo}MB',
            'err_min'              => 'Debes adjuntar al menos {minimo} archivo(s)',
            'err_max'              => 'Solo puedes adjuntar un máximo de {maximo} archivo(s)',
            'err_upload'           => 'Error al subir "{archivo}". Intenta nuevamente',
            'err_required'         => 'Este campo es obligatorio',
            'err_duplicate'        => 'El archivo "{archivo}" ya fue agregado',
            'err_timeout'          => 'Tiempo de espera agotado para "{archivo}"',
            'err_position'         => 'below',   // above | below | inside | float
            'err_auto_close'       => false,
            'err_auto_close_secs'  => 5,

            // Icono
            'icon_type'            => 'default',  // default | custom
            'icon_animation'       => 'none',      // none | pulse | bounce
            'icon_custom_url'      => '',

            // Estilos del área
            'area_bg'              => '#020B31',
            'area_border_color'    => '#07325A',
            'area_border_style'    => 'dashed',
            'area_border_width'    => '2',
            'area_border_radius'   => '12',
            'area_padding'         => '40',
            'area_hover_bg'        => '#07325A',
            'area_hover_border'    => '#00BCFF',
            'area_min_height'      => '200',
            'area_margin_top'      => '0',
            'area_margin_bottom'   => '0',

            // Estilos del texto
            'color_title'          => '#FFFFFF',
            'color_subtitle'       => '#00BCFF',
            'color_info'           => '#B0BEC5',

            // Estilos del botón
            'btn_bg'               => '#00BCFF',
            'btn_color'            => '#050018',
            'btn_hover_bg'         => '#FF3600',
            'btn_hover_color'      => '#FFFFFF',
            'btn_radius'           => '8',
            'btn_padding_v'        => '12',
            'btn_padding_h'        => '24',
            'btn_width'            => 'auto',  // auto | full | fixed

            // Estilos de progreso
            'progress_animation'   => '1',  // 1=animada | 0=estática
            'progress_bg'          => '#07325A',
            'progress_fill'        => '#00BCFF',
            'progress_radius'      => '4',

            // Estilos de error
            'err_bg'               => '#FFECE6',
            'err_text_size'        => '12',
            'err_icon_size'        => '16',
            'err_close_color'      => '#7A1A00',
            'err_color'            => '#FFFFFF',
            'err_border'           => '#FF3600',
            'err_radius'           => '8',

            // Estilos de éxito
            'success_color'        => '#00BCFF',

            // Ícono
            'icon_color'           => '#00BCFF',
            'icon_size'            => 50,

            // Barra de progreso
            'progress_height'      => 3,

            // Lista de archivos
            'list_item_bg'         => '#F5F8FF',
            'list_item_border'     => '#D0DCE8',
            'list_item_color'      => '#020B31',
            'list_item_radius'     => 7,
        ];

        // Merge: existing values win, new keys get defaults
        $merged = array_merge( $defaults, $existing );
        // Limpiar nulls — evita PHP Deprecated en str_replace/strpos de WP
        array_walk_recursive( $merged, function( &$v ) {
            if ( $v === null ) $v = '';
        } );
        update_option( ACF7IC_PREFIX . 'global_settings', $merged );
    }
}
