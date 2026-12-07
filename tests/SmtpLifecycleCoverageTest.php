<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class SmtpLifecycleCoverageTest extends TestCase
{
    private array $defaults;
    private $peer=null;
    protected function setUp(): void
    {
        require __DIR__.'/fixtures/CoverageSmtpBoundary.php';
        $this->defaults=(require dirname(__DIR__).'/config/email.php')['defaults'];
        $this->defaults['encode_headers']=false;
        $this->defaults['smtp']=array_merge($this->defaults['smtp'],['host'=>'smtp.fixture.invalid','port'=>2525,'timeout'=>1]);
    }
    protected function tearDown(): void
    {
        if (is_resource($this->peer)) fclose($this->peer);
    }
    private function replies(string $responses): void
    {
        [$socket,$this->peer]=stream_socket_pair(STREAM_PF_UNIX,STREAM_SOCK_STREAM,STREAM_IPPROTO_IP);
        fwrite($this->peer,$responses);
        stream_socket_shutdown($this->peer,STREAM_SHUT_WR);
        $GLOBALS['coverageSmtpSocket']=$socket;
    }
    private function driver(array $config=[]): \Email\Email_Driver_Smtp
    {
        return (new \Email\Email_Driver_Smtp(\Arr::merge($this->defaults,$config)))
            ->from('sender@example.test')->to('to@example.test')->subject('SMTP coverage')->body("first\n.line\r\n..line\rlast");
    }
    private function invoke($driver,string $method,...$args)
    {
        return (new ReflectionMethod($driver,$method))->invoke($driver,...$args);
    }
    public function testSocketDeliveryAuthenticatesAllRecipientsAndDotStuffsData(): void
    {
        $this->replies("220 ready\r\n250 hello\r\n214 help\r\n334 username\r\n334 password\r\n235 authenticated\r\n250 sender\r\n250 recipient\r\n251 forward\r\n250 hidden\r\n354 data\r\n250 queued\r\n221 bye\r\n");
        $driver=$this->driver(['smtp'=>['username'=>'fixture-user','password'=>'fixture-password','options'=>['socket'=>['tcp_nodelay'=>true]]]])->cc('cc@example.test')->bcc('bcc@example.test')->return_path('bounce@example.test');
        self::assertTrue($driver->send());
        $commands=stream_get_contents($this->peer);
        self::assertSame('tcp://smtp.fixture.invalid:2525',$GLOBALS['coverageSmtpConnect'][0]);
        self::assertSame(['socket'=>['tcp_nodelay'=>true]],$GLOBALS['coverageSmtpConnect'][3]);
        self::assertStringContainsString("AUTH LOGIN\r\n".base64_encode('fixture-user')."\r\n".base64_encode('fixture-password')."\r\n",$commands);
        self::assertStringContainsString("MAIL FROM:<bounce@example.test>\r\nRCPT TO:<to@example.test>\r\nRCPT TO:<cc@example.test>\r\nRCPT TO:<bcc@example.test>\r\nDATA\r\n",$commands);
        self::assertStringNotContainsString('Bcc:',$commands);
        self::assertStringContainsString("first\r\n..line\r\n...line\r\nlast\r\n.\r\nQUIT\r\n",$commands);
        self::assertNull((new ReflectionProperty($driver,'smtp_connection'))->getValue($driver));
    }
    public function testPipeliningReusesSocketAndDestructorClosesIt(): void
    {
        $this->replies("220 ready\r\n250 hello\r\n214 help\r\n250 sender\r\n250 recipient\r\n354 data\r\n250 queued\r\n250 sender\r\n250 recipient\r\n354 data\r\n250 queued\r\n221 bye\r\n");
        $driver=$this->driver();$driver->pipelining(true);
        self::assertTrue($driver->send());self::assertTrue($driver->send());
        self::assertIsResource((new ReflectionProperty($driver,'smtp_connection'))->getValue($driver));
        unset($driver);
        $commands=stream_get_contents($this->peer);
        self::assertSame(1,substr_count($commands,'EHLO '));
        self::assertSame(2,substr_count($commands,'MAIL FROM:'));
        self::assertStringEndsWith("QUIT\r\n",$commands);
    }
    public function testHandshakeFallsBackToHeloAndToleratesUnsupportedHelp(): void
    {
        $this->replies("220 ready\r\n500 no EHLO\r\n250 HELO\r\n500 no HELP\r\n221 bye\r\n");
        $driver=$this->driver();$this->invoke($driver,'smtp_connect');$this->invoke($driver,'smtp_connect');$this->invoke($driver,'smtp_disconnect');
        $commands=stream_get_contents($this->peer);
        self::assertMatchesRegularExpression('/^EHLO [^\r]+\r\nHELO [^\r]+\r\nHELP\r\nQUIT\r\n$/',$commands);
    }
    public function testStarttlsRenegotiatesCapabilitiesAndFallsBackToHelo(): void
    {
        $this->replies("220 ready\r\n250 hello\r\n220 tls\r\n500 EHLO unavailable\r\n250 HELO\r\n214 help\r\n221 bye\r\n");
        $driver=$this->driver(['smtp'=>['starttls'=>true]]);
        $this->invoke($driver,'smtp_connect');$this->invoke($driver,'smtp_disconnect');
        self::assertSame([true,STREAM_CRYPTO_METHOD_TLS_CLIENT],$GLOBALS['coverageSmtpCrypto']);
        $commands=stream_get_contents($this->peer);
        self::assertSame(2,substr_count($commands,'EHLO '));
        self::assertStringContainsString("STARTTLS\r\nEHLO ",$commands);
        self::assertStringContainsString("\r\nHELO ",$commands);
    }
    public static function tlsFailures(): array { return [[false,"220 tls\r\n"],[true,"454 unavailable\r\n"]]; }
    #[DataProvider('tlsFailures')]
    public function testStarttlsFailureAbortsWithoutSendingMessage(bool $crypto,string $reply): void
    {
        $this->replies("220 ready\r\n250 hello\r\n".$reply);
        $GLOBALS['coverageSmtpCryptoResult']=$crypto;
        $driver=$this->driver(['smtp'=>['starttls'=>true]]);
        try { $driver->send(); self::fail('TLS failure must reject delivery'); }
        catch (\Email\SmtpConnectionException $error) { self::assertStringContainsString('STARTTLS failed',$error->getMessage()); }
        self::assertNull((new ReflectionProperty($driver,'smtp_connection'))->getValue($driver));
        self::assertStringNotContainsString('MAIL FROM:',stream_get_contents($this->peer));
    }
    public function testAuthenticationFailurePreservesCauseAndDoesNotLeakCredentials(): void
    {
        $this->replies("220 ready\r\n250 hello\r\n214 help\r\n334 user\r\n535 secret echo must not leak\r\n");
        $driver=$this->driver(['smtp'=>['username'=>'private-user','password'=>'private-password']]);
        try { $driver->send(); self::fail('Authentication must fail'); }
        catch (\Email\SmtpAuthenticationFailedException $error) {
            self::assertInstanceOf(\Email\SmtpCommandFailureException::class,$error->getPrevious());
            self::assertStringNotContainsString('secret echo',$error->getPrevious()->getMessage());
        }
        self::assertStringNotContainsString('MAIL FROM:',stream_get_contents($this->peer));
    }
    public function testMissingHostAndFailedConnectionAreReported(): void
    {
        $driver=$this->driver(['smtp'=>['host'=>'']]);
        try { $driver->send(); self::fail('Missing host must fail'); }
        catch (\FuelException $error) { self::assertStringContainsString('host and port',$error->getMessage()); }
        $this->expectException(\Email\SmtpConnectionException::class);
        $this->driver(['smtp'=>['host'=>'tcp://smtp.fixture.invalid']])->send();
    }
    public function testWriteFailureWrapsCommandsButToleratesFailedGoodbye(): void
    {
        $driver=$this->driver();$stream=fopen('php://memory','r');
        (new ReflectionProperty($driver,'smtp_connection'))->setValue($driver,$stream);
        try {
            $this->invoke($driver,'smtp_send','MAIL FROM:<sender@example.test>',250);
            self::fail('Read-only connection must fail writing');
        } catch (\Email\SmtpCommandFailureException $error) { self::assertInstanceOf(\EmailSendingFailedException::class,$error->getPrevious()); }
        self::assertFalse($this->invoke($driver,'smtp_send','QUIT',false));
        $this->invoke($driver,'smtp_disconnect');
        self::assertFalse(is_resource($stream));
    }
    public function testTimeoutMetadataIsReportedForCommandAndReplyReads(): void
    {
        $this->replies("250 ready\r\n");$driver=$this->driver();
        (new ReflectionProperty($driver,'smtp_connection'))->setValue($driver,$GLOBALS['coverageSmtpSocket']);
        $GLOBALS['coverageSmtpTimedOut']=true;
        try { $this->invoke($driver,'smtp_send','EHLO fixture',250); self::fail('Must detect timed out write'); }
        catch (\Email\SmtpTimeoutException $error) { self::assertStringContainsString('timed out',$error->getMessage()); }
        try { $this->invoke($driver,'smtp_get_response'); self::fail('Must detect timed out response'); }
        catch (\Email\SmtpTimeoutException $error) { self::assertStringContainsString('timed out',$error->getMessage()); }
        $this->invoke($driver,'smtp_abort');
    }
    public function testDestructorSuppressesDisconnectFailureAndAbortsSocket(): void
    {
        $driver=new class($this->defaults) extends \Email\Email_Driver_Smtp { protected function smtp_disconnect(){throw new RuntimeException('fixture disconnect failure');} };
        $stream=fopen('php://memory','w+');
        (new ReflectionProperty($driver,'smtp_connection'))->setValue($driver,$stream);
        unset($driver);
        self::assertFalse(is_resource($stream));
    }
    public function testDisconnectToleratesAnAlreadyClosedConnection(): void
    {
        $driver=$this->driver();$stream=fopen('php://memory','w+');
        (new ReflectionProperty($driver,'smtp_connection'))->setValue($driver,$stream);
        fclose($stream);
        $this->invoke($driver,'smtp_disconnect');
        self::assertNull((new ReflectionProperty($driver,'smtp_connection'))->getValue($driver));
    }
}
