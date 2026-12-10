<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists(__DIR__ . '/config/google.php')) {
    require_once __DIR__ . '/config/google.php';
} else {
    define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '');
    define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
    define('GOOGLE_REDIRECT_URI', getenv('GOOGLE_REDIRECT_URI') ?: '');
}
require_once __DIR__ . '/src/User.php';

// 1. Handle user cancellation or OAuth error
if (isset($_GET['error'])) {
    $_SESSION['auth_error'] = 'Google sign-in was canceled or denied.';
    header('Location: login.php');
    exit;
}

// 2. Verify OAuth state parameter to prevent CSRF
$returnedState = $_GET['state'] ?? '';
$expectedState = $_SESSION['oauth_state'] ?? '';
unset($_SESSION['oauth_state']);

if ($returnedState === '' || $expectedState === '' || !hash_equals($expectedState, $returnedState)) {
    $_SESSION['auth_error'] = 'Invalid OAuth state token. Please try signing in with Google again.';
    header('Location: login.php');
    exit;
}

$code = $_GET['code'] ?? '';
if ($code === '') {
    $_SESSION['auth_error'] = 'Missing authorization code from Google.';
    header('Location: login.php');
    exit;
}

// 3. Exchange authorization code for access token via cURL
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
    CURLOPT_POSTFIELDS     => http_build_query([
        'code'          => $code,
        'client_id'     => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri'  => GOOGLE_REDIRECT_URI,
        'grant_type'    => 'authorization_code',
    ]),
]);
$tokenRaw = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$tokenData = json_decode((string) $tokenRaw, true);
if ($httpCode !== 200 || empty($tokenData['access_token'])) {
    $_SESSION['auth_error'] = 'Failed to verify Google authorization code.';
    header('Location: login.php');
    exit;
}

// 4. Fetch authenticated Google user profile
$userCh = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
curl_setopt_array($userCh, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $tokenData['access_token']],
]);
$profileRaw  = curl_exec($userCh);
$profileCode = curl_getinfo($userCh, CURLINFO_HTTP_CODE);
curl_close($userCh);

$profile = json_decode((string) $profileRaw, true);
if ($profileCode !== 200 || empty($profile['sub']) || empty($profile['email'])) {
    $_SESSION['auth_error'] = 'Could not retrieve profile details from Google.';
    header('Location: login.php');
    exit;
}

$googleId = (string) $profile['sub'];
$email    = trim((string) $profile['email']);
$name     = trim((string) ($profile['name'] ?? explode('@', $email)[0]));

// 5. Find/create user in MySQL and start authenticated session
$userModel = new User();
$result = $userModel->findOrCreateGoogleUser($googleId, $email, $name);

if (!$result['success']) {
    $_SESSION['auth_error'] = 'Could not sign in with Google account.';
    header('Location: login.php');
    exit;
}

$user = $result['user'];
session_regenerate_id(true);
$_SESSION['user_id']    = (int) $user['id'];
$_SESSION['user_name']  = $user['name'];
$_SESSION['student_id'] = $user['student_id'] ?? '';
$_SESSION['dark_mode']  = !empty($user['dark_mode']) ? 1 : 0;

// If new Google user hasn't added Student ID or Phone yet, send them to Profile
if (empty($user['student_id']) || empty($user['phone'])) {
    $_SESSION['profile_notice'] = 'Welcome! Please add your Student ID and phone number so fellow riders can contact you.';
    header('Location: profile.php');
    exit;
}

header('Location: home.php');
exit;