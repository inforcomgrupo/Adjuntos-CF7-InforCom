<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ACF7I_Settings_Global {

    public function render() {
        $settings   = get_option( 'acf7i_settings', array() );
        $active_tab = sanitize_key( $_GET['tab'] ?? 'apariencia' );

        // Wrapper de settings para las vistas parciales
        $settings_obj = new ACF7I_Settings_Wrapper( $settings );
        $settings     = $settings_obj; // alias para los partials

        require_once ACF7I_PLUGIN_DIR . 'admin/views/settings-global.php';
    }
}

/**
 * Wrapper simple para acceder a settings desde los partials
 */
class ACF7I_Settings_Wrapper {

    private $data;

    public function __construct( $data ) {
        $this->data = is_array( $data ) ? $data : array();
    }

    public function get( $key, $default = '' ) {
        return $this->data[ $key ] ?? $default;
    }

    public function get_settings() {
        return $this->data;
    }

    public function get_tabs_list() {
        return array(
            'apariencia'     => array( 'icon' => '🎨', 'label' => 'Apariencia' ),
            'textos'         => array( 'icon' => '✏️',  'label' => 'Textos' ),
            'archivos'       => array( 'icon' => '📁', 'label' => 'Archivos' ),
            'errores'        => array( 'icon' => '❌', 'label' => 'Errores y Mensajes' ),
            'correo'         => array( 'icon' => '📧', 'label' => 'Correo' ),
            'almacenamiento' => array( 'icon' => '💾', 'label' => 'Almacenamiento' ),
        );
    }
}