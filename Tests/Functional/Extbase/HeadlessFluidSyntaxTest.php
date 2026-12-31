<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Localization\Locale;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Checks what the chapter says about writing JSON in a Fluid template.
 */
final class HeadlessFluidSyntaxTest extends FunctionalTestCase
{
  protected bool $initializeDatabase = false;

  /**
   * @return array<string, array{string, string}>
   */
  public static function templates(): array
  {
    $tag = '<f:format.json value="{title}" />';

    return [
      'escaping breaks the JSON' => [
        '{"title": ' . $tag . '}',
        '{"title": &quot;A \&quot;b\&quot;&quot;}',
      ],
      'escaping is off' => [
        '{escaping off}{"title": ' . $tag . '}',
        '{"title": "A \"b\""}',
      ],
      'a partial needs its own setting' => [
        '{escaping off}<f:render partial="Title" arguments="{_all}" />',
        '&quot;A \&quot;b\&quot;&quot;',
      ],
      'format.raw replaces the setting' => [
        '{"title": <f:format.raw>' . $tag . '</f:format.raw>}',
        '{"title": "A \"b\""}',
      ],
      'inline syntax inside the braces of an object' => [
        '{escaping off}{"title": {title -> f:format.json()}}',
        '{"title": {title -> f:format.json()}}',
      ],
      'variable inside the braces of an object' => [
        '{escaping off}{"id": {id}}',
        '{"id": {id}}',
      ],
      'inline syntax between two tags' => [
        '{escaping off}{"title": ' . $tag
        . ', "is": {f:if(condition: id, then: \'true\', else: \'false\')}, "t": '
        . $tag . '}',
        '{"title": "A \"b\"", "is": true, "t": "A \"b\""}',
      ],
      'angle brackets' => [
        '{escaping off}<f:format.json value="<b>" />',
        '"\u003Cb\u003E"',
      ],
      'missing value' => [
        '{escaping off}<f:format.json value="{missing}" />',
        'null',
      ],
      'object without a JSON representation' => [
        '{escaping off}<f:format.json value="{locale}" />',
        '{}',
      ],
    ];
  }

  #[Test]
  #[DataProvider('templates')]
  public function templateRenders(string $template, string $expected): void
  {
    $folder = $this->instancePath . '/typo3temp/var/tests/Syntax/';
    if (!is_dir($folder)) {
      mkdir($folder, 0777, true);
    }
    // Each template has a name of its own, as Fluid caches it by its path
    $name = 'T' . md5($template);
    file_put_contents($folder . $name . '.fluid.html', $template);
    file_put_contents(
      $folder . 'Title.fluid.html',
      '<f:format.json value="{title}" />',
    );
    $view = $this->get(ViewFactoryInterface::class)->create(new ViewFactoryData(
      templateRootPaths: [$folder],
      partialRootPaths: [$folder],
    ));
    $view->assignMultiple([
      'id' => 12,
      'title' => 'A "b"',
      'locale' => new Locale('en_US'),
    ]);

    self::assertSame($expected, trim($view->render($name)));
  }
}
