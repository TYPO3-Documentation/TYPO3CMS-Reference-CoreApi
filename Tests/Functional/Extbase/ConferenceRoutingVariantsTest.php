<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Site\SiteFinder;

/**
 * Changes one option of a working configuration and checks what breaks.
 */
final class ConferenceRoutingVariantsTest extends ConferenceRoutingTestCase
{
  private const PAGE = [
    'type' => 'StaticRangeMapper',
    'start' => '1',
    'end' => '100',
  ];
  private const SLUG = [
    'type' => 'PersistedAliasMapper',
    'tableName' => self::CONFERENCES,
    'routeFieldName' => 'slug',
  ];

  #[Test]
  public function defaultsPutTheStaticTextIntoTheUrlOfTheList(): void
  {
    $this->createSiteWithChanges('Main', ['defaults' => ['page' => '1']]);

    self::assertSame('/conferences/page', $this->links('/conferences')['1']);
  }

  #[Test]
  public function requirementAloneKeepsTheCacheHash(): void
  {
    $this->createSiteWithChanges('Main', [
      'aspects' => ['conference_slug' => self::SLUG],
      'requirements' => ['page' => '\d+'],
    ]);

    self::assertStringStartsWith(
      '/conferences/page-2?cHash=',
      $this->links('/conferences')['2'],
    );
    $this->assertStatus(404, '/conferences/page-2');
  }

  #[Test]
  public function staticWithRequirementNeedsNoCacheHash(): void
  {
    $this->createSiteWithChanges('Main', [
      'aspects' => ['conference_slug' => self::SLUG],
      'requirements' => ['page' => '\d+'],
      'static' => ['page' => true],
    ]);

    self::assertSame('/conferences/page-2', $this->links('/conferences')['2']);
    $this->assertStatus(200, '/conferences/page-2');
  }

  #[Test]
  public function staticWithoutRequirementIsIgnored(): void
  {
    $this->createSiteWithChanges('Main', [
      'aspects' => ['conference_slug' => self::SLUG],
      'static' => ['page' => true],
    ]);

    self::assertStringStartsWith(
      '/conferences/page-2?cHash=',
      $this->links('/conferences')['2'],
    );
  }

  #[Test]
  public function placeholderWithoutAspectHidesTheRoutesAfterIt(): void
  {
    $this->createSiteWithChanges('Main', [
      'routes' => $this->showRouteFirst(),
      'aspects' => ['page' => self::PAGE],
    ]);

    $this->assertStatus(404, '/conferences/page-2');
  }

  #[Test]
  public function placeholderWithMapperDoesNotHideTheRoutesAfterIt(): void
  {
    $this->createSiteWithChanges('Main', [
      'routes' => $this->showRouteFirst(),
    ]);

    self::assertSame('Conferences', $this->heading('/conferences/page-2'));
  }

  #[Test]
  public function placeholderWithFallbackHidesTheRoutesAfterIt(): void
  {
    $this->createSiteWithChanges('Main', [
      'routes' => $this->showRouteFirst(),
      'aspects' => [
        'page' => self::PAGE,
        'conference_slug' => self::SLUG + ['fallbackValue' => null],
      ],
    ]);

    $this->assertStatus(303, '/conferences/page-2');
  }

  #[Test]
  public function fallbackAlsoReceivesAPageOutsideTheRange(): void
  {
    $this->createSiteWithChanges('Main', [
      'aspects' => [
        'page' => self::PAGE,
        'conference_slug' => self::SLUG + ['fallbackValue' => null],
      ],
    ]);

    $this->assertStatus(200, '/conferences/page-2');
    $this->assertStatus(303, '/conferences/page-101');
  }

  #[Test]
  public function requirementKeepsDeeperPathsAwayFromTheFallback(): void
  {
    $this->createSiteWithChanges('Main', [
      'requirements' => ['conference_slug' => '[^/]+'],
      'aspects' => [
        'page' => self::PAGE,
        'conference_slug' => self::SLUG + ['fallbackValue' => null],
      ],
    ]);

    $this->assertStatus(404, '/conferences/any/other/path');
    $this->assertStatus(303, '/conferences/unknown');
    $this->assertStatus(303, '/conferences/page-101');
    $this->assertStatus(200, '/conferences/typo3-camp');
    self::assertSame(
      '/conferences/typo3-camp',
      $this->links('/conferences')['TYPO3 Camp'],
    );
  }

  /**
   * The home page has no plugin, so it opens without a record.
   */
  #[Test]
  public function fallbackWithoutPageLimitHidesEvery404(): void
  {
    $this->createSiteWithChanges('Main', [
      'limitToPages' => null,
      'aspects' => [
        'page' => self::PAGE,
        'conference_slug' => self::SLUG + ['fallbackValue' => null],
      ],
    ]);

    $this->assertStatus(200, '/no-such-page');
    $this->assertStatus(200, '/no/such/page');
  }

  #[Test]
  public function fallbackWithPageLimitKeepsThe404OfOtherPages(): void
  {
    $this->createSiteWithChanges('Main', [
      'aspects' => [
        'page' => self::PAGE,
        'conference_slug' => self::SLUG + ['fallbackValue' => null],
      ],
    ]);

    $this->assertStatus(404, '/no-such-page');
    $this->assertStatus(404, '/no/such/page');
  }

  #[Test]
  public function monthHasToMatchTheMap(): void
  {
    $this->createSite('myvendor/my-extension-routing-archive');

    self::assertSame('/archive/2025/march', $this->archivePath('3'));
    self::assertSame('/archive', $this->archivePath('03'));
    self::assertSame('/archive', $this->archivePath(null));
  }

