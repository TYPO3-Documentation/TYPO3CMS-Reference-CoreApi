<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Crypto;

use MyVendor\MyExtension\Service\ApiTokenService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Crypto\Cipher\CipherDecryptionFailedException;
use TYPO3\CMS\Core\Crypto\Cipher\CipherService;
use TYPO3\CMS\Core\Crypto\Cipher\CipherValue;
use TYPO3\CMS\Core\Crypto\Cipher\KeyFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Checks the shortcut methods of the cipher service.
 */
final class CipherServiceTest extends FunctionalTestCase
{
  protected array $testExtensionsToLoad = [
    'myvendor/my-extension',
  ];

  #[Test]
  public function storedTokenCanBeDecrypted(): void
  {
    $service = new ApiTokenService(new CipherService());
    $storedToken = $service->encrypt('my-token');

    self::assertStringNotContainsString('my-token', $storedToken);
    self::assertSame('my-token', $service->decrypt($storedToken));
  }

  #[Test]
  public function shortcutUsesTheKeyOfTheSeed(): void
  {
    $cipherService = new CipherService();
    $service = new ApiTokenService($cipherService);
    $keyFactory = new KeyFactory();
    $key = $keyFactory->deriveSharedKeyFromEncryptionKey(
      ApiTokenService::SEED,
    );

    self::assertSame(
      'my-token',
      $cipherService->decrypt(
        CipherValue::fromSerialized($service->encrypt('my-token')),
        $key,
      ),
    );
  }

  /**
   * @return \Generator<string, array{string, string, int}>
   */
  public static function otherArguments(): \Generator
  {
    yield 'other seed' => ['other', 'account:5', 2];
    yield 'other additional data' => ['tokens', 'account:7', 2];
    yield 'other sub key' => ['tokens', 'account:5', 1];
  }

  #[Test]
  #[DataProvider('otherArguments')]
  public function decryptionFailsWithOtherArguments(
    string $seed,
    string $additionalData,
    int $subKeyId,
  ): void {
    $cipherService = new CipherService();
    $stored = $cipherService->encryptToSerialized(
      'my-token',
      'tokens',
      'account:5',
      2,
    );
    self::assertSame(
      'my-token',
      $cipherService->decryptFromSerialized($stored, 'tokens', 'account:5', 2),
    );

    $this->expectException(CipherDecryptionFailedException::class);

    $cipherService->decryptFromSerialized(
      $stored,
      $seed,
      $additionalData,
      $subKeyId,
    );
  }
}
