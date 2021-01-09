<?php

// CONTACT FORM
// ============
//
// Based on the Contact-Form of The Hugo Zen theme.
// See: https://github.com/frjo/hugo-theme-zen#contact-form
//
// 1. Copy this file, i.e. `themes/hugo-coder/php/contact.php`,
//    to `static/php/contact.php`.
//
// 2. In the copied file, adjust the variable `$address` to your own e-mail
//    address. You can also change the mail subject prefix by adjusting the
//    variable `$prefix`. The prefix will be placed in square braces, such that
//    the complete subject may look like: `[Website feedback] Some subject`.
//
// 3. Add the shortcode `{{< contact >}}` to a page, e.g. `content/contact.md`.
//
// 4. If you use reCAPTCHA, uncomment `$secret` and paste in your secret-key. In
//    your configuration file (config.toml, config.yaml or config.json) add the
//    key `reCAPTCHA = "..."` with your site-key under the `params` sections.

// set the e-mail address to which the message should be sent to
$address = 'info@example.com';

// set the subject prefix (will be placed in sqare brackets)
$prefix = 'Website feedback';

// set the reCAPTCHA secret key and uncomment (optional)
//$secret = '...';


// DO NOT EDIT ANYTHING BELOW, UNLESS YOU KNOW WHAT YOU ARE DOING


// check that referer is local server
if (!isset($_SERVER['HTTP_REFERER']) || (parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST) != $_SERVER['SERVER_NAME'])) {
    exit;
}

// url of form (for redirect)
$form_url = strtok($_SERVER['HTTP_REFERER'], '?');

// check if this is a post request
if ($_SERVER['REQUEST_METHOD'] != 'POST' || empty($_POST)) {
    _redirect($form_url);
}

// check captcha
if (!_check_recaptcha($secret, $_POST['g-recaptcha-response'], $_SERVER['REMOTE_ADDR'])) {
    _redirect($form_url);
}

// check if fake url was provided (honeypot)
if (!empty($_POST['url'])) {
    _redirect($form_url);
}

// check if e-mail address was provided and is valid
if (!empty($_POST['email']) && (bool)filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL)) {
    $email = trim($_POST['email']);
}
else {
    _redirect($form_url);
}

// check if name was provided
if (!empty($_POST['name'])) {
    $name = _clean_encode_text($_POST['name']);
}
else {
    _redirect($form_url);
}

// check if subject was provided (optional)
if (!empty($_POST['subject'])) {
    $subject = _clean_encode_text("[$prefix] " . $_POST['subject']);
}
else {
    $subject = _clean_encode_text("[$prefix] No subject provided");
}

// check if message was provided
if (!empty($_POST['message'])) {
    $message = chunk_split(base64_encode($_POST['message']));
}
else {
    _redirect($form_url);
}

// construct the mail with headers
$headers = [
    'Sender'                    => $address,
    'From'                      => "$name <$address>",
    'Reply-To'                  => "$name <$email>",
    'MIME-Version'              => '1.0',
    'Content-Type'              => 'text/plain; charset=utf-8',
    'Content-Transfer-Encoding' => 'base64',
    'X-Mailer'                  => 'Hugo - Coder',
];

// send mail
$success = @mail($address, $subject, $message, $headers);
_redirect($form_url, $success);


// helper functions:

function _clean_encode_text($text) {
    $text = htmlspecialchars(trim(strip_tags($text)), ENT_NOQUOTES, 'UTF-8');
    return '=?UTF-8?B?' . base64_encode($text) . '?=';
}

function _redirect($url, $success = false) {
    header('Location: ' . $url . '?' . ($success ? 'submitted' : 'error'));
    exit;
}

function _check_recaptcha($secret, $response, $remoteip = null) {
    if (!isset($secret)) {
        return true;
    }

    if (!isset($response)) {
        return false;
    }

    $url = 'https://www.google.com/recaptcha/api/siteverify';
    $data = array(
        'secret'   => urlencode($secret),
        'response' => urlencode($response),
        'remoteip' => urlencode($remoteip)
    );

    $options = array(
        'http' => array(
            'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
            'method'  => 'POST',
            'content' => http_build_query($data)
        )
    );

    $context  = stream_context_create($options);
    $result = file_get_contents($url, false, $context);

    return $result !== false && json_decode($result, true)["success"];
}
