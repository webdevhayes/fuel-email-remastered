<?php
namespace Email;
// Process-isolated socket boundary: no host can be contacted by these tests.
function stream_socket_client($address,&$errno,&$error,$timeout,$flags,$context) {
    $GLOBALS['coverageSmtpConnect'] = [$address,$timeout,$flags,stream_context_get_options($context)];
    $errno=111;$error='fixture refused';
    return $GLOBALS['coverageSmtpSocket'] ?? false;
}
function stream_socket_enable_crypto($socket,$enabled,$method) {
    $GLOBALS['coverageSmtpCrypto'] = [$enabled,$method];
    return $GLOBALS['coverageSmtpCryptoResult'] ?? true;
}
function stream_get_meta_data($stream) {
    $info=\stream_get_meta_data($stream);
    if ($GLOBALS['coverageSmtpTimedOut'] ?? false) $info['timed_out']=true;
    return $info;
}
