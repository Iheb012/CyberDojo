<?php

namespace App\Tests\Mailer;

use App\Mailer\StorageTransport;
use App\Mailer\StorageTransportFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mime\Email;

final class StorageTransportTest extends TestCase
{
    public function testMessageIsWrittenToTheLocalMailbox(): void
    {
        $directory = sys_get_temp_dir().'/cyberdojo-mail-'.bin2hex(random_bytes(4));
        try {
            $transport = new StorageTransport($directory);
            $transport->send(
                (new Email())
                    ->from('dojo@cyberdojo.test')
                    ->to('agent@cyberdojo.test')
                    ->subject('Message local')
                    ->text('Bonjour'),
            );

            $files = glob($directory.'/*.eml') ?: [];
            self::assertCount(1, $files);
            self::assertStringContainsString('Message local', (string) file_get_contents($files[0]));
            self::assertStringContainsString('cyberdojo://mailbox', (string) $transport);
        } finally {
            foreach (glob($directory.'/*.eml') ?: [] as $file) {
                unlink($file);
            }
            if (is_dir($directory)) {
                rmdir($directory);
            }
        }
    }

    public function testFactoryOnlySupportsCyberDojoScheme(): void
    {
        $factory = new StorageTransportFactory(sys_get_temp_dir());

        self::assertTrue($factory->supports(Dsn::fromString('cyberdojo://mailbox')));
        self::assertFalse($factory->supports(Dsn::fromString('smtp://127.0.0.1:1025')));
    }
}
