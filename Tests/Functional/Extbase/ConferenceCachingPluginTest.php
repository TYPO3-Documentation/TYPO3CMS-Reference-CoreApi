<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use MyVendor\MyExtensionCaching\Service\ConferenceImportService;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;

/**
 * Checks when the plugins of the example extension show a changed record.
 */
final class ConferenceCachingPluginTest extends ConferenceCachingTestCase
{
  #[Test]
  public function listIsCachedUntilExtbaseChangesAConference(): void
  {
    self::assertContains('Alpha Camp City hall', $this->list());

    $this->changeDirectly(self::CONFERENCES, 1, 'Changed directly');
    self::assertContains('Alpha Camp City hall', $this->list());

    $this->renameWithExtbase(1, 'Changed with Extbase');
    self::assertContains('Changed with Extbase City hall', $this->list());
  }

  #[Test]
  public function savingWithoutAPluginDoesNotFlushTheList(): void
  {
    $this->list();

    $conference = $this->findConference(1);
    $conference->setTitle('Changed in a command');
    $persistenceManager = GeneralUtility::makeInstance(PersistenceManager::class);
    $persistenceManager->update($conference);
    $persistenceManager->persistAll();

    self::assertContains('Alpha Camp City hall', $this->list());
  }

  #[Test]
  public function pageIsTaggedWithRelatedRecords(): void
  {
    $this->list();

    self::assertContains(self::LOCATIONS . '_1', $this->pageCacheTags());
  }

  #[Test]
  public function createdConferenceAppearsInTheListAndTheLatest(): void
  {
    $latest = $this->link('/', 'Latest conferences');
    $new = $this->link('/', 'Add a conference');
    self::assertCount(3, $this->list());
    self::assertSame(
      ['Gamma Days', 'Beta Camp', 'Alpha Camp'],
      $this->texts($this->open($latest), '//li'),
    );

    $response = $this->submit($new, ['title' => 'New conference']);

    self::assertSame(303, $response->getStatusCode());
    self::assertContains('New conference', $this->list());
    self::assertSame(
      ['New conference', 'Gamma Days', 'Beta Camp'],
      $this->texts($this->open($latest), '//li'),
    );
  }

  #[Test]
  public function importedConferencesAppearInTheListAndTheLatest(): void
  {
    $latest = $this->link('/', 'Latest conferences');
    $this->list();
    $this->open($latest);

    $service = new ConferenceImportService(
      $this->getConnectionPool(),
      $this->get(CacheManager::class),
    );
    $service->import(['One', 'Two'], 2);

    self::assertCount(5, $this->list());
    self::assertSame(
      ['Two', 'One', 'Gamma Days'],
      $this->texts($this->open($latest), '//li'),
    );
  }

  #[Test]
  public function recommendationsChangeInACachedDetailView(): void
  {
    for ($number = 1; $number <= 20; $number++) {
      $this->addWithExtbase('Conference ' . $number);
    }
    $show = $this->link('/', 'Alpha Camp');
    $this->open($show);
    // Proves below that the detail view itself comes from the cache
    $this->changeDirectly(self::CONFERENCES, 1, 'Changed directly');

    $picks = [];
    for ($visit = 1; $visit <= 8; $visit++) {
      $html = $this->open($show);
      self::assertSame(['Alpha Camp'], $this->texts($html, '//h1'));
      $inArticle = $this->texts($html, '//article//li');
      self::assertCount(3, $inArticle);
      self::assertSame($inArticle, $this->texts($html, '//aside//li'));
      $picks[implode(', ', $inArticle)] = true;
    }

    self::assertGreaterThan(1, count($picks));
  }

  #[Test]
  public function searchShowsTheResultOfEachVisitor(): void
  {
    self::assertSame(
      ['Alpha Camp City hall', 'Beta Camp City hall'],
      $this->search(['searchWord' => 'Camp']),
    );
    self::assertSame(['Gamma Days'], $this->search(['searchWord' => 'Days']));
    self::assertSame(
      ['Beta Camp City hall', 'Alpha Camp City hall'],
      $this->search(['searchWord' => 'Camp', 'descending' => '1']),
    );
  }

  #[Test]
  public function searchesInDifferentFoldersDoNotShareAnEntry(): void
  {
    self::assertCount(3, $this->search([]));
    self::assertSame(['Delta Camp'], $this->search([], '/other-search'));
  }

  #[Test]
  public function changedConferenceRebuildsOnlyItsOwnTeaser(): void
  {
    $this->search([]);
    $this->changeDirectly(self::CONFERENCES, 2, 'Changed directly');
    self::assertContains('Beta Camp City hall', $this->search([]));

    $this->renameWithExtbase(1, 'Aachen Camp');

    // The list is new, but the teaser of the second conference is not
    self::assertSame(
      ['Aachen Camp City hall', 'Beta Camp City hall', 'Gamma Days'],
      $this->search([]),
    );
  }

  #[Test]
  public function newConferenceIsMissingInTheCachedSearchResult(): void
  {
    $this->search([]);
    $this->addWithExtbase('New conference');

    self::assertCount(3, $this->search([]));

    $this->get(CacheManager::class)
      ->getCache('my_extension_caching_list')->flush();
    self::assertCount(4, $this->search([]));
  }

  /**
   * @return list<string>
   */
  private function list(): array
  {
    return $this->texts($this->open('/'), '//li');
  }

  /**
   * @param array<string, string> $values
   * @return list<string>
   */
  private function search(array $values, string $path = '/search'): array
  {
    $response = $this->submit($path, $values);
    self::assertSame(200, $response->getStatusCode());

    return $this->texts((string)$response->getBody(), '//li');
  }

  /**
   * @return list<mixed>
   */
  private function pageCacheTags(): array
  {
    return $this->getConnectionPool()
      ->getConnectionForTable('cache_pages_tags')
      ->select(['tag'], 'cache_pages_tags')
      ->fetchFirstColumn();
  }
}
