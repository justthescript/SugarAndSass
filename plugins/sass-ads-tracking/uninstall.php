<?php
// Runs when the plugin is deleted from Plugins > Installed Plugins (not on deactivate).
if (!defined('WP_UNINSTALL_PLUGIN')) exit;
delete_option('sas_ads_settings');
delete_option('sas_ads_since');
