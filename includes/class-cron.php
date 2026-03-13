<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ACF7IC_Cron {

    private static $instance = null;
    const HOOK = 'acf7ic_cleanup_files';

    public static function get_instance() {
        if ( null === self::$instance ) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        add_action( self::HOOK, [ __CLASS__, 'run_cleanup' ] );
        // Programar si no está programado
        if ( ! wp_next_scheduled( self::HOOK ) ) {
            wp_schedule_event( time(), 'daily', self::HOOK );
        }
    }

    public static function run_cleanup() {
        $deleted = ACF7IC_Storage_Local::delete_expired_files();
        update_option( ACF7IC_PREFIX . 'last_cleanup', [
            'date'    => current_time( 'mysql' ),
            'deleted' => $deleted,
        ] );
    }

    public static function deactivate() {
        $timestamp = wp_next_scheduled( self::HOOK );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, self::HOOK );
        }
    }
}
