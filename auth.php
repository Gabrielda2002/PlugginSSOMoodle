<?php
defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/authlib.php');

class auth_plugin_sso extends auth_plugin_base {
    public function __construct() {
        $this->authtype = 'sso';
        $this->config = get_config('auth_sso');
    }

    public function user_login($username, $password) {
        return false;
    }

    public function can_change_password() {
        return false;
    }

    public function is_internal() {
        return false;
    }

    public function can_be_manually_set() {
        return true;
    }

    public function config_form($config, $err, $user_fields) {
        include(__DIR__ . '/settings.php');
    }

    public function process_config($config) {
        set_config('api_url', trim($config->api_url), 'auth_sso');
        set_config('timeout', trim($config->timeout), 'auth_sso');
        return true;
    }

}