<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use MyVendor\MyExtensionLocalization\Domain\Model\Conference;
use MyVendor\MyExtensionLocalization\Domain\Repository\ConferenceRepository;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Context\LanguageAspectFactory;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\Generic\QuerySettingsInterface;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * A site in English, in Polish without a fallback, and in German with a
 * fallback to English.
 */
abstract class ConferenceLocalizationTestCase extends FunctionalTestCase
{
  protected const TABLE = 'tx_myextensionlocalization_domain_model_conference';
  protected const POLISH = 1;
  protected const GERMAN = 2;

  protected array $coreExtensionsToLoad = [
    'fluid_styled_content',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-localization',
  ];

  protected function setUp(): void
  {
    parent::setUp();
    $this->importCSVDataSet(__DIR__ . '/Fixtures/ConferenceLocalization.csv');
    $this->get(SiteWriter::class)->write('main', [
      'rootPageId' => 1,
      'base' => 'https://www.example.org/',
      'dependencies' => [
        'typo3/fluid-styled-content',
        'myvendor/my-extension-localization',
      ],
      'settings' => [
        'myExtensionLocalization' => [
          'conferenceStoragePid' => 2,
          'frontendUserStoragePid' => 3,
        ],
      ],
      'languages' => [
        $this->language(0, 'English', '/', 'en-US', 'strict', ''),
        $this->language(self::POLISH, 'Polish', '/pl/', 'pl-PL', 'strict', ''),
        $this->language(self::GERMAN, 'German', '/de/', 'de-DE', 'fallback', '0'),
      ],
    ]);
  }

  /**
   * A request can leave a query open on the connection that all tests share
   * in TYPO3 v14. The next test would then still see the old records, so it
   * gets a new connection and a new database file.
   */
  protected function tearDown(): void
  {
    $this->getConnectionPool()->resetConnections();
    unlink($GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default']['path']);
    parent::tearDown();
  }

  /**
   * @return array<string, bool|int|string>
   */
  private function language(
    int $id,
    string $title,
    string $base,
    string $locale,
    string $fallbackType,
    string $fallbacks,
  ): array {
    return [
      'enabled' => true,
      'title' => $title,
      'navigationTitle' => $title,
      'websiteTitle' => '',
      'languageId' => $id,
      'base' => $base,
      'locale' => $locale,
      'flag' => 'global',
      // TYPO3 v14 reads the first option, TYPO3 v15 the second one
      'fallbackType' => $fallbackType,
      'languageMode' => 'overlays',
      'fallbacks' => $fallbacks,
    ];
  }

  protected function aspect(int $languageId): LanguageAspect
  {
    return LanguageAspectFactory::createFromSiteLanguage(
      $this->get(SiteFinder::class)->getSiteByIdentifier('main')
        ->getLanguageById($languageId),
    );
  }

  protected function repository(): ConferenceRepository
  {
    $settings = GeneralUtility::makeInstance(QuerySettingsInterface::class);
    $settings->setStoragePageIds([2]);
    $repository = $this->get(ConferenceRepository::class);
    $repository->setDefaultQuerySettings($settings);

    return $repository;
  }

  /**
   * @param iterable<Conference> $conferences
   * @return list<string>
   */
  protected function titles(iterable $conferences): array
  {
    $titles = [];
    foreach ($conferences as $conference) {
      $titles[] = $conference->getTitle() . ': '
        . $conference->getLocation()?->getName();
    }
    sort($titles);

    return $titles;
  }
}
