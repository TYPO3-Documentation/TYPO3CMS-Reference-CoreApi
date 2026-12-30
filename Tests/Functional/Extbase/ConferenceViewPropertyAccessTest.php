<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\PropertyAccess;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Checks in which order Fluid looks for a property of an object.
 */
final class ConferenceViewPropertyAccessTest extends FunctionalTestCase
{
  protected bool $initializeDatabase = false;

  /**
   * @return \Generator<string, array{string, string}>
   */
  public static function paths(): \Generator
  {
    yield 'the getter comes first' => ['object.all', 'getter'];
    yield 'then the is method' => ['object.issues', 'is'];
    yield 'then the has method' => ['object.has', 'has'];
    yield 'then the property' => ['object.public', 'property'];
    yield 'a typo renders nothing' => ['object.pubilc', ''];
    yield 'a missing array key renders nothing' => ['data.headlnie', ''];
    yield 'array key' => ['data.headline', 'Hello'];
    yield 'index of an object storage' => ['storage.0.all', 'getter'];
  }

  #[DataProvider('paths')]
  #[Test]
  public function fluidReadsThePath(string $path, string $expected): void
  {
    self::assertSame($expected, $this->render($path));
  }

  #[Test]
  public function protectedPropertyWithoutAMethodThrows(): void
  {
    $this->expectException(\Error::class);
    $this->expectExceptionMessage('Cannot access protected property');

    $this->render('object.protected');
  }

  private function render(string $path): string
  {
    $file = $this->instancePath . '/typo3temp/' . md5($path) . '.html';
    file_put_contents($file, '{' . $path . '}');
    $view = $this->get(ViewFactoryInterface::class)->create(
      new ViewFactoryData(templatePathAndFilename: $file),
    );
    $object = new PropertyAccess();
    $storage = new ObjectStorage();
    $storage->attach($object);
    $view->assignMultiple([
      'object' => $object,
      'storage' => $storage,
      'data' => ['headline' => 'Hello'],
    ]);

    return trim($view->render());
  }
}
