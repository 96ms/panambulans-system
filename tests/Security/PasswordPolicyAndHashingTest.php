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
        $config = TestConfigFactory::create();
        $validator = new PasswordPolicyValidator($config, new HibpClient($config));

        self::assertNotEmpty($validator->validate('test123', []));
        self::assertNotEmpty($validator->validate('haselko6767', []));
        self::assertNotEmpty($validator->validate('jan.zbedny.88', ['jan.zbedny']));
        self::assertSame([], $validator->validate('pisanie testow jest nudne i trudne 66', ['jan.niezbedny']));
    }

    public function testHashesAndVerifiesWithArgon2id(): void
    {
        $config = TestConfigFactory::create();
        $hasher = new PasswordHasher($config);
        $hash = $hasher->hash('bezpieczna fraza do testow 1337');

        self::assertStringStartsWith('$argon2id$', $hash);
        self::assertTrue($hasher->verify('bezpieczna fraza do testow 1337', $hash));
        self::assertFalse($hasher->verify('haselko testowe 2115', $hash));
    }
}
