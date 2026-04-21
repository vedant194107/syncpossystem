<?php
/**
 * Zomato Integration Configuration
 * This file contains the security credentials and settings for the Zomato POS API.
 */

define('ZOMATO_API_KEY', 'zom_82a3b4c5d6e7f8g9h0i1j2k3l4m5n6o7');
define('ZOMATO_TEST_STORE_ID', 'TEST_POS_ae9a39d6');

// Compatibility polyfill for servers that don't support getallheaders() (e.g. Nginx, FastCGI, InfinityFree)
if (!function_exists('getallheaders')) {
    function getallheaders() {
        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) == 'HTTP_') {
                $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
            }
        }
        return $headers;
    }
} // Static test ID

// Mapping for Zomato statuses to local statuses
$zomatoStatusMap = [
    'placed' => 'received',
    'confirmed' => 'preparing',
    'ready' => 'ready',
    'picked_up' => 'dispatched',
    'delivered' => 'settled',
    'cancelled' => 'cancelled'
];
