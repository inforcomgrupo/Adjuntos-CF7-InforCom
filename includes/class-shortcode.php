<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ACF7IC_Shortcode {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        add_shortcode( 'acf7ic_uploader', [ $this, 'render' ] );

        // ── Tag de correo CF7: [acf7ic_links] ──
        // Usado dentro del cuerpo del email en CF7 para insertar los links de los archivos adjuntos.
        // Ejemplo en plantilla CF7: "Descarga tus archivos: [acf7ic_links]"
        add_filter( 'wpcf7_special_mail_tags', [ $this, 'mail_tag_links' ], 10, 4 );

        // ── Shortcode WordPress: [acf7ic_links form_id="123"] ──
        // Para usar en plantillas de correo de terceros (FluentCRM, MailPoet, etc.)
        // Lee el último envío guardado en log para el form_id indicado.
        add_shortcode( 'acf7ic_links', [ $this, 'shortcode_links' ] );
    }

    // ─────────────────────────────────────────────
    //  CF7 MAIL TAG: [acf7ic_links]
    //  Se evalúa en el momento del envío, cuando los archivos ya están finalizados.
    // ─────────────────────────────────────────────
    public function mail_tag_links( $output, $name, $html, $mail ) {
        if ( $name !== 'acf7ic_links' ) return $output;

        $files = ACF7IC_Uploader::get_instance()->get_finalized_files();
        if ( empty( $files ) ) return '';

        $cf7     = WPCF7_ContactForm::get_current();
        $form_id = $cf7 ? $cf7->id() : 0;
        $mode    = ACF7IC_Core::get_form_option( $form_id, 'email_mode', 'link' );

        $lines = [];
        foreach ( $files as $file ) {
            if ( in_array( $mode, [ 'link', 'both' ] ) ) {
                $url = ! empty( $file['local_url'] )
                    ? $file['local_url']
                    : ACF7IC_Security::get_file_url( $file );
                $lines[] = $file['original_name'] . ': ' . $url;
            }
            if ( ! empty( $file['drive_url'] ) ) {
                $lines[] = $file['original_name'] . ' (Drive): ' . $file['drive_url'];
            }
        }
        return implode( "\n", $lines );
    }

    // ─────────────────────────────────────────────
    //  WORDPRESS SHORTCODE: [acf7ic_links form_id="123" limit="10" sep="\n"]
    //  Para plantillas de correo externas. Lee el log más reciente del formulario.
    // ─────────────────────────────────────────────
    public function shortcode_links( $atts ) {
        $atts = shortcode_atts( [
            'form_id' => 0,
            'limit'   => 10,
            'sep'     => "\n",
            'format'  => 'text',  // text | html
        ], $atts, 'acf7ic_links' );

        $form_id = intval( $atts['form_id'] );
        $limit   = max( 1, intval( $atts['limit'] ) );

        // Intentar leer los archivos del último envío (si el shortcode se evalúa en el contexto del envío CF7)
        $files = ACF7IC_Uploader::get_instance()->get_finalized_files();

        // Si no hay archivos en memoria, leer del log (para correos enviados después del hecho)
        if ( empty( $files ) ) {
            $log_entries = ACF7IC_Log::get_entries( [
                'form_id' => $form_id,
                'limit'   => $limit,
                'orderby' => 'created_at',
                'order'   => 'DESC',
            ] );

            if ( empty( $log_entries ) ) return '';

            $lines = [];
            foreach ( $log_entries as $entry ) {
                $url = ! empty( $entry->file_url ) ? $entry->file_url : $entry->drive_url;
                if ( ! $url ) continue;
                if ( $atts['format'] === 'html' ) {
                    $lines[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $entry->file_name ) . '</a>';
                } else {
                    $lines[] = $entry->file_name . ': ' . $url;
                }
            }
            $sep = str_replace( '\n', "\n", $atts['sep'] );
            return implode( $sep, $lines );
        }

        // Hay archivos en memoria: generar links directamente
        $lines = [];
        foreach ( $files as $file ) {
            $url = ! empty( $file['local_url'] ) ? $file['local_url'] : ( $file['drive_url'] ?? '' );
            if ( ! $url ) continue;
            if ( $atts['format'] === 'html' ) {
                $lines[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $file['original_name'] ) . '</a>';
            } else {
                $lines[] = $file['original_name'] . ': ' . $url;
            }
        }
        $sep = str_replace( '\n', "\n", $atts['sep'] );
        return implode( $sep, $lines );
    }

    // ─────────────────────────────────────────────
    //  UPLOADER WIDGET SHORTCODE: [acf7ic_uploader form="123"]
    // ─────────────────────────────────────────────
    /**
     * [acf7ic_uploader form="123" field="archivos" required="true"]
     */
    public function render( $atts ) {
        $atts = shortcode_atts( [
            'form'     => 0,
            'field'    => 'acf7ic_files',
            'required' => 'false',
            'class'    => '',
        ], $atts, 'acf7ic_uploader' );

        $form_id  = intval( $atts['form'] );
        $required = filter_var( $atts['required'], FILTER_VALIDATE_BOOLEAN );

        ob_start();
        ?>
        <div class="acf7ic-standalone-wrapper <?php echo esc_attr( $atts['class'] ); ?>">
            <div class="acf7ic-uploader <?php echo $required ? 'required' : ''; ?>"
                 data-field="<?php echo esc_attr( $atts['field'] ); ?>"
                 data-required="<?php echo $required ? '1' : '0'; ?>"
                 data-form-id="<?php echo esc_attr( $form_id ); ?>"
                 data-standalone="1">
                <!-- Renderizado por uploader.js -->
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
