<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\PreserveGlobalState;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class EmailLifecycleCoverageTest extends TestCase
{
    private array $defaults;
    protected function setUp(): void
    {
        require __DIR__.'/fixtures/CoverageEmailBoundary.php';
        $config = require dirname(__DIR__).'/config/email.php';
        $this->defaults = $config['defaults'];
        $this->defaults['encode_headers'] = false;
        $this->defaults['from'] = ['email'=>'sender@example.test','name'=>'Sender'];
        \Config::set('email',$config);
        \Email::_init();
    }
    private function driver(string $type,array $config=[]): \Email\Email_Driver
    {
        $class = '\\Email\\Email_Driver_'.ucfirst($type);
        return (new $class(\Arr::merge($this->defaults,$config)))
            ->to('to@example.test','Recipient')->subject('Coverage message')->body('Message payload');
    }
    public function testFacadeMergesNamedSetupsAndForwardsStaticCalls(): void
    {
        \Config::set('email.default_setup','coverage');
        \Config::set('email.setups.coverage',['driver'=>'noop','newline'=>'','from'=>['email'=>'configured@example.test']]);
        $driver = \Email::forge(null,['from'=>['name'=>'Runtime']]);
        self::assertInstanceOf(\Email\Email_Driver_Noop::class,$driver);
        self::assertSame("\n",$driver->get_config('newline'));
        self::assertSame(['email'=>'configured@example.test','name'=>'Runtime'],$driver->get_from());
        self::assertSame("\r\n",\Email::forge(['driver'=>'noop','newline'=>'\r\n'])->get_config('newline'));
        \Email::$_instance = false;
        \Email::to('to@example.test');
        \Email::subject('Static subject');
        self::assertSame('Static subject',\Email::get_subject());
        self::assertTrue(\Email::body('Static body')->send());
    }
    public function testFacadeRejectsMissingDrivers(): void
    {
        $this->expectException(\FuelException::class);
        \Email::forge(['driver'=>'CoverageMissing']);
    }
    public function testFacadeRejectsMissingMethods(): void
    {
        \Config::set('email.default_setup','coverage');
        \Config::set('email.setups.coverage',['driver'=>'noop']);
        $this->expectException(\BadMethodCallException::class);
        \Email::undefinedCoverageEmailMethod();
    }
    public function testNativeMailBoundaryReceivesEnvelopeAndOmitsDuplicateHeaders(): void
    {
        $driver=$this->driver('mail')->return_path('bounce@example.test');
        self::assertTrue($driver->send());
        $request=$GLOBALS['coverageEmailMail'];
        self::assertSame('"Recipient" <to@example.test>',$request['to']);
        self::assertSame('Coverage message',$request['subject']);
        self::assertSame('Message payload',$request['body']);
        self::assertSame("-oi -f 'bounce@example.test'",$request['options']);
        self::assertStringNotContainsString('Subject:',$request['headers']);
        self::assertStringNotContainsString('To:',$request['headers']);
        self::assertStringContainsString('From: "Sender" <sender@example.test>',$request['headers']);
    }
    public function testNativeMailFailureIsReported(): void
    {
        $GLOBALS['coverageEmailMailResult']=false;
        $this->expectException(\EmailSendingFailedException::class);
        $this->driver('mail')->send();
    }
    public function testSendmailWritesCompleteMessageAndChecksExitStatus(): void
    {
        $driver=$this->driver('sendmail',['sendmail_path'=>'/fixture/sendmail']);
        self::assertTrue($driver->send());
        self::assertSame(["/fixture/sendmail -oi -f 'sender@example.test' -t",'w'],$GLOBALS['coverageEmailCommand']);
        self::assertStringContainsString('Subject: Coverage message',$GLOBALS['coverageEmailPipeMessage']);
        self::assertStringEndsWith('Message payload',$GLOBALS['coverageEmailPipeMessage']);
        $GLOBALS['coverageEmailExitStatus']=75;
        $this->expectException(\SendmailFailedException::class);
        $driver->send();
    }
    public function testSendmailOpenFailureIsReported(): void
    {
        $GLOBALS['coverageEmailOpenFails']=true;
        $this->expectException(\SendmailConnectionException::class);
        $this->driver('sendmail')->send();
    }
    public function testMailgunMapsMessageRecipientsHeadersAndAttachmentPaths(): void
    {
        foreach ([null,'https://mailgun.fixture.invalid/v3'] as $endpoint) {
            $driver=$this->driver('mailgun',['mailgun'=>['key'=>'fixture-key','domain'=>'example.test','endpoint'=>$endpoint]])
                ->cc('cc@example.test')->bcc('bcc@example.test')->alt_body('Plain alternative')->header('X-Coverage','yes');
            $driver->string_attach('document bytes','report.txt',null,false,'text/plain');
            $driver->string_attach('image bytes','logo.png','cid:logo',true,'image/png');
            self::assertTrue($driver->send());
            self::assertSame(['fixture-key',$endpoint],$GLOBALS['coverageMailgunCredentials']);
            [$domain,$data]=$GLOBALS['coverageMailgunRequest'];
            self::assertSame('example.test',$domain);
            self::assertSame('"Sender" <sender@example.test>',$data['from']);
            self::assertSame('"Recipient" <to@example.test>',$data['to']);
            self::assertSame('cc@example.test',$data['cc']);
            self::assertSame('bcc@example.test',$data['bcc']);
            self::assertSame('Plain alternative',$data['text']);
            self::assertSame('yes',$data['h:X-Coverage']);
            self::assertArrayNotHasKey('h:Subject',$data);
            self::assertSame([['filePath'=>'report.txt','remoteName'=>'report.txt']],$data['attachment']);
            self::assertSame([['filePath'=>'logo.png','remoteName'=>'logo']],$data['inline']);
        }
    }
    public function testMandrillBuildsProviderPayloadWithoutSendingToProvider(): void
    {
        $driver=$this->driver('mandrill',['mandrill'=>['key'=>'mandrill-fixture','message_options'=>['track_opens'=>true,'subject'=>'must not replace'],'send_options'=>['async'=>true,'ip_pool'=>'fixture-pool','send_at'=>'2030-01-01 00:00:00']]])
            ->cc('cc@example.test')->bcc('bcc@example.test')->reply_to('reply@example.test')->alt_body('Plain alternative')->priority(\Email::P_HIGH)->header('X-Coverage','yes');
        $driver->set_merge_var('global','all')->set_merge_var('name','Ada','to@example.test');
        $driver->set_metadata('campaign','fixture')->set_metadata('segment','test','to@example.test');
        $driver->string_attach('document bytes','report.txt',null,false,'text/plain');
        $driver->string_attach('image bytes','logo.png','cid:logo',true,'image/png');
        self::assertTrue($driver->send());
        self::assertSame('mandrill-fixture',$GLOBALS['coverageMandrillKey']);
        $request=$GLOBALS['coverageMandrillRequest'];$message=$request['message'];
        self::assertSame('Coverage message',$message['subject']);
        self::assertTrue($message['important']);
        self::assertTrue($message['track_opens']);
        self::assertSame('reply@example.test',$message['headers']['Reply-To']);
        self::assertSame([['name'=>'global','content'=>'all']],$message['global_merge_vars']);
        self::assertSame([['rcpt'=>'to@example.test','vars'=>[['name'=>'name','content'=>'Ada']]]],$message['merge_vars']);
        self::assertSame(['campaign'=>'fixture'],$message['metadata']);
        self::assertSame([['rcpt'=>'to@example.test','values'=>['segment'=>'test']]],$message['recipient_metadata']);
        self::assertSame(['bcc','cc','to'],array_column($message['to'],'type'));
        self::assertSame('report.txt',$message['attachments'][0]['name']);
        self::assertSame('document bytes',base64_decode($message['attachments'][0]['content']));
        self::assertSame('logo',$message['images'][0]['name']);
        self::assertSame('image bytes',base64_decode($message['images'][0]['content']));
        self::assertSame([true,'fixture-pool','2030-01-01 00:00:00'],[$request['async'],$request['ip_pool'],$request['send_at']]);
    }
    public function testMandrillRecipientStateIsReplacedMergedAndCleared(): void
    {
        $driver=$this->driver('mandrill');
        $driver->add_merge_vars(['first'=>'a'])->set_merge_var(['second'=>'b']);
        $driver->add_metadata(['first'=>'a'])->set_metadata(['second'=>'b']);
        $driver->add_merge_vars(['first'=>'recipient'],'to@example.test')->set_merge_var(['second'=>'merged'],null,'to@example.test');
        $driver->add_metadata(['first'=>'recipient'],'to@example.test')->set_metadata(['second'=>'merged'],null,'to@example.test');
        self::assertSame(['first'=>'a','second'=>'b'],$driver->get_merge_vars());
        self::assertSame('a',$driver->get_metadata('first'));
        self::assertSame('recipient',$driver->get_merge_vars('first','to@example.test'));
        self::assertSame('merged',$driver->get_metadata('second','to@example.test'));
        self::assertNull($driver->get_merge_vars(null,'missing@example.test'));
        self::assertNull($driver->get_metadata(null,'missing@example.test'));
        $driver->cc('other@example.test')->set_merge_var('preserved','value','other@example.test')->set_metadata('preserved','value','other@example.test');
        $driver->clear_to();
        self::assertSame([],$driver->get_to());
        self::assertSame('value',$driver->get_merge_vars('preserved','other@example.test'));
        self::assertSame('value',$driver->get_metadata('preserved','other@example.test'));
        self::assertNull($driver->get_merge_vars(null,'to@example.test'));
        self::assertNull($driver->get_metadata(null,'to@example.test'));
    }
    public function testMandrillRejectsInlineNonImageFile(): void
    {
        $file=FUEL_TEST_TMP.'mandrill-inline.txt';file_put_contents($file,'text');
        $this->expectException(\InvalidAttachmentsException::class);
        $this->driver('mandrill')->attach($file,true,null,'text/plain');
    }
    public function testEncodedHeadersRoundTripSenderRecipientAndSubject(): void
    {
        $driver=$this->driver('noop',['encode_headers'=>true,'encoding'=>'quoted-printable']);
        $driver->from('sender@example.test','René')->to(['email'=>'named@example.test','name'=>'Zoë'])->cc('other@example.test','François')->subject('Résumé');
        self::assertSame('René',mb_decode_mimeheader($driver->get_from()['name']));
        self::assertSame('Zoë',mb_decode_mimeheader($driver->get_to()['named@example.test']['name']));
        self::assertSame('François',mb_decode_mimeheader($driver->get_cc()['other@example.test']['name']));
        self::assertSame('Résumé',mb_decode_mimeheader($driver->get_subject()));
        self::assertTrue($driver->send());
    }
    public function testHtmlAutoAttachmentConvertsDataAndLocalImagesButKeepsRemoteImages(): void
    {
        $file=FUEL_TEST_TMP.'coverage-logo.png';
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aOj0AAAAASUVORK5CYII=');
        file_put_contents($file,$png);
        $driver=$this->driver('noop',['relative_protocol_replacement'=>'https://']);
        $html='<img src="'.$file.'"><img background="'.$file.'"><img src="data:image/png;base64, '.base64_encode($png).'"><img src="//example.test/remote.png">';
        $driver->html_body($html,true,true);
        self::assertStringNotContainsString($file,$driver->get_body());
        self::assertStringNotContainsString('data:image/',$driver->get_body());
        self::assertStringContainsString('src="https://example.test/remote.png"',$driver->get_body());
        $attachments=(new ReflectionProperty($driver,'attachments'))->getValue($driver);
        self::assertCount(2,$attachments['inline']);
        foreach ($attachments['inline'] as $attachment) {
            self::assertSame($png,base64_decode($attachment['contents']));
            self::assertSame('image/png',$attachment['mime']);
        }
        self::assertTrue($driver->send());
    }
    public function testCustomHeaderArraysMimeInferenceAndBlankLineAlternativeBody(): void
    {
        $driver=$this->driver('noop')->header(['X-First'=>'one','X-Second'=>'two']);
        $driver->string_attach('jpeg bytes','photo.jpg');
        $driver->string_attach('unknown bytes','file.coverageunknown');
        $attachments=(new ReflectionProperty($driver,'attachments'))->getValue($driver);
        self::assertSame('image/jpeg',$attachments['attachment']['cid:'.md5('photo.jpg')]['mime']);
        self::assertSame('application/octet-stream',$attachments['attachment']['cid:'.md5('file.coverageunknown')]['mime']);
        $driver->html_body("<p>one</p><br><br><br><br><p>two</p>",true,false);
        self::assertSame("one\n\ntwo",(new ReflectionProperty($driver,'alt_body'))->getValue($driver));
        self::assertTrue($driver->send());
    }
    public function testInvalidAddressFailureRetainsRecipientDiagnostics(): void
    {
        $driver=$this->driver('noop')->to('invalid-address');
        try { $driver->send();self::fail('Invalid address must fail'); }
        catch (\EmailValidationFailedException $error) { self::assertStringContainsString('invalid-address',$error->getMessage()); }
        self::assertSame([['name'=>false,'email'=>'invalid-address']],$driver->get_invalid_addresses()['to']);
    }
    public function testMessageValidationRejectsTamperedCustomHeaderAndAttachmentMetadata(): void
    {
        $driver=$this->driver('noop');
        (new ReflectionProperty($driver,'extra_headers'))->setValue($driver,['X-Tampered'=>"value\r\nBcc: attacker@example.test"]);
        try { $driver->send();self::fail('Tampered header must fail'); }
        catch (\EmailValidationFailedException $error) { self::assertStringContainsString('header',$error->getMessage()); }
        $driver=$this->driver('noop')->string_attach('bytes','file.txt','cid:<bad>',false,'text/plain');
        $this->expectException(\EmailValidationFailedException::class);
        $driver->send();
    }
    public function testMessageValidationRejectsAngleBracketsInConfiguredReturnPath(): void
    {
        $this->expectException(\EmailValidationFailedException::class);
        $this->driver('noop',['return_path'=>'<sender@example.test>'])->send();
    }

    public function testStructuredSenderAndForcedRecipientGenerateReplyAndReturnHeaders(): void
    {
        $driver=$this->driver('noop',['force_to'=>'forced@example.test'])->from(['email'=>'structured@example.test','name'=>'Structured']);
        self::assertTrue($driver->send());
        self::assertSame(['email'=>'structured@example.test','name'=>'Structured'],$driver->get_from());
        self::assertSame(['name'=>false,'email'=>'forced@example.test'],$driver->get_reply_to()['forced@example.test']);
        $headers=(new ReflectionMethod($driver,'get_header'))->invoke($driver);
        self::assertSame('forced@example.test',$headers['Return-Path']);
        self::assertSame('Coverage message',$headers['Subject']);
        self::assertSame('forced@example.test',$headers['Reply-To']);
    }
    public function testAddressWithAngleBracketsCannotReachTransportWhenValidationDisabled(): void
    {
        $this->expectException(\EmailValidationFailedException::class);
        $this->driver('noop')->to('<recipient@example.test>')->send(false);
    }

    public function testHeaderEncodingReportsUnavailableMbstringCapability(): void
    {
        // This capability override exists only in this isolated PHP process.
        define('Email\MBSTRING',false);
        $driver=new \Email\Email_Driver_Noop(array_merge($this->defaults,['encode_headers'=>true]));
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('mbstring');
        $driver->subject('Résumé');
    }
}
