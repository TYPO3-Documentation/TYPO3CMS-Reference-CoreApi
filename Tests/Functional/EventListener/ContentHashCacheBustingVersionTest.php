<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\EventListener;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\SystemResource\Publishing\SystemResourcePublisherInterface;
use TYPO3\CMS\Core\SystemResource\Publishing\UriGenerationOptions;
use TYPO3\CMS\Core\SystemResource\SystemResourceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Checks the listener that uses a hash of the file content as version, on
 * the page on the BeforeCacheBustingVersionIsAddedEvent.
 */
final class ContentHashCacheBustingVersionTest extends FunctionalTestCase
{
  private const FILE = 'typo3temp/assets/cache-busting-test.css';

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension',
  ];

  #[Test]
  public function versionDependsOnTheContentOnly(): void
  {
    $url = $this->generateUrl('a {color: red}', 1000);

    self::assertMatchesRegularExpression('/\.css\?\d+$/', $url);
    self::assertStringEndsNotWith('?1000', $url);
    self::assertSame($url, $this->generateUrl('a {color: red}', 2000));
    self::assertNotSame($url, $this->generateUrl('a {color: blue}', 1000));
  }

  #[Test]
  public function versionInTheFileNameHasDigitsOnly(): void
  {
    // Without a request, TYPO3 reads the setting of the backend
    $GLOBALS['TYPO3_CONF_VARS']['BE']['versionNumberInFilename'] = true;

    self::assertMatchesRegularExpression(
      '/cache-busting-test\.\d+\.css$/',
      $this->generateUrl('a {color: red}', 1000),
    );
  }

  #[Test]
  public function urlWithoutCacheBustingHasNoVersion(): void
  {
    $url = $this->generateUrl(
      'a {color: red}',
      1000,
      new UriGenerationOptions(cacheBusting: false),
    );

    self::assertStringEndsWith('/cache-busting-test.css', $url);
  }

  private function generateUrl(
    string $content,
    int $modificationTime,
    ?UriGenerationOptions $options = null,
  ): string {
    $path = Environment::getPublicPath() . '/' . self::FILE;
    GeneralUtility::mkdir_deep(dirname($path));
    file_put_contents($path, $content);
    touch($path, $modificationTime);
    clearstatcache();

    $resource = $this->get(SystemResourceFactory::class)->createPublicResource(self::FILE);

    return (string)$this->get(SystemResourcePublisherInterface::class)
      ->generateUri($resource, null, $options);
  }
}