  #[Test]
  public function textAsFallbackSelectsARecord(): void
  {
    $this->createSiteWithChanges('Main', [
      'aspects' => [
        'conference_slug' => self::SLUG + ['fallbackValue' => '2'],
      ],
    ]);

    self::assertSame('Symfony Day', $this->heading('/conferences/unknown'));
  }

  /**
   * The slug fields of the extension have no leading slash.
   */
  #[Test]
  public function routeValuePrefixBreaksSlugsWithoutLeadingSlash(): void
  {
    $this->createSiteWithChanges('Main', [
      'aspects' => [
        'conference_slug' => self::SLUG + ['routeValuePrefix' => '/'],
      ],
    ]);

    $this->assertStatus(404, '/conferences/typo3-camp');
  }

  #[Test]
  public function routeValuePrefixRemovesTheLeadingSlash(): void
  {
    $this->getConnectionPool()
      ->getConnectionForTable(self::CONFERENCES)
      ->update(self::CONFERENCES, ['slug' => '/typo3-camp'], ['uid' => 1]);
    $this->createSiteWithChanges('Main', [
      'aspects' => [
        'conference_slug' => self::SLUG + ['routeValuePrefix' => '/'],
      ],
    ]);

    self::assertSame(
      '/conferences/typo3-camp',
      $this->links('/conferences')['TYPO3 Camp'],
    );
    self::assertSame('TYPO3 Camp', $this->heading('/conferences/typo3-camp'));
  }

  #[Test]
  public function requirementIsComparedWithTheSlug(): void
  {
    $this->createSiteWithChanges('Main', [
      'requirements' => ['conference_slug' => '\d+'],
    ]);

    self::assertStringStartsWith(
      '/conferences?',
      $this->links('/conferences')['TYPO3 Camp'],
    );
    $this->assertStatus(404, '/conferences/typo3-camp');
  }

  #[Test]
  public function patternMapperUsesTheTitleUnchanged(): void
  {
    $this->createSiteWithChanges('Main', [
      'aspects' => [
        'conference_slug' => [
          'type' => 'PersistedPatternMapper',
          'tableName' => self::CONFERENCES,
          'routeFieldPattern' => '^(?P<title>.+)-(?P<uid>\d+)$',
          'routeFieldResult' => '{title}-{uid}',
        ],
      ],
    ]);
    $link = $this->links('/conferences')['TYPO3 Camp'];

    self::assertSame('/conferences/TYPO3%20Camp-1', $link);
    self::assertSame('TYPO3 Camp', $this->heading($link));
    $this->assertStatus(404, '/conferences/Old%20title-1');
  }

  #[Test]
  public function extensionKeyWorksAsExtensionName(): void
  {
    $this->createSiteWithChanges('Main', [
      'extension' => 'my_extension_routing',
    ]);

    self::assertSame('TYPO3 Camp', $this->heading('/conferences/typo3-camp'));
  }

  #[Test]
  public function namespaceReplacesExtensionAndPlugin(): void
  {
    $this->createSiteWithChanges('Main', [
      'extension' => null,
      'plugin' => null,
      'namespace' => 'tx_myextensionrouting_conferences',
    ]);

    self::assertSame(
      '/conferences/typo3-camp',
      $this->links('/conferences')['TYPO3 Camp'],
    );
    self::assertSame('TYPO3 Camp', $this->heading('/conferences/typo3-camp'));
  }

  #[Test]
  public function enhancerWithoutPageLimitAppliesToEveryPage(): void
  {
    $this->createSiteWithChanges('Main', ['limitToPages' => null]);

    self::assertSame('TYPO3 Camp', $this->heading('/conferences/typo3-camp'));
    $this->assertStatus(200, '/typo3-camp');
  }

  #[Test]
  public function pageLimitAcceptsUids(): void
  {
    $this->createSiteWithChanges('Main', ['limitToPages' => [3]]);

    self::assertSame('TYPO3 Camp', $this->heading('/conferences/typo3-camp'));
    $this->assertStatus(404, '/typo3-camp');
  }

  #[Test]
  public function mapperAcceptsAtMostThousandValues(): void
  {
    $this->createSiteWithChanges('Main', [
      'aspects' => ['page' => ['end' => '1001'] + self::PAGE],
    ]);

    $this->expectException(\LengthException::class);
    $this->open('/conferences');
  }

  #[Test]
  public function mappersOfOneRouteAcceptAtMostTenThousandValues(): void
  {
    $this->createSiteWithChanges('Archive', [
      'aspects' => [
        'year' => ['start' => '2010', 'end' => '2040'] + self::PAGE,
        'month' => [
          'type' => 'StaticValueMapper',
          'map' => array_flip(range(1, 12)),
        ],
        'page' => ['end' => '50'] + self::PAGE,
      ],
    ]);

    $this->expectException(\OverflowException::class);
    $this->open('/archive/2025/3/page-1');
  }

  private function archivePath(?string $month): string
  {
    return $this->get(SiteFinder::class)
      ->getSiteByIdentifier('main')
      ->getRouter()
      ->generateUri(5, [
        'tx_myextensionrouting_archive' => [
          'action' => 'list',
          'controller' => 'Archive',
          'year' => '2025',
          'month' => $month,
        ],
      ])
      ->getPath();
  }

  /**
   * @return list<array<string, mixed>>
   */
  private function showRouteFirst(): array
  {
    return [
      [
        'routePath' => '/{conference_slug}',
        '_controller' => 'Conference::show',
        '_arguments' => ['conference_slug' => 'conference'],
      ],
      [
        'routePath' => '/page-{page}',
        '_controller' => 'Conference::list',
        '_arguments' => ['page' => 'currentPage'],
      ],
    ];
  }
}
