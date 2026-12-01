<?php

namespace Tests\Unit\Push;

use App\Services\Push\Senders\FcmPushSender;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Compte de service Firebase donné par un chemin de fichier ou par son contenu
 * JSON (hébergeurs sans fichiers, comme Railway).
 */
class FcmPushSenderTest extends TestCase
{
    private const CREDENTIALS = '{"project_id": "findsolux", "client_email": "fcm@findsolux.iam.gserviceaccount.com", "private_key": "-----BEGIN PRIVATE KEY-----\nabc\n-----END PRIVATE KEY-----\n"}';

    public function test_the_service_account_can_be_given_as_json_content(): void
    {
        $this->assertInstanceOf(FcmPushSender::class, FcmPushSender::fromConfig("  \n".self::CREDENTIALS));
    }

    public function test_the_service_account_can_be_given_as_a_file_path(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'firebase');
        file_put_contents($path, self::CREDENTIALS);

        try {
            $this->assertInstanceOf(FcmPushSender::class, FcmPushSender::fromConfig($path));
        } finally {
            unlink($path);
        }
    }

    public function test_an_incomplete_service_account_is_refused(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Compte de service Firebase introuvable ou invalide (FIREBASE_CREDENTIALS).');

        FcmPushSender::fromConfig('{"project_id": "findsolux"}');
    }

    public function test_a_missing_file_is_refused(): void
    {
        $this->expectException(RuntimeException::class);

        FcmPushSender::fromConfig('/chemin/inexistant/credentials.json');
    }
}
