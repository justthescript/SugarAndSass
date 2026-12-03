<?php
// Runs when the plugin is deleted from Plugins > Installed Plugins (not on deactivate).
if (!defined('WP_UNINSTALL_PLUGIN')) exit;
global $wpdb;
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}sas_events");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}sas_orders");
foreach (['sas_insights_settings', 'sas_insights_salt', 'sas_insights_order_sync', 'sas_insights_db'] as $o) delete_option($o);
wp_clear_scheduled_hook('sas_insights_sync_orders');
wp_clear_scheduled_hook('sas_insights_purge');
