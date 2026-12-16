<?php

namespace App\Domain\Communications;

use App\Models\IntegrationSetting;
use LogicException;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Throwable;

class EmailConnectionTester
{
    public function test(IntegrationSetting $setting, string $protocol): array
    {
        $metadata = $setting->public_metadata ?? [];
        $credentials = $setting->encrypted_config ?? [];
        $host = $metadata[$protocol.'_host'] ?? '';
        $port = (int) ($metadata[$protocol.'_port'] ?? ($protocol === 'imap' ? 993 : 587));
        $encryption = $metadata[$protocol.'_encryption'] ?? ($protocol === 'imap' ? 'ssl' : 'tls');
        $username = $credentials[$protocol.'_username'] ?? '';
        $password = $credentials[$protocol.'_password'] ?? '';

        if ($host === '' || $username === '' || $password === '') {
            return ['success' => false, 'message' => strtoupper($protocol).' host, username and password must be saved before testing.'];
        }
        if (! in_array($encryption, ['ssl', 'tls'], true)) {
            return ['success' => false, 'message' => 'Select SSL/TLS or STARTTLS before testing credentials. Passwords are not tested over an unencrypted connection.'];
        }

        try {
            if ($protocol === 'smtp') {
                $transport = new EsmtpTransport($host, $port, $encryption === 'ssl');
                $transport->getStream()->setTimeout(5);
                $transport->setRequireTls(true);
                $transport->setUsername($username);
                $transport->setPassword($password);
                try {
                    $transport->start();
                } finally {
                    $transport->stop();
                }
            } else {
                $this->testImap($host, $port, $encryption, $username, $password, $metadata['imap_folder'] ?? 'INBOX');
            }

            return ['success' => true, 'message' => $protocol === 'smtp'
                ? 'SMTP encrypted connection and login succeeded. No email was sent.'
                : 'IMAP encrypted connection, login and read-only mailbox check succeeded. No messages were downloaded or changed.'];
        } catch (Throwable $error) {
            // Never return transport debug transcripts, usernames or passwords to the browser/logs.
            $authenticationFailure = preg_match('/535|authenticate|authentication|login|credentials/i', $error->getMessage());

            return ['success' => false, 'message' => $authenticationFailure
                ? strtoupper($protocol).' login was rejected. Check the saved credentials and provider access policy. Outlook.com requires Microsoft OAuth2 sign-in, which is not connected here.'
                : strtoupper($protocol).' could not complete the connection or mailbox check. Check the host, port, encryption, certificate trust and mailbox name.'];
        }
    }

    protected function connect(string $host, int $port, string $encryption)
    {
        $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
        $socket = @stream_socket_client(($encryption === 'ssl' ? 'ssl' : 'tcp')."://{$host}:{$port}", $errno, $error, 5, STREAM_CLIENT_CONNECT, $context);
        if (! $socket) {
            throw new LogicException('IMAP connection failed.');
        }
        stream_set_timeout($socket, 5);

        return $socket;
    }

    private function testImap(string $host, int $port, string $encryption, string $username, string $password, string $folder): void
    {
        $socket = $this->connect($host, $port, $encryption);
        $deadline = microtime(true) + 15;
        try {
            $greeting = fgets($socket, 2048);
            if (! str_starts_with((string) $greeting, '* OK')) {
                throw new LogicException('IMAP greeting rejected.');
            }
            if ($encryption === 'tls') {
                $this->command($socket, 'F01', 'STARTTLS', $deadline);
                if (! @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new LogicException('IMAP TLS negotiation failed.');
                }
            }
            $this->command($socket, 'F02', 'LOGIN '.$this->quoted($username).' '.$this->quoted($password), $deadline, true);
            $this->command($socket, 'F03', 'EXAMINE '.$this->quoted($folder), $deadline);
            // Closing the connection ends the session without a message mutation.
        } finally {
            fclose($socket);
        }
    }

    private function command($socket, string $tag, string $command, float $deadline, bool $login = false): void
    {
        $request = $tag.' '.$command."\r\n";
        if (fwrite($socket, $request) !== strlen($request)) {
            throw new LogicException('IMAP command could not be written.');
        }
        $bytes = 0;
        while (microtime(true) < $deadline && ($line = fgets($socket, 2048)) !== false) {
            $bytes += strlen($line);
            if ($bytes > 65536 || str_starts_with($line, '* BYE')) {
                break;
            }
            if (str_starts_with($line, $tag.' ')) {
                if (preg_match('/^'.preg_quote($tag, '/').' OK\b/i', $line)) {
                    return;
                }
                throw new LogicException($login ? 'IMAP authentication rejected.' : 'IMAP mailbox command rejected.');
            }
        }
        throw new LogicException('IMAP response exceeded connection limits.');
    }

    private function quoted(string $value): string
    {
        if (preg_match('/[\r\n\x00]/', $value)) {
            throw new LogicException('Invalid IMAP credential or mailbox value.');
        }

        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }
}
