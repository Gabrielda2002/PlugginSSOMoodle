<?php
/**
 * SSO Login Handler
 * Validates token with API and logs user into Moodle
 */

require_once('../../config.php');

// Get token from URL
$token = optional_param('token', '', PARAM_RAW);

if (empty($token)) {
    echo "error_no_token", 'auth_sso';
}

// Get API URL from config
$api_url = get_config('auth_sso', 'api_url');
$timeout = get_config('auth_sso', 'timeout') ?: 10;

// // DEBUG: Mostrar valor de api_url
// echo "<pre>";
// echo "DEBUG INFO:\n";
// echo "api_url value: ";
// var_dump($api_url);
// echo "\ntimeout value: ";
// var_dump($timeout);
// echo "\napi_url is empty?: " . (empty($api_url) ? 'YES' : 'NO');
// echo "</pre>";
// die(); // Detener ejecución para ver el debug

if (empty($api_url)) {
    echo "error_no_api_url", 'auth_sso', $api_url;
}

// Validate token with API (usando GET)
$ch = curl_init();
$url = rtrim($api_url, '/') . '/api/v1/moodle/validate-sso?token=' . urlencode($token);
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
curl_close($ch);

if ($http_code !== 200 || empty($response)) {
    die("Error: Invalid token or API error (HTTP $http_code)");
}

$apiResponse = json_decode($response, true);

// Verificar que la respuesta sea válida y contenga los datos del usuario
if (!$apiResponse || !isset($apiResponse['valid']) || !$apiResponse['valid']) {
    die("Error: Invalid token - API returned invalid response");
}

if (!isset($apiResponse['user']) || !isset($apiResponse['user']['email'])) {
    die("Error: Invalid response structure - missing user data");
}

// Extraer datos del usuario desde la estructura correcta
$userData = $apiResponse['user'];

// Check if user exists
$user = $DB->get_record('user', ['email' => $userData['email'], 'deleted' => 0]);

if (!$user) {   
    // Create new user
    $user = new stdClass();
    $user->auth = 'sso';
    $user->confirmed = 1;
    $user->mnethostid = $CFG->mnet_localhost_id;
    $user->email = $userData['email'];
    $user->username = $userData['username'] ?? strtolower(str_replace(['@', '.', ' '], '', $userData['email']));
    $user->firstname = $userData['firstname'];
    $user->lastname = $userData['lastname'];
    $user->idnumber = $userData['username'] ?? '';
    $user->timecreated = time();
    $user->timemodified = time();
    $user->lastlogin = time();
    $user->description = "Created via SSO login";
    
    // Create user
    $user->id = $DB->insert_record('user', $user);
    
    if (!$user->id) {
        die("Error: Could not create user in database");
    }
    
    // Asignar rol por defecto (Student = rol 5 en el contexto del sistema)
    $systemcontext = context_system::instance();
    $roleid = 5; // 5 = Student (rol por defecto)
    
    // Si tu API devuelve el rol, podrías hacer un mapeo:
    // if (isset($userData['role'])) {
    //     $rolemap = [
    //         'Administrador' => 1,  // Manager
    //         'Profesor' => 3,       // Teacher
    //         'Estudiante' => 5      // Student
    //     ];
    //     $roleid = $rolemap[$userData['role']] ?? 5;
    // }
    
    role_assign($roleid, $user->id, $systemcontext->id);
    
} else {
    // Update existing user info
    $user->firstname = $userData['firstname'];
    $user->lastname = $userData['lastname'];
    $user->timemodified = time();
    $DB->update_record('user', $user);
}

// Complete the login
complete_user_login($user);

// Redirect to Moodle dashboard
redirect($CFG->wwwroot . '/my/');