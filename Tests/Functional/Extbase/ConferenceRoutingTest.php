<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Site\Set\SetRegistry;

/**
 * Follows the links of the plugins with each site set of the extension.
 */
final class ConferenceRoutingTest extends ConferenceRoutingTestCase
{
  #[Test]
  public function siteSetsAreValid(): void
  {
    $sets = $this->get(SetRegistry::class);
    foreach (
      ['', '-separate-pages', '-talks', '-archive', '-status', '-fallback']
      as $suffix
    ) {
      self::assertTrue($sets->hasSet('myvendor/my-extension-routing' . $suffix));
    }
  }

  #[Test]
  public function linkWithoutEnhancerHasQueryStringAndCacheHash(): void
  {
    $this->createSite('');
    $link = $this->links('/conferences')['TYPO3 Camp'];

    self::assertStringStartsWith('/conferences?', $link);
    parse_str((string)parse_url($link, PHP_URL_QUERY), $query);
    self::assertSame(
      ['action' => 'show', 'conference' => '1', 'controller' => 'Conference'],
      $query['tx_myextensionrouting_conferences'],
    );
    self::assertArrayHasKey('cHash', $query);
  }

  #[Test]
  public function mainSetRoutesListPaginationAndDetail(): void
  {
    $this->createSite('myvendor/my-extension-routing');
    $links = $this->links('/conferences');

    self::assertSame('/conferences/typo3-camp', $links['TYPO3 Camp']);
    self::assertSame('/conferences/', $links['1']);
    self::assertSame('/conferences/page-2', $links['2']);
    self::assertSame('Conferences', $this->heading('/conferences/'));
    self::assertArrayHasKey(
      'Conference 8',
      $this->links('/conferences/page-2'),
    );
    self::assertSame('TYPO3 Camp', $this->heading('/conferences/typo3-camp'));
    self::assertSame('2025', $this->heading('/conferences/2025'));
  }

  #[Test]
  public function mainSetAnswersWith404(): void
  {
    $this->createSite('myvendor/my-extension-routing');

    $this->assertStatus(404, '/conferences/unknown');
    $this->assertStatus(404, '/conferences/hidden-day');
    $this->assertStatus(404, '/conferences/page-101');
    $this->assertStatus(404, '/conferences/page-two');
  }

  /**
   * The page with the uid 6 has no plugin.
   */
  #[Test]
  public function pageWithoutPluginOpensWithoutTheRecord(): void
  {
    $this->createSite('myvendor/my-extension-routing');

    self::assertSame('', $this->heading('/empty/typo3-camp'));
  }

  #[Test]
  public function actionWithoutRouteKeepsTheQueryString(): void
  {
    $this->createSite('myvendor/my-extension-routing');
    $link = $this->links('/conferences')['Next conference'];
    self::assertStringStartsWith('/conferences?', $link);

    $response = $this->open($link);
    self::assertSame(303, $response->getStatusCode());
    self::assertSame(
      'https://www.example.org/conferences/typo3-camp',
      $response->getHeaderLine('Location'),
    );
  }

  #[Test]
  public function showActionBuildsAnAbsoluteUrl(): void
  {
    $this->createSite('myvendor/my-extension-routing');

    self::assertContains(
      'https://www.example.org/conferences/typo3-camp',
      $this->links('/conferences/typo3-camp'),
    );
  }

  #[Test]
  public function separatePagesSetLinksToTheDetailPage(): void
  {
    $this->createSite('myvendor/my-extension-routing-separate-pages', [
      'settings' => ['myExtensionRouting' => ['detailPageUid' => 4]],
    ]);
    $links = $this->links('/conferences');

    self::assertSame('/conference/typo3-camp', $links['TYPO3 Camp']);
    self::assertSame('/conferences/page-2', $links['2']);
    self::assertSame('TYPO3 Camp', $this->heading('/conference/typo3-camp'));
    $this->assertStatus(404, '/conferences/typo3-camp');
    self::assertSame(
      'https://www.example.org/conference/typo3-camp',
      $this->open($links['Next conference'])->getHeaderLine('Location'),
    );
  }

