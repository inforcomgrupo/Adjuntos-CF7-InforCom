<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ACF7IC_Notifications {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) self::$instance = new self();
        return self::$instance;
    }

    /**
     * Agrega una notificación
     */
    public static function add( $form_id, $form_title, $files ) {
        global $wpdb;

        $total_size = array_sum( array_column( $files, 'size' ) );
        $files_info = array_map( fn( $f ) => [
            'name'  => $f['original_name'],
            'saved' => $f['saved_name'],
            'size'  => $f['size'],
            'token' => $f['token'],
        ], $files );

        $wpdb->insert( $wpdb->prefix . 'acf7ic_notifications', [
            'form_id'    => intval( $form_id ),
            'form_title' => sanitize_text_field( $form_title ),
            'files'      => json_encode( $files_info ),
            'total_size' => intval( $total_size ),
            'ip_address' => sanitize_text_field( $_SERVER['REMOTE_ADDR'] ),
            'is_read'    => 0,
        ] );
    }

    /**
     * Cuenta notificaciones no leídas
     */
    public static function count_unread() {
        global $wpdb;
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}acf7ic_notifications WHERE is_read = 0" );
    }

    /**
     * Obtiene notificaciones
     */
    public static function get( $args = [] ) {
        global $wpdb;
        $defaults = [ 'per_page' => 20, 'page' => 1, 'filter' => 'all', 'form_id' => 0 ];
        $args     = wp_parse_args( $args, $defaults );

        $where = '1=1';
        $vals  = [];

        if ( $args['filter'] === 'unread' ) { $where .= ' AND is_read = 0'; }
        if ( $args['filter'] === 'read' )   { $where .= ' AND is_read = 1'; }
        if ( $args['form_id'] ) {
            $where .= ' AND form_id = %d';
            $vals[] = $args['form_id'];
        }

        $offset = ( $args['page'] - 1 ) * $args['per_page'];
        $sql    = "SELECT * FROM {$wpdb->prefix}acf7ic_notifications WHERE {$where} ORDER BY created_at DESC LIMIT %d OFFSET %d";
        $vals[] = $args['per_page'];
        $vals[] = $offset;

        $rows = $wpdb->get_results( $wpdb->prepare( $sql, $vals ) );
        foreach ( $rows as &$row ) {
            $row->files = json_decode( $row->files, true );
        }
        return $rows;
    }

    /**
     * Marca como leída(s)
     */
    public static function mark_read( $ids = [] ) {
        global $wpdb;
        if ( empty( $ids ) ) return;
        $ids_str = implode( ',', array_map( 'intval', $ids ) );
        $wpdb->query( "UPDATE {$wpdb->prefix}acf7ic_notifications SET is_read = 1 WHERE id IN ({$ids_str})" );
    }

    /**
     * Marca todas como leídas
     */
    public static function mark_all_read() {
        global $wpdb;
        $wpdb->query( "UPDATE {$wpdb->prefix}acf7ic_notifications SET is_read = 1" );
    }

    /**
     * Elimina notificaciones
     */
    public static function delete( $ids = [] ) {
        global $wpdb;
        if ( empty( $ids ) ) return;
        $ids_str = implode( ',', array_map( 'intval', $ids ) );
        $wpdb->query( "DELETE FROM {$wpdb->prefix}acf7ic_notifications WHERE id IN ({$ids_str})" );
    }

    public static function clear_all() {
        global $wpdb;
        $wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}acf7ic_notifications" );
    }
}
