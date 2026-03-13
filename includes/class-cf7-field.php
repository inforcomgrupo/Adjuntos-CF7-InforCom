<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ACF7IC_CF7_Field {

    private static $instance    = null;
    private static $mail_done   = false; // Evita doble ejecución de add_to_mail

    public static function get_instance() {
        if ( null === self::$instance ) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        add_action( 'wpcf7_init',          [ $this, 'register_tag' ] );
        add_filter( 'wpcf7_editor_panels', [ $this, 'add_editor_panel' ] );
        // Hooks de envío: se registran UNA SOLA VEZ en el constructor
        add_action( 'wpcf7_before_send_mail', [ $this, 'process_on_submit' ], 10, 3 );
        add_filter( 'wpcf7_mail_components',  [ $this, 'add_to_mail' ],       10, 3 );
    }

    public function register_tag() {
        wpcf7_add_form_tag(
            [ 'adjunto_cf7', 'adjunto_cf7*' ],
            [ $this, 'render_field' ],
            [ 'name-attr' => true ]
        );
        // Bypass validación nativa CF7 para NUESTRO tipo de tag
        add_filter( 'wpcf7_validate_adjunto_cf7',  [ $this, 'validate_field' ], 10, 2 );
        add_filter( 'wpcf7_validate_adjunto_cf7*', [ $this, 'validate_field' ], 10, 2 );
    }

    public function render_field( $tag ) {
        $tag  = new WPCF7_FormTag( $tag );
        $name = $tag->name;
        ob_start();
        // Obtener el ID del formulario actual
        $cf7     = WPCF7_ContactForm::get_current();
        $fid     = $cf7 ? $cf7->id() : 0;
        // Config específica de este formulario
        $config  = ACF7IC_Admin_Global::get_frontend_config( $fid );
        $strings = ACF7IC_Admin_Global::get_strings( $fid );
        $errors  = ACF7IC_Admin_Global::get_error_messages( $fid );
        ?>
        <span class="wpcf7-form-control-wrap acf7ic-wrap" data-name="<?php echo esc_attr( $name ); ?>">
            <div class="acf7ic-uploader <?php echo $tag->is_required() ? 'required' : ''; ?>"
                 data-field="<?php echo esc_attr( $name ); ?>"
                 data-required="<?php echo $tag->is_required() ? '1' : '0'; ?>"
                 data-form-id="<?php echo $fid; ?>"
                 data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>"
                 data-strings="<?php echo esc_attr( wp_json_encode( $strings ) ); ?>"
                 data-errors="<?php echo esc_attr( wp_json_encode( $errors ) ); ?>">
            </div>
            <input type="hidden"
                   name="<?php echo esc_attr( $name ); ?>"
                   class="acf7ic-hidden-input"
                   value="" />
        </span>
        <?php
        return ob_get_clean();
    }

    public function validate_field( $result, $tag ) {
        $tag  = new WPCF7_FormTag( $tag );
        $name = $tag->name;

        // Fuente primaria: sesión por IP
        $uploaded = ACF7IC_Uploader::get_session_files( $name );

        // Fallback: tokens enviados en el hidden input (POST)
        // Necesario en entornos con proxy/CDN donde REMOTE_ADDR puede diferir
        // entre la petición AJAX de subida y la petición POST del submit de CF7.
        if ( empty( $uploaded ) ) {
            $raw_tokens = sanitize_text_field( $_POST[ $name ] ?? '' );
            if ( ! empty( $raw_tokens ) ) {
                $tokens   = array_filter( array_map( 'trim', explode( ',', $raw_tokens ) ) );
                $uploaded = ACF7IC_Uploader::get_files_by_tokens( $tokens );
            }
        }

        $count = count( $uploaded );

        // Validar campo requerido
        if ( $tag->is_required() && $count === 0 ) {
            $result->invalidate( $tag, ACF7IC_Core::get_option( 'err_required', 'Este campo es obligatorio' ) );
            return $result;
        }

        // Validar mínimo de archivos SOLO si el usuario ya subió algo
        if ( $count > 0 ) {
            $min = (int) ACF7IC_Core::get_option( 'min_files', 1 );
            if ( $min > 1 && $count < $min ) {
                $msg = str_replace( '{minimo}', $min, ACF7IC_Core::get_option( 'err_min', 'Mínimo {minimo} archivo(s)' ) );
                $result->invalidate( $tag, $msg );
            }
        }

        return $result;
    }

    public function process_on_submit( $contact_form, &$abort, $submission ) {
        // Resetear flag para este envío
        self::$mail_done = false;
        ACF7IC_Uploader::get_instance()->finalize_upload( $contact_form );
    }

    /**
     * Agrega archivos al email.
     * CF7 llama este filtro DOS veces si mail_2 está activo.
     * Detectamos si es mail o mail_2 por la propiedad del objeto $mail.
     */
    public function add_to_mail( $components, $contact_form, $mail ) {
        // $mail es un objeto WPCF7_Mail. Si tiene un "name" distinto de "mail", es mail_2 → saltar.
        if ( is_object( $mail ) && method_exists( $mail, 'name' ) && $mail->name() !== 'mail' ) {
            return $components;
        }
        // Fallback: bandera por si acaso
        if ( self::$mail_done ) return $components;
        self::$mail_done = true;

        $files = ACF7IC_Uploader::get_instance()->get_finalized_files();
        if ( empty( $files ) ) return $components;

        $form_id         = $contact_form->id();
        $mode            = ACF7IC_Core::get_form_option( $form_id, 'email_mode', 'link' );
        $suppress_body   = ACF7IC_Core::get_form_option( $form_id, 'email_suppress_body', false );
        $link_text       = ACF7IC_Core::get_form_option( $form_id, 'txt_email_link', 'Ver archivo' );
        $header          = ACF7IC_Core::get_form_option( $form_id, 'txt_email_header', 'Archivos adjuntos:' );

        // Detectar si el template del correo usa [acf7ic_links] — si es así, suprimir el cuerpo automático
        $mail_body = $components['body'] ?? '';
        $shortcode_used = ( strpos( $mail_body, '[acf7ic_links]' ) !== false );

        $body_lines = [];
        if ( ! $suppress_body && ! $shortcode_used ) {
            $body_lines[] = "\n\n" . $header;
        }

        foreach ( $files as $file ) {
            // Adjunto físico (modo attachment o both) — SIEMPRE se adjunta independiente del suppress
            if ( in_array( $mode, [ 'attachment', 'both' ] ) ) {
                if ( ! empty( $file['local_path'] ) && file_exists( $file['local_path'] ) ) {
                    if ( ! isset( $components['attachments'] ) || ! is_array( $components['attachments'] ) ) {
                        $components['attachments'] = [];
                    }
                    $components['attachments'][] = $file['local_path'];
                }
            }

            // Link en cuerpo — solo si no está suprimido y no se usa shortcode
            if ( ! $suppress_body && ! $shortcode_used ) {
                if ( in_array( $mode, [ 'link', 'both' ] ) ) {
                    $url = ! empty( $file['local_url'] )
                        ? $file['local_url']
                        : ACF7IC_Security::get_file_url( $file );
                    $body_lines[] = '- ' . $file['original_name'] . "\n  " . $link_text . ': ' . $url;
                } else {
                    $body_lines[] = '- ' . $file['original_name'] . ' (adjunto al correo)';
                }

                if ( ! empty( $file['drive_url'] ) ) {
                    $body_lines[] = '  Drive: ' . $file['drive_url'];
                }
            }
        }

        if ( ! empty( $body_lines ) ) {
            $components['body'] .= implode( "\n", $body_lines );
        }
        return $components;
    }

    public function add_editor_panel( $panels ) {
        $panels['acf7ic-panel'] = [
            'title'    => 'Adjuntos CF7',
            'callback' => [ $this, 'render_editor_panel' ],
        ];
        return $panels;
    }

    public function render_editor_panel( $post ) {
        $form_id = $post->id();
        ?>
        <div style="padding:18px">
            <h2 style="color:#07325A;font-size:15px;margin-top:0">⚙️ Adjuntos CF7 - InforCom</h2>
            <p>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acf7ic-forms&form_id=' . $form_id ) ); ?>"
                   class="button button-primary" target="_blank">
                    📋 Configurar este formulario
                </a>
            </p>
            <table style="border-collapse:collapse;margin-top:8px;font-size:13px">
                <tr><td style="padding:3px 12px 3px 0;font-weight:600;color:#07325A">Opcional:</td><td><code>[adjunto_cf7 nombre-campo]</code></td></tr>
                <tr><td style="padding:3px 12px 3px 0;font-weight:600;color:#07325A">Requerido:</td><td><code>[adjunto_cf7* nombre-campo]</code></td></tr>
            </table>
        </div>
        <?php
    }
}
