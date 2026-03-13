<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ACF7IC_Admin_Global {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) self::$instance = new self();
        return self::$instance;
    }

    public function render() {
        $options = get_option( ACF7IC_PREFIX . 'global_settings', [] );
        include ACF7IC_PATH . 'templates/admin/global-settings.php';
    }

    public static function ajax_save() {
        check_ajax_referer( 'acf7ic_admin', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $data    = $_POST['settings'] ?? [];
        $options = get_option( ACF7IC_PREFIX . 'global_settings', [] );

        // Sanitizar y guardar cada campo
        $options = self::sanitize_settings( $data, $options );
        update_option( ACF7IC_PREFIX . 'global_settings', $options );

        // Asegurar que la carpeta existe y está protegida
        $folder = $options['local_folder'] ?? 'adjuntos-cf7';
        ACF7IC_Storage_Local::ensure_folder();

        wp_send_json_success( [
            'message'     => '✓ Configuración global guardada',
            'folder_path' => ACF7IC_Storage_Local::get_folder_path(),
            'folder_url'  => ACF7IC_Storage_Local::get_folder_url(),
        ] );
    }

    public static function sanitize_settings( $data, $current = [] ) {
        // Almacenamiento
        $current['storage_local']       = ! empty( $data['storage_local'] );
        $current['storage_drive']       = ! empty( $data['storage_drive'] );
        $current['local_folder']        = sanitize_file_name( ! empty( $data['local_folder'] ) ? $data['local_folder'] : 'adjuntos-cf7' );
        $current['email_mode']          = in_array( $data['email_mode'] ?? '', ['link','attachment','both'] ) ? $data['email_mode'] : 'link';
        $current['auto_delete_enabled'] = ! empty( $data['auto_delete_enabled'] );
        $current['auto_delete_value']   = max( 1, intval( $data['auto_delete_value'] ?? 30 ) );
        $current['auto_delete_unit']    = in_array( $data['auto_delete_unit'] ?? '', ['days','weeks','months','never'] ) ? $data['auto_delete_unit'] : 'days';

        // Tipos de archivo
        $current['allowed_types'] = isset( $data['allowed_types'] ) && is_array( $data['allowed_types'] )
            ? array_map( 'sanitize_text_field', $data['allowed_types'] )
            : [ 'jpg', 'jpeg', 'png', 'pdf' ];

        // Límites
        $current['max_files']   = max( 1, intval( $data['max_files']   ?? 5 ) );
        $current['min_files']   = max( 1, intval( $data['min_files']   ?? 1 ) );
        $current['max_size_mb'] = max( 1, floatval( $data['max_size_mb'] ?? 10 ) );

        // Textos del campo
        $text_fields = [ 'txt_title','txt_subtitle','txt_btn','txt_drag_over','txt_uploading','txt_waiting','txt_done','txt_error_upload','txt_header_list','txt_separator','txt_email_link','txt_email_header' ];
        foreach ( $text_fields as $f ) {
            if ( isset( $data[ $f ] ) ) $current[ $f ] = sanitize_text_field( $data[ $f ] );
        }

        $current['show_limits_info'] = ! empty( $data['show_limits_info'] );
        $current['show_types_info']  = ! empty( $data['show_types_info'] );

        // Mensajes de error
        $error_fields = [ 'err_type','err_size','err_min','err_max','err_upload','err_required','err_duplicate','err_timeout' ];
        foreach ( $error_fields as $f ) {
            if ( isset( $data[ $f ] ) ) $current[ $f ] = sanitize_text_field( $data[ $f ] );
        }
        $current['err_position']       = in_array( $data['err_position'] ?? '', ['above','below','inside','float'] ) ? $data['err_position'] : 'below';
        $current['err_auto_close']     = ! empty( $data['err_auto_close'] );
        $current['err_auto_close_secs'] = max( 1, intval( $data['err_auto_close_secs'] ?? 5 ) );

        // Icono
        $current['icon_type']      = sanitize_text_field( $data['icon_type']      ?? 'default' );
        $current['icon_animation'] = sanitize_text_field( $data['icon_animation'] ?? 'none' );
        $current['icon_custom_url']= esc_url_raw( $data['icon_custom_url'] ?? '' );

        // Estilos del área — sanitizamos colores hex y valores numéricos
        $color_fields = [ 'area_bg','area_border_color','area_hover_bg','area_hover_border','color_title','color_subtitle','color_info','btn_bg','btn_color','btn_hover_bg','btn_hover_color','progress_bg','progress_fill','err_bg','err_color','err_border','success_color','icon_color','list_item_bg','list_item_border','list_item_color','err_close_color' ];
        foreach ( $color_fields as $f ) {
            if ( isset( $data[ $f ] ) ) $current[ $f ] = sanitize_text_field( $data[ $f ] );
        }

        $num_fields = [ 'area_border_width','area_border_radius','area_padding','area_min_height','area_margin_top','area_margin_bottom','btn_radius','btn_padding_v','btn_padding_h','progress_radius','progress_height','err_radius','icon_size','list_item_radius','err_text_size','err_icon_size' ];
        foreach ( $num_fields as $f ) {
            if ( isset( $data[ $f ] ) ) $current[ $f ] = intval( $data[ $f ] );
        }

        $current['area_border_style']    = in_array( $data['area_border_style'] ?? '', ['solid','dashed','dotted'] ) ? $data['area_border_style'] : 'dashed';
        $current['btn_width']            = in_array( $data['btn_width'] ?? '', ['auto','full','fixed'] ) ? $data['btn_width'] : 'auto';
        $current['btn_fixed_width']      = max( 50, intval( $data['btn_fixed_width'] ?? 200 ) );
        $current['area_hover_effect']    = in_array( $data['area_hover_effect'] ?? '', ['none','lift','glow','scale','border-glow'] ) ? $data['area_hover_effect'] : 'none';
        $current['btn_hover_effect']     = in_array( $data['btn_hover_effect'] ?? '', ['none','lift','scale','glow','ripple'] ) ? $data['btn_hover_effect'] : 'none';
        $current['progress_striped']     = ! empty( $data['progress_striped'] );
        $current['progress_stripe_color']= sanitize_text_field( $data['progress_stripe_color'] ?? 'rgba(255,255,255,0.25)' );
        $current['err_close_size']       = max( 8, intval( $data['err_close_size'] ?? 14 ) );
        $current['email_suppress_body']  = ! empty( $data['email_suppress_body'] );

        // Hover speed
        $current['area_hover_speed'] = max( 0, intval( $data['area_hover_speed'] ?? 250 ) );
        $current['btn_hover_speed']  = max( 0, intval( $data['btn_hover_speed']  ?? 200 ) );

        // Tipografía por elemento
        $typo_els = [ 'title', 'subtitle', 'info', 'sep', 'drag', 'btn', 'list', 'error' ];
        foreach ( $typo_els as $el ) {
            $current[ 'font_'   . $el ] = sanitize_text_field( $data[ 'font_'   . $el ] ?? '' );
            $current[ 'size_'   . $el ] = max( 0, intval( $data[ 'size_' . $el ] ?? 0 ) );
            $current[ 'weight_' . $el ] = in_array( intval( $data[ 'weight_' . $el ] ?? 400 ), [ 100,200,300,400,500,600,700,800,900 ] ) ? intval( $data[ 'weight_' . $el ] ) : 400;
            $current[ 'style_'  . $el ] = in_array( $data[ 'style_' . $el ] ?? 'normal', [ 'normal','italic','oblique' ] ) ? $data[ 'style_' . $el ] : 'normal';
        }

        // Asegurar que ningún valor sea null (evita PHP Deprecated en str_replace/strpos)
        array_walk_recursive( $current, function( &$v ) {
            if ( $v === null ) $v = '';
        } );

        return $current;
    }

    /**
     * Obtiene la config del frontend para pasarla a JS
     */
    public static function get_frontend_config( $form_id = 0 ) {
        if ( $form_id ) {
            $get = fn( $k, $d = null ) => ACF7IC_Core::get_form_option( $form_id, $k, $d );
        } else {
            $get = fn( $k, $d = null ) => ACF7IC_Core::get_option( $k, $d );
        }

        return [
            'maxFiles'     => $get( 'max_files', 5 ),
            'minFiles'     => $get( 'min_files', 0 ),
            'maxSizeMb'    => $get( 'max_size_mb', 10 ),
            'allowedTypes' => $get( 'allowed_types', ['jpg','png','pdf'] ),
            'storageLocal' => $get( 'storage_local', true ),
            'storageDrive' => $get( 'storage_drive', false ),
            'errPosition'  => $get( 'err_position', 'below' ),
            'errAutoClose' => $get( 'err_auto_close', false ),
            'errAutoCloseSecs' => $get( 'err_auto_close_secs', 5 ),
            'iconType'     => $get( 'icon_type', 'default' ),
            'iconAnim'     => $get( 'icon_animation', 'none' ),
            'iconUrl'      => $get( 'icon_custom_url', '' ),
            'showLimits'       => $get( 'show_limits_info', true ),
            'emailSuppressBody' => $get( 'email_suppress_body', false ),
            'showTypes'    => $get( 'show_types_info', true ),
            'separator'    => $get( 'txt_separator', '|' ),
            'styles'       => [
                'areaBg'          => $get( 'area_bg', '#020B31' ),
                'areaBorderColor' => $get( 'area_border_color', '#07325A' ),
                'areaBorderStyle' => $get( 'area_border_style', 'dashed' ),
                'areaBorderWidth' => $get( 'area_border_width', 2 ),
                'areaBorderRadius'=> $get( 'area_border_radius', 12 ),
                'areaPadding'     => $get( 'area_padding', 40 ),
                'areaHoverBg'     => $get( 'area_hover_bg', '#07325A' ),
                'areaHoverBorder' => $get( 'area_hover_border', '#00BCFF' ),
                'areaMinHeight'   => $get( 'area_min_height', 200 ),
                'colorTitle'      => $get( 'color_title', '#FFFFFF' ),
                'colorSubtitle'   => $get( 'color_subtitle', '#00BCFF' ),
                'colorInfo'       => $get( 'color_info', '#B0BEC5' ),
                'btnBg'           => $get( 'btn_bg', '#00BCFF' ),
                'btnColor'        => $get( 'btn_color', '#050018' ),
                'btnHoverBg'      => $get( 'btn_hover_bg', '#FF3600' ),
                'btnHoverColor'   => $get( 'btn_hover_color', '#FFFFFF' ),
                'btnRadius'       => $get( 'btn_radius', 8 ),
                'btnPaddingV'     => $get( 'btn_padding_v', 12 ),
                'btnPaddingH'     => $get( 'btn_padding_h', 24 ),
                'btnWidth'        => $get( 'btn_width', 'auto' ),
                'progressBg'      => $get( 'progress_bg', '#07325A' ),
                'progressFill'    => $get( 'progress_fill', '#00BCFF' ),
                'progressRadius'  => $get( 'progress_radius', 4 ),
                'errBg'           => $get( 'err_bg', '#FFECE6' ),
                'errColor'        => $get( 'err_color', '#7A1A00' ),
                'errBorder'       => $get( 'err_border', '#FF3600' ),
                'errRadius'       => $get( 'err_radius', 8 ),
                'errTextSize'     => $get( 'err_text_size', 12 ),
                'errIconSize'     => $get( 'err_icon_size', 16 ),
                'errCloseColor'   => $get( 'err_close_color', '#7A1A00' ),
                'successColor'    => $get( 'success_color', '#00BCFF' ),
                'iconColor'       => $get( 'icon_color', '#00BCFF' ),
                'iconSize'        => $get( 'icon_size', 50 ),
                'progressHeight'  => $get( 'progress_height', 3 ),
                'progressAnimation'  => $get( 'progress_animation', '1' ),
                'progressStriped'    => $get( 'progress_striped', false ),
                'progressStripeColor'=> $get( 'progress_stripe_color', 'rgba(255,255,255,0.25)' ),
                'btnFixedWidth'      => $get( 'btn_fixed_width', 200 ),
                'areaHoverEffect'    => $get( 'area_hover_effect', 'none' ),
                'btnHoverEffect'     => $get( 'btn_hover_effect', 'none' ),
                'errCloseSize'       => $get( 'err_close_size', 14 ),
                'listItemBg'      => $get( 'list_item_bg', '#F5F8FF' ),
                'listItemBorder'  => $get( 'list_item_border', '#D0DCE8' ),
                'listItemColor'   => $get( 'list_item_color', '#020B31' ),
                'listItemRadius'  => $get( 'list_item_radius', 7 ),
                'areaHoverSpeed'  => $get( 'area_hover_speed', 250 ),
                'btnHoverSpeed'   => $get( 'btn_hover_speed',  200 ),
                // Tipografía
                'fontTitle'    => $get( 'font_title',    '' ),  'sizeTitle'    => $get( 'size_title',    0 ),  'weightTitle'    => $get( 'weight_title',    400 ),  'styleTitle'    => $get( 'style_title',    'normal' ),
                'fontSubtitle' => $get( 'font_subtitle', '' ),  'sizeSubtitle' => $get( 'size_subtitle', 0 ),  'weightSubtitle' => $get( 'weight_subtitle', 400 ),  'styleSubtitle' => $get( 'style_subtitle', 'normal' ),
                'fontInfo'     => $get( 'font_info',     '' ),  'sizeInfo'     => $get( 'size_info',     0 ),  'weightInfo'     => $get( 'weight_info',     400 ),  'styleInfo'     => $get( 'style_info',     'normal' ),
                'fontSep'      => $get( 'font_sep',      '' ),  'sizeSep'      => $get( 'size_sep',      0 ),  'weightSep'      => $get( 'weight_sep',      400 ),  'styleSep'      => $get( 'style_sep',      'normal' ),
                'fontDrag'     => $get( 'font_drag',     '' ),  'sizeDrag'     => $get( 'size_drag',     0 ),  'weightDrag'     => $get( 'weight_drag',     400 ),  'styleDrag'     => $get( 'style_drag',     'normal' ),
                'fontBtn'      => $get( 'font_btn',      '' ),  'sizeBtn'      => $get( 'size_btn',      0 ),  'weightBtn'      => $get( 'weight_btn',      400 ),  'styleBtn'      => $get( 'style_btn',      'normal' ),
                'fontList'     => $get( 'font_list',     '' ),  'sizeList'     => $get( 'size_list',     0 ),  'weightList'     => $get( 'weight_list',     400 ),  'styleList'     => $get( 'style_list',     'normal' ),
                'fontError'    => $get( 'font_error',    '' ),  'sizeError'    => $get( 'size_error',    0 ),  'weightError'    => $get( 'weight_error',    400 ),  'styleError'    => $get( 'style_error',    'normal' ),
            ],
        ];
    }

    /**
     * Textos para el frontend
     */
    public static function get_strings( $form_id = 0 ) {
        $get = $form_id
            ? fn( $k, $d = '' ) => ACF7IC_Core::get_form_option( $form_id, $k, $d )
            : fn( $k, $d = '' ) => ACF7IC_Core::get_option( $k, $d );

        return [
            'title'       => $get( 'txt_title',       'Arrastra tus archivos aquí' ),
            'subtitle'    => $get( 'txt_subtitle',    'o haz clic para seleccionar' ),
            'btn'         => $get( 'txt_btn',         'Selecciona tus archivos' ),
            'dragOver'    => $get( 'txt_drag_over',   '¡Suelta aquí!' ),
            'uploading'   => $get( 'txt_uploading',   'Subiendo...' ),
            'waiting'     => $get( 'txt_waiting',     'En espera...' ),
            'done'        => $get( 'txt_done',        'Listo ✓' ),
            'errUpload'   => $get( 'txt_error_upload','Error al subir' ),
            'headerList'  => $get( 'txt_header_list', 'Archivos adjuntos' ),
            'separator'   => $get( 'txt_separator',   '|' ),
        ];
    }

    /**
     * Mensajes de error para el frontend
     */
    public static function get_error_messages( $form_id = 0 ) {
        $get = $form_id
            ? fn( $k, $d = '' ) => ACF7IC_Core::get_form_option( $form_id, $k, $d )
            : fn( $k, $d = '' ) => ACF7IC_Core::get_option( $k, $d );

        return [
            'type'      => $get( 'err_type',     'El archivo "{archivo}" no está permitido. Solo se aceptan: {tipos}' ),
            'size'      => $get( 'err_size',     'El archivo "{archivo}" supera el tamaño máximo de {maximo}MB' ),
            'min'       => $get( 'err_min',      'Debes adjuntar al menos {minimo} archivo(s)' ),
            'max'       => $get( 'err_max',      'Solo puedes adjuntar un máximo de {maximo} archivo(s)' ),
            'upload'    => $get( 'err_upload',   'Error al subir "{archivo}". Intenta nuevamente' ),
            'required'  => $get( 'err_required', 'Este campo es obligatorio' ),
            'duplicate' => $get( 'err_duplicate','El archivo "{archivo}" ya fue agregado' ),
            'timeout'   => $get( 'err_timeout',  'Tiempo de espera agotado para "{archivo}"' ),
        ];
    }
}
