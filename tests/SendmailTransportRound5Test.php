<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class SendmailTransportRound5Test extends TestCase
{
    public static function messages(): array
    {
        $cases = [];
        foreach (['plain text', 'Unicode café', "first\nsecond", '<p>HTML</p>', str_repeat('x', 4096)] as $i => $body) {
            foreach (['sender@example.com', 'bounce+tag@example.org', 'a.b@example.net', 'a_b@example.com', 'x-y@example.org'] as $sender) {
                foreach ([0, 75] as $status) {
                    $cases["body-$i/$sender/$status"] = [$body, $sender, $status];
                }
            }
        }
        return $cases;
    }

    #[DataProvider('messages')]
    public function testLocalTransport(string $body, string $sender, int $status): void
    {
        $directory = sys_get_temp_dir().'/fuel-sendmail-'.bin2hex(random_bytes(8));
        mkdir($directory, 0700);
        $script = $directory.'/sendmail';
        $capture = $directory.'/message';
        $arguments = $directory.'/arguments';
        try {
            file_put_contents($script, "#!/bin/sh\nprintf '%s\\n' \"\$@\" > ".escapeshellarg($arguments)."\ncat > ".escapeshellarg($capture)."\nexit ".$status."\n");
            chmod($script, 0700);
            $config = (require dirname(__DIR__).'/config/email.php')['defaults'];
            $config['sendmail_path'] = escapeshellarg($script);
            $config['return_path'] = $sender;
            $config['is_html'] = false;
            $config['encode_headers'] = false;
            $config['wordwrap'] = 0;
            $driver = new \Email\Email_Driver_Sendmail($config);
            $driver->from('original@example.com')->to('recipient@example.com')->subject('Transport fixture')->body($body);
            if ($status === 0) {
                self::assertTrue($driver->send(false));
            } else {
                try {
                    $driver->send(false);
                    self::fail('Nonzero sendmail exit must fail');
                } catch (\Email\SendmailFailedException $e) {
                    self::assertStringContainsString('Failed sending email', $e->getMessage());
                }
            }
            self::assertSame(['-oi', '-f', $sender, '-t'], file($arguments, FILE_IGNORE_NEW_LINES));
            $message = file_get_contents($capture);
            self::assertStringContainsString('Subject: Transport fixture', $message);
            self::assertStringContainsString('recipient@example.com', $message);
            self::assertStringContainsString($body, $message);
        } finally {
            foreach ([$script, $capture, $arguments] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($directory);
        }
    }
}
