<?php
namespace Email {
    function tempnam($directory,$prefix) { return \tempnam(FUEL_TEST_TMP,$prefix); }
    // Loaded only inside PHPUnit-isolated processes. These replace external
    // process/provider boundaries, leaving all message construction real.
    function mail($to,$subject,$body,$headers,$options) {
        $GLOBALS['coverageEmailMail'] = compact('to','subject','body','headers','options');
        return $GLOBALS['coverageEmailMailResult'] ?? true;
    }
    function popen($command,$mode) {
        $GLOBALS['coverageEmailCommand'] = [$command,$mode];
        if ($GLOBALS['coverageEmailOpenFails'] ?? false) return false;
        return $GLOBALS['coverageEmailPipe'] = fopen('php://memory','w+');
    }
    function pclose($handle) {
        rewind($handle);
        $GLOBALS['coverageEmailPipeMessage'] = stream_get_contents($handle);
        fclose($handle);
        return $GLOBALS['coverageEmailExitStatus'] ?? 0;
    }
}
namespace {
    final class Mandrill {
        public function __construct(public string $key) { $GLOBALS['coverageMandrillKey'] = $key; }
    }
    final class Mandrill_Messages {
        public function __construct(public Mandrill $client) {}
        public function send($message,$async,$ip_pool,$send_at) {
            $GLOBALS['coverageMandrillRequest'] = compact('message','async','ip_pool','send_at');
        }
    }
}
namespace Mailgun {
    final class Mailgun {
        public static function create($key,$endpoint=null) {
            $GLOBALS['coverageMailgunCredentials'] = [$key,$endpoint];
            return new self;
        }
        public function messages() { return $this; }
        public function send($domain,$data) { $GLOBALS['coverageMailgunRequest'] = [$domain,$data]; }
    }
}