  #[Test]
  public function missingDetailPageLinksBackToTheListPage(): void
  {
    $this->createSite('myvendor/my-extension-routing-separate-pages');
    $links = $this->links('/conferences');

    self::assertStringStartsWith('/conferences?', $links['TYPO3 Camp']);
    self::assertStringStartsWith(
      'https://www.example.org/conferences?',
      $this->open($links['Next conference'])->getHeaderLine('Location'),
    );
  }

  #[Test]
  public function talksSetRoutesTwoControllers(): void
  {
    $this->createSite('myvendor/my-extension-routing-talks');
    $talks = $this->links('/conferences/typo3-camp')['Talks'];
    self::assertSame('/conferences/typo3-camp/talks', $talks);
    self::assertSame('Talks at TYPO3 Camp', $this->heading($talks));

    $talk = $this->links($talks)['Extbase routing'];
    self::assertSame('/conferences/typo3-camp/talks/extbase-routing', $talk);
    self::assertSame('Extbase routing', $this->heading($talk));
    $this->assertStatus(404, '/conferences/unknown/talks');
  }

  #[Test]
  public function archiveSetRoutesYearMonthAndPage(): void
  {
    $this->createSite('myvendor/my-extension-routing-archive');
    $year = $this->links('/archive/2025');

    self::assertSame('/archive/2025/march', $year['March 2025']);
    self::assertSame('/archive/2025/april', $year['April 2025']);
    self::assertSame('/archive/2025/page-1', $year['1']);

    $month = $this->links('/archive/2025/march');
    self::assertArrayNotHasKey('April 2025', $month);
    self::assertSame('/archive/2025/march/page-1', $month['1']);
    self::assertSame('/archive/2025', $month['All conferences in 2025']);
    $this->assertStatus(404, '/archive/2041');
    $this->assertStatus(404, '/archive/2025/3');
  }

  #[Test]
  public function statusSetTranslatesTheSegment(): void
  {
    $language = [
      'enabled' => true,
      'navigationTitle' => '',
      'flag' => 'global',
    ];
    $this->createSite('myvendor/my-extension-routing-status', [
      'languages' => [
        [
          'title' => 'English',
          'languageId' => 0,
          'base' => '/',
          'locale' => 'en_US.UTF-8',
        ] + $language,
        [
          'title' => 'Deutsch',
          'languageId' => 1,
          'base' => '/de/',
          'locale' => 'de_DE.UTF-8',
        ] + $language,
      ],
    ]);
    $this->getConnectionPool()->getConnectionForTable('pages')->insert('pages', [
      'pid' => 1,
      'title' => 'Konferenzen',
      'slug' => '/konferenzen',
      'module' => 'conferences',
      'sys_language_uid' => 1,
      'l10n_parent' => 3,
    ]);
    $this->getConnectionPool()
      ->getConnectionForTable('tt_content')
      ->insert('tt_content', [
        'pid' => 3,
        'CType' => 'myextensionrouting_conferences',
        'pages' => '2',
        'sys_language_uid' => 1,
        'l18n_parent' => 1,
      ]);

    self::assertSame(
      '/conferences/status/past',
      $this->links('/conferences')['Past'],
    );
    $past = $this->links('/conferences/status/past');
    self::assertArrayHasKey('Symfony Day', $past);
    self::assertArrayNotHasKey('TYPO3 Camp', $past);
    self::assertSame(
      '/de/konferenzen/status/vergangen',
      $this->links('/de/konferenzen')['Past'],
    );
    $this->assertStatus(404, '/de/konferenzen/status/past');
  }

  #[Test]
  public function fallbackSetRedirectsToTheList(): void
  {
    $this->createSite('myvendor/my-extension-routing-fallback');
    self::assertSame('TYPO3 Camp', $this->heading('/conferences/typo3-camp'));

    foreach (['unknown', 'hidden-day', 'any/other/path'] as $path) {
      $response = $this->open('/conferences/' . $path);
      self::assertSame(303, $response->getStatusCode(), $path);
      self::assertSame(
        'https://www.example.org/conferences/',
        $response->getHeaderLine('Location'),
      );
    }
  }
}
