<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ACF7IC_Log {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) self::$instance = new self();
        return self::$instance;
    }

    /**
     * Agrega una entrada al log
     */
    public static function add( $data ) {
        global $wpdb;
        $wpdb->insert( $wpdb->prefix . 'acf7ic_log', [
            'form_id'     => intval( $data['form_id'] ),
            'form_title'  => sanitize_text_field( $data['form_title'] ),
            'field_name'  => sanitize_text_field( $data['field_name'] ),
            'file_name'   => sanitize_text_field( $data['file_name'] ),
            'file_saved'  => sanitize_text_field( $data['file_saved'] ),
            'file_size'   => intval( $data['file_size'] ),
            'destination' => sanitize_text_field( $data['destination'] ),
            'file_url'    => esc_url_raw( $data['file_url'] ),
            'drive_url'   => esc_url_raw( $data['drive_url'] ?? '' ),
            'ip_address'  => sanitize_text_field( $data['ip_address'] ),
            'token'       => sanitize_text_field( $data['token'] ),
            'expires_at'  => $data['expires_at'] ?? null,
        ] );
        return $wpdb->insert_id;
    }

    /**
     * Obtiene entradas del log con filtros
     */
    public static function get( $args = [] ) {
        global $wpdb;

        $defaults = [
            'form_id'     => 0,
            'destination' => '',
            'date_from'   => '',
            'date_to'     => '',
            'per_page'    => 20,
            'page'        => 1,
            'orderby'     => 'created_at',
            'order'       => 'DESC',
        ];
        $args  = wp_parse_args( $args, $defaults );
        $where = [ '1=1' ];
        $vals  = [];

        if ( $args['form_id'] ) {
            $where[] = 'form_id = %d';
            $vals[]  = $args['form_id'];
        }
        if ( $args['destination'] ) {
            $where[] = 'destination = %s';
            $vals[]  = $args['destination'];
        }
        if ( $args['date_from'] ) {
            $where[] = 'DATE(created_at) >= %s';
            $vals[]  = $args['date_from'];
        }
        if ( $args['date_to'] ) {
            $where[] = 'DATE(created_at) <= %s';
            $vals[]  = $args['date_to'];
        }

        $offset    = ( $args['page'] - 1 ) * $args['per_page'];
        $where_sql = implode( ' AND ', $where );
        $order_sql = sanitize_sql_orderby( $args['orderby'] . ' ' . $args['order'] ) ?: 'created_at DESC';

        $sql = "SELECT * FROM {$wpdb->prefix}acf7ic_log WHERE {$where_sql} ORDER BY {$order_sql} LIMIT %d OFFSET %d";
        $vals[] = $args['per_page'];
        $vals[] = $offset;

        return $wpdb->get_results( empty( $vals ) ? $sql : $wpdb->prepare( $sql, $vals ) );
    }

    /**
     * Cuenta el total de entradas con filtros
     */
    public static function count( $args = [] ) {
        global $wpdb;
        $where = '1=1';
        $vals  = [];

        if ( ! empty( $args['form_id'] ) ) {
            $where .= ' AND form_id = %d';
            $vals[] = $args['form_id'];
        }

        $sql = "SELECT COUNT(*) FROM {$wpdb->prefix}acf7ic_log WHERE {$where}";
        return (int) $wpdb->get_var( empty( $vals ) ? $sql : $wpdb->prepare( $sql, $vals ) );
    }

    /**
     * Elimina entradas del log
     */
    public static function delete( $ids = [] ) {
        global $wpdb;
        if ( empty( $ids ) ) return;
        $ids_str = implode( ',', array_map( 'intval', $ids ) );
        $wpdb->query( "DELETE FROM {$wpdb->prefix}acf7ic_log WHERE id IN ({$ids_str})" );
    }

    /**
     * Limpia todo el log
     */
    public static function clear_all() {
        global $wpdb;
        $wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}acf7ic_log" );
    }
}
