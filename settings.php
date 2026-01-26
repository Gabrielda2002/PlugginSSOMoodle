<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * SSO Authentication Plugin - Settings
 *
 * @package    auth_sso
 * @copyright  2025 Nordvital
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

if ($ADMIN->fulltree) {

    // API URL setting
    $settings->add(new admin_setting_configtext(
        'auth_sso/api_url',
        get_string('api_url', 'auth_sso'),
        get_string('api_url_desc', 'auth_sso'),
        'http://api.nordvitalips.com',
        PARAM_URL
    ));

    // Timeout setting
    $settings->add(new admin_setting_configtext(
        'auth_sso/timeout',
        get_string('timeout', 'auth_sso'),
        get_string('timeout_desc', 'auth_sso'),
        '10',
        PARAM_INT
    ));

    // Instructions
    $settings->add(new admin_setting_heading(
        'auth_sso/instructions',
        get_string('instructions', 'auth_sso'),
        get_string('instructions_desc', 'auth_sso')
    ));
}
