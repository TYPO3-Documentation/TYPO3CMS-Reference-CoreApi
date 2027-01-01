<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionSftp\Resource;

use League\Flysystem\FilesystemAdapter;
use League\Flysystem\PhpseclibV3\SftpAdapter;
use League\Flysystem\PhpseclibV3\SftpConnectionProvider;
use TYPO3\CMS\Core\Attribute\AsFileStorageDriver;
use TYPO3\CMS\Core\Resource\Driver\FilesystemAdapterFactoryInterface;
use TYPO3\CMS\Core\Resource\Exception\InvalidConfigurationException;

#[AsFileStorageDriver(identifier: 'Sftp')]
final readonly class SftpFactory implements FilesystemAdapterFactoryInterface
{
  public function createAdapter(array $configuration): FilesystemAdapter
  {
    foreach (['host', 'username', 'password', 'root'] as $option) {
      if (empty($configuration[$option])) {
        throw new InvalidConfigurationException(
          'The SFTP storage needs the option "' . $option . '".',
          1798791000,
        );
      }
    }

    return new SftpAdapter(
      new SftpConnectionProvider(
        $configuration['host'],
        $configuration['username'],
        $configuration['password'],
      ),
      $configuration['root'],
    );
  }
}
