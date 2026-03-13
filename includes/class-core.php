<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ACF7IC_Core {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->load_textdomain();
        $this->init_components();
        $this->register_hooks();
    }

    private function load_textdomain() {
        load_plugin_textdomain( 'adjuntos-cf7-inforcom', false, dirname( plugin_basename( ACF7IC_FILE ) ) . '/languages' );
    }

    private function init_components() {
        ACF7IC_Migrator::maybe_upgrade();
        ACF7IC_CF7_Field::get_instance();
        ACF7IC_Uploader::get_instance();
        ACF7IC_Cron::get_instance();
        ACF7IC_Log::get_instance();
        ACF7IC_Notifications::get_instance();
        ACF7IC_Shortcode::get_instance();

        if ( is_admin() ) {
            ACF7IC_Admin::get_instance();
            ACF7IC_Setup_Wizard::get_instance();
        }
    }

    private function register_hooks() {
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_frontend' ] );
    }

    public function enqueue_frontend() {
        wp_enqueue_style(
            'acf7ic-frontend',
            ACF7IC_URL . 'assets/css/frontend.css',
            [],
            ACF7IC_VERSION
        );
        wp_enqueue_script(
            'acf7ic-uploader',
            ACF7IC_URL . 'assets/js/uploader.js',
            [ 'jquery' ],
            ACF7IC_VERSION,
            true
        );
        wp_localize_script( 'acf7ic-uploader', 'acf7ic', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'acf7ic_upload' ),
            'config'   => ACF7IC_Admin_Global::get_frontend_config(),
            'strings'  => ACF7IC_Admin_Global::get_strings(),
            'errors'   => ACF7IC_Admin_Global::get_error_messages(),
        ] );
    }

    public static function get_option( $key, $default = null ) {
        $options = get_option( ACF7IC_PREFIX . 'global_settings', [] );
        $val     = $options[ $key ] ?? null;
        // Nunca devolver null — usa el default para evitar PHP Deprecated en funciones de string
        return ( $val !== null ) ? $val : $default;
    }

    public static function get_form_option( $form_id, $key, $default = null ) {
        $options = get_post_meta( $form_id, ACF7IC_PREFIX . 'form_settings', true );
        if ( ! is_array( $options ) ) $options = [];
        // Si el formulario tiene config propia, úsala; si no, usa la global
        if ( isset( $options['use_global'] ) && $options['use_global'] ) {
            return self::get_option( $key, $default );
        }
        return isset( $options[ $key ] ) ? $options[ $key ] : self::get_option( $key, $default );
    }
}
