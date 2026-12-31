<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Site\Set\SetRegistry;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Checks the page, its menus, and its content elements in the JSON.
 */
final class ConferenceHeadlessPageTest extends ConferenceHeadlessTestCase
{
  #[Test]
  public function siteSetsAreValid(): void
  {
    $sets = $this->get(SetRegistry::class);

    self::assertTrue($sets->hasSet('myvendor/my-extension-headless'));
    self::assertTrue($sets->hasSet('myvendor/my-extension-headless-cors'));
  }

  #[Test]
  public function pageIsDeliveredWithItsLanguages(): void
  {
    $page = $this->openJson('/conferences/page.json');

    self::assertSame(3, $page['id']);
    self::assertSame('Conferences "2027"', $page['title']);
    self::assertSame('Upcoming conferences', $page['description']);
    self::assertSame('en-us', $page['hreflang']);
    self::assertSame([
      [
        'title' => 'English',
        'hreflang' => 'en-us',
        'link' => self::HOST . '/conferences',
        'active' => true,
        'available' => true,
      ],
      [
        'title' => 'Deutsch',
        'hreflang' => 'de-DE',
        'link' => self::HOST . '/de/konferenzen',
        'active' => false,
        'available' => true,
      ],
    ], $page['languages']);
  }

  #[Test]
  public function rootPageAndTranslationHaveTheSuffix(): void
  {
    self::assertSame(1, $this->openJson('/page.json')['id']);

    $page = $this->openJson('/de/konferenzen/page.json');
    self::assertSame('Konferenzen', $page['title']);
    self::assertSame('de-DE', $page['hreflang']);
    self::assertSame('Treffen', $page['content']['main'][0]['header']);
  }

  #[Test]
  public function missingTranslationIsNotAvailable(): void
  {
    $german = $this->openJson('/conferences/europe/page.json')['languages'][1];

    self::assertFalse($german['available']);
    self::assertSame('', $german['link']);
  }

  #[Test]
  public function menuHasTwoLevelsAndLeavesOutRestrictedPages(): void
  {
    $menu = $this->openJson('/conferences/europe/page.json')['menu'];

    self::assertSame(
      ['Conferences "2027"', 'Seats'],
      array_column($menu, 'title'),
    );
    self::assertTrue($menu[0]['active']);
    self::assertFalse($menu[0]['current']);
    self::assertSame([[
      'title' => 'Europe',
      'link' => self::HOST . '/conferences/europe',
      'active' => true,
      'current' => true,
      'children' => [],
    ]], $menu[0]['children']);
  }

  #[Test]
  public function contentElementsHaveCommonFieldsAndData(): void
  {
    $elements = $this->openJson('/conferences/page.json')['content']['main'];

    self::assertSame(1, $elements[0]['uid']);
    self::assertSame('textmedia', $elements[0]['type']);
    self::assertSame('Meet & greet', $elements[0]['header']);
    self::assertSame(
      self::HOST . '/conferences/europe',
      $elements[0]['headerLink'],
    );
    // The templates have no section for the content type html
    self::assertSame([
      'uid' => 2,
      'type' => 'html',
      'header' => '',
      'headerLink' => '',
      'data' => null,
    ], $elements[1]);
  }

  #[Test]
  public function richTextHasUrlsAndIsSanitized(): void
  {
    $elements = $this->openJson('/conferences/page.json')['content']['main'];
    $html = $elements[0]['data']['bodytext'];

    self::assertStringContainsString(
      '<a href="' . self::HOST . '/conferences">more</a>',
      $html,
    );
    self::assertStringNotContainsString('onclick', $html);
    self::assertStringNotContainsString('<script>', $html);
  }

  #[Test]
  public function shortcutDeliversTheReferencedElements(): void
  {
    $elements = $this->openJson('/conferences/page.json')['content']['main'];

    self::assertSame([[
      'uid' => 4,
      'type' => 'text',
      'header' => 'Referenced',
      'headerLink' => '',
      'data' => ['bodytext' => '<p>Text</p>'],
    ]], $elements[2]['data']['records']);
  }

  #[Test]
  public function imageIsScaled(): void
  {
    $this->addImage();
    $elements = $this->openJson('/conferences/page.json')['content']['main'];
    $asset = $elements[0]['data']['assets'][0];

    self::assertSame('image/png', $asset['mimeType']);
    self::assertSame('The "venue"', $asset['alternative']);
    self::assertStringStartsWith(
      self::HOST . '/fileadmin/_processed_/',
      $asset['url'],
    );
    $size = getimagesize(
      $this->instancePath . parse_url($asset['url'], PHP_URL_PATH),
    );
    self::assertSame(1200, $size[0] ?? 0);
  }

  private function addImage(): void
  {
    $image = imagecreatetruecolor(1600, 100);
    $path = GeneralUtility::tempnam('venue', '.png');
    imagepng($image, $path);
    $storage = $this->get(StorageRepository::class)->getDefaultStorage();
    self::assertNotNull($storage);
    $file = $storage->addFile($path, $storage->getRootLevelFolder(), 'venue.png');
    $connectionPool = $this->getConnectionPool();
    $connectionPool->getConnectionForTable('sys_file_reference')
      ->insert('sys_file_reference', [
        'pid' => 3,
        'uid_local' => $file->getUid(),
        'uid_foreign' => 1,
        'tablenames' => 'tt_content',
        'fieldname' => 'assets',
        'alternative' => 'The "venue"',
      ]);
    $connectionPool->getConnectionForTable('tt_content')
      ->update('tt_content', ['assets' => 1], ['uid' => 1]);
  }
}
