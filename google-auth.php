<?php
session_start();

$client_id = '1008573632941-6sedv6o792srcdgr8nrajta1foaor6pd.apps.googleusercontent.com';
// The correct path, since your files are in the "post" folder
$redirect_uri = urlencode('http://localhost/post/google-callback.php');
$scope = urlencode('email profile');
$state = bin2hex(random_bytes(8));
$_SESSION['oauth2state'] = $state;

$auth_url = "https://accounts.google.com/o/oauth2/v2/auth?" .
    "response_type=code" .
    "&client_id=$client_id" .
    "&redirect_uri=$redirect_uri" .
    "&scope=$scope" .
    "&state=$state";

header("Location: $auth_url");
exit;
?>