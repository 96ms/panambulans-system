<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Shared\Security\HibpClient;
use App\Shared\Security\PasswordHasher;
use App\Shared\Security\PasswordPolicyValidator;
use PHPUnit\Framework\TestCase;
use Tests\TestConfigFactory;

final class PasswordPolicyAndHashingTest extends TestCase
{
    public function testRejectsShortAndWeakPasswordsAndAcceptsLongPassphrase(): void
    {
        $config = TestConfigFactory::create([
            'security' => [
                'weak_passwords' => ['haslo1234567', 'admin1234567'],
            ],
        ]);
        $validator = new PasswordPolicyValidator($config, new HibpClient($config));

        self::assertNotEmpty($validator->validate('test123', []));
        self::assertNotEmpty($validator->validate('haslo1234567', []));
        self::assertNotEmpty($validator->validate('000000000000', []));
        self::assertNotEmpty($validator->validate('123456789012', []));
        self::assertNotEmpty($validator->validate('jan.kowalski.88', ['jan.kowalski']));
        self::assertSame([], $validator->validate('bezpieczna fraza ratownictwa 2026', ['jan.kowalski']));
    }

    public function testHashesAndVerifiesWithArgon2id(): void
    {
        $config = TestConfigFactory::create();
        $hasher = new PasswordHasher($config);
        $hash = $hasher->hash('bezpieczna fraza do testow 1337');

        self::assertStringStartsWith('$argon2id$', $hash);
        self::assertTrue($hasher->verify('bezpieczna fraza do testow 1337', $hash));
        self::assertFalse($hasher->verify('niepoprawne haslo testowe 2026', $hash));
    }
}
