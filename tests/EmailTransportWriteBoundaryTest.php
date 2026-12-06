<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class EmailTransportWriteBoundaryTest extends TestCase {
 public static function payloads(): array {return [[''],['abc'],["a\0b"],[str_repeat('x',8192)],["line1\r\nline2"]];}
 #[DataProvider('payloads')]
 public function testWrite(string $payload): void {$stream=fopen('php://memory','w+');try{(new ReflectionMethod(\Email\Email_Driver::class,'write_transport'))->invoke(null,$stream,$payload);rewind($stream);self::assertSame($payload,stream_get_contents($stream));}finally{fclose($stream);}}
 public function testReadOnlyStream(): void {$file=tempnam(sys_get_temp_dir(),'fuel-write-');$stream=fopen($file,'r');try{$this->expectException(\EmailSendingFailedException::class);(new ReflectionMethod(\Email\Email_Driver::class,'write_transport'))->invoke(null,$stream,'data');}finally{fclose($stream);unlink($file);}}
}
