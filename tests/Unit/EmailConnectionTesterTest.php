<?php

namespace Tests\Unit;

use App\Domain\Communications\EmailConnectionTester;
use App\Domain\Communications\MicrosoftMailOAuth;
use App\Models\IntegrationSetting;
use Tests\TestCase;

class EmailConnectionTesterTest extends TestCase
{
    private function setting(array $metadata = [], array $credentials = []): IntegrationSetting
    {
        return new IntegrationSetting([
            'public_metadata' => array_replace(['imap_host' => 'imap.example.test', 'imap_port' => 993, 'imap_encryption' => 'ssl', 'imap_folder' => 'INBOX'], $metadata),
            'encrypted_config' => array_replace(['imap_username' => 'synthetic@example.test', 'imap_password' => 'synthetic-secret'], $credentials),
        ]);
    }

    private function protocolReplies(string $replies): array
    {
        [$client, $server] = stream_socket_pair(STREAM_PF_INET, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        fwrite($server, $replies);
        stream_set_timeout($client, 1);
        $tester = new class($client) extends EmailConnectionTester
        {
            public function __construct(private $socket) {}

            protected function connect(string $host, int $port, string $encryption)
            {
                return $this->socket;
            }
        };

        return [$tester, $server];
    }

    public function test_imap_login_quotes_credentials_and_checks_folder_read_only_without_fetch_or_write(): void
    {
        [$tester, $peer] = $this->protocolReplies("* OK Synthetic IMAP\r\nF02 OK LOGIN completed\r\n* FLAGS (\\Seen)\r\nF03 OK [READ-ONLY] Selected\r\n");
        try {
            $result = $tester->test($this->setting(['imap_folder' => 'Archive'], ['imap_password' => 'synthetic"secret\\value']), 'imap');
            $this->assertTrue($result['success']);
            $commands = stream_get_contents($peer);
            $this->assertStringContainsString('F02 LOGIN "synthetic@example.test" "synthetic\\"secret\\\\value"', $commands);
            $this->assertStringContainsString('F03 EXAMINE "Archive"', $commands);
            $this->assertDoesNotMatchRegularExpression('/SELECT|FETCH|STORE|EXPUNGE|APPEND/', $commands);
        } finally {
            fclose($peer);
        }
    }

    public function test_rejected_imap_authentication_returns_no_server_transcript_or_secret(): void
    {
        [$tester, $peer] = $this->protocolReplies("* OK Synthetic IMAP\r\nF02 NO Authentication failed synthetic-secret\r\n");
        try {
            $result = $tester->test($this->setting(), 'imap');
            $this->assertFalse($result['success']);
            $this->assertStringContainsString('login was rejected', $result['message']);
            $this->assertStringNotContainsString('synthetic-secret', $result['message']);
            $this->assertStringNotContainsString('EXAMINE', stream_get_contents($peer));
        } finally {
            fclose($peer);
        }
    }

    public function test_cleartext_and_missing_credentials_are_rejected_before_any_connection(): void
    {
        $tester = new class extends EmailConnectionTester
        {
            protected function connect(string $host, int $port, string $encryption)
            {
                throw new \RuntimeException('A network connection must not be opened.');
            }
        };
        $this->assertStringContainsString('unencrypted connection', $tester->test($this->setting(['imap_encryption' => 'none']), 'imap')['message']);
        $this->assertStringContainsString('must be saved', $tester->test($this->setting([], ['imap_password' => '']), 'imap')['message']);
    }

    public function test_imap_command_injection_is_rejected_without_writing_login(): void
    {
        [$tester, $peer] = $this->protocolReplies("* OK Synthetic IMAP\r\n");
        try {
            $result = $tester->test($this->setting([], ['imap_username' => "synthetic\r\nF99 LOGOUT"]), 'imap');
            $this->assertFalse($result['success']);
            $this->assertSame('', stream_get_contents($peer));
        } finally {
            fclose($peer);
        }
    }

    public function test_microsoft_imap_uses_xoauth2_and_read_only_folder_access(): void
    {
        $this->mock(MicrosoftMailOAuth::class)->shouldReceive('accessToken')->once()->andReturn('synthetic-oauth-token');
        [$tester, $peer] = $this->protocolReplies("* OK Synthetic IMAP\r\nF02 OK Authenticated\r\nF03 OK [READ-ONLY] Selected\r\n");
        try {
            $result = $tester->test($this->setting(['authentication_method' => 'microsoft']), 'imap');
            $this->assertTrue($result['success']);
            $commands = stream_get_contents($peer);
            $payload = base64_encode("user=synthetic@example.test\x01auth=Bearer synthetic-oauth-token\x01\x01");
            $this->assertStringContainsString('AUTHENTICATE XOAUTH2 '.$payload, $commands);
            $this->assertStringContainsString('EXAMINE "INBOX"', $commands);
            $this->assertStringNotContainsString('LOGIN ', $commands);
        } finally {
            fclose($peer);
        }
    }

    public function test_oauth_error_challenge_is_cancelled_without_exposing_server_payload(): void
    {
        $this->mock(MicrosoftMailOAuth::class)->shouldReceive('accessToken')->once()->andReturn('synthetic-oauth-token');
        [$tester, $peer] = $this->protocolReplies("* OK Synthetic IMAP\r\n+ c3ludGhldGljLXByaXZhdGUtc2VydmVyLWVycm9y\r\n");
        try {
            $result = $tester->test($this->setting(['authentication_method' => 'microsoft']), 'imap');
            $this->assertFalse($result['success']);
            $this->assertStringContainsString("*\r\n", stream_get_contents($peer));
            $this->assertStringNotContainsString('c3ludGhldGlj', $result['message']);
            $this->assertStringNotContainsString('synthetic-oauth-token', $result['message']);
        } finally {
            fclose($peer);
        }
    }
}
