<?php

declare(strict_types=1);

namespace MyVendor\MyExtension\Service;

use TYPO3\CMS\Core\Crypto\Cipher\CipherService;

final readonly class ApiTokenService
{
  public const SEED = 'my_extension/api-token';

  public function __construct(
    private CipherService $cipherService,
  ) {}

  public function encrypt(string $apiToken): string
  {
    return $this->cipherService->encryptToSerialized($apiToken, self::SEED);
  }

  public function decrypt(string $encrypted): string
  {
    return $this->cipherService->decryptFromSerialized($encrypted, self::SEED);
  }
}
