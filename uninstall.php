<?php
// uninstall.php — Solo se ejecuta cuando el usuario elimina el plugin desde WordPress
if (!defined('WP_UNINSTALL_PLUGIN')) exit;

global $wpdb;

// Eliminar tablas
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}acf7ic_log");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}acf7ic_notifications");

// Eliminar opciones
$options = $wpdb->get_col("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'acf7ic_%'");
foreach ($options as $opt) delete_option($opt);

// Eliminar meta de formularios
$wpdb->delete($wpdb->postmeta, ['meta_key' => 'acf7ic_form_settings']);
