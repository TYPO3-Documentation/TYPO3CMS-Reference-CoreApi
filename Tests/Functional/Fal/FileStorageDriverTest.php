<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Fal;

use League\Flysystem\PhpseclibV3\SftpAdapter;
use MyVendor\MyExtensionSftp\Resource\SftpFactory;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Resource\Driver\DriverRegistry;
use TYPO3\CMS\Core\Resource\Driver\FlysystemDriver;
use TYPO3\CMS\Core\Resource\Exception\InvalidConfigurationException;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Checks the example of a file storage driver. The adapter only connects to
 * the server when it reads or writes a file, so the tests need no server.
 */
final class FileStorageDriverTest extends FunctionalTestCase
{
  private const STORAGES = __DIR__ . '/../../../Documentation/ApiOverview/Fal'
    . '/Architecture/_snippets/_file-storages-sftp.yaml';

  private const CONFIGURATION = [
    'host' => 'sftp.example.org',
    'username' => 'typo3',
    'password' => 'secret',
    'root' => '/var/files/',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-sftp',
  ];

  protected function tearDown(): void
  {
    putenv('SFTP_PASSWORD');
    @unlink($this->configurationFile());
    parent::tearDown();
  }

  #[Test]
  public function storageUsesTheDriverOfTheExtension(): void
  {
    putenv('SFTP_PASSWORD=secret');
    self::assertTrue(copy(self::STORAGES, $this->configurationFile()));

    $storage = $this->get(StorageRepository::class)->findByUid(2);

    self::assertSame(
      ['Files of the print shop', 'Sftp', self::CONFIGURATION, true],
      [
        $storage?->getName(),
        $storage?->getDriverType(),
        $storage?->getConfiguration(),
        $storage?->isOnline(),
      ],
    );
  }

  #[Test]
  public function adapterFactoryIsUsedByTheFlysystemDriver(): void
  {
    $driver = $this->get(DriverRegistry::class)
      ->createDriver('Sftp', self::CONFIGURATION);

    self::assertInstanceOf(FlysystemDriver::class, $driver);
  }

  #[Test]
  public function factoryCreatesTheSftpAdapter(): void
  {
    self::assertInstanceOf(
      SftpAdapter::class,
      new SftpFactory()->createAdapter(self::CONFIGURATION),
    );
  }

  #[Test]
  public function missingOptionThrowsAnException(): void
  {
    $this->expectException(InvalidConfigurationException::class);
    $this->expectExceptionMessage('The SFTP storage needs the option "root".');

    new SftpFactory()->createAdapter(
      ['root' => ''] + self::CONFIGURATION,
    );
  }

  private function configurationFile(): string
  {
    return Environment::getConfigPath() . '/system/file-storages.yaml';
  }
}
