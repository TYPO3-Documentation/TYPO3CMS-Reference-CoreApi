<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use MyVendor\MyExtensionQueries\Domain\Model\Conference;
use MyVendor\MyExtensionQueries\Domain\Repository\ConferenceRepository;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SqlRecorder;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\TypoScript\AST\Node\RootNode;
use TYPO3\CMS\Core\TypoScript\FrontendTypoScript;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Prepares a frontend request in which the repository reads page 2.
 */
abstract class ConferenceQueriesTestCase extends FunctionalTestCase
{
  protected const CONFERENCES = 'tx_myextensionqueries_domain_model_conference';
  protected const COMMENTS = 'tx_myextensionqueries_domain_model_comment';
  protected const SPEAKERS = 'tx_myextensionqueries_domain_model_speaker';
  protected const LOCATIONS = 'tx_myextensionqueries_domain_model_location';
  protected const SPEAKERS_MM = 'tx_myextensionqueries_conference_speaker_mm';

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-queries',
  ];

  protected array $configurationToUseInTestInstance = [
    'DB' => [
      'Connections' => [
        'Default' => [
          'driverMiddlewares' => [
            'sql-recorder' => ['target' => SqlRecorder::class],
          ],
        ],
      ],
    ],
  ];

  protected ConferenceRepository $conferences;
  protected PersistenceManagerInterface $persistenceManager;

  protected function setUp(): void
  {
    parent::setUp();
    $this->importCSVDataSet(__DIR__ . '/Fixtures/ConferenceQueries.csv');
    $this->startRequest(SystemEnvironmentBuilder::REQUESTTYPE_FE);
    $this->conferences = $this->get(ConferenceRepository::class);
    $this->persistenceManager = $this->get(PersistenceManagerInterface::class);
  }

  protected function startRequest(int $applicationType): void
  {
    $typoScript = new FrontendTypoScript(new RootNode(), [], [], []);
    $typoScript->setSetupArray([
      'config.' => [
        'tx_extbase.' => ['persistence.' => ['storagePid' => '2']],
      ],
    ]);
    $request = (new ServerRequest('https://www.example.org/'))
      ->withAttribute('applicationType', $applicationType)
      ->withAttribute('frontend.typoscript', $typoScript);
    $GLOBALS['TYPO3_REQUEST'] = $request;
    $this->get(ConfigurationManagerInterface::class)->setRequest($request);
  }

  protected function find(int $uid): Conference
  {
    $conference = $this->conferences->findByUid($uid);
    self::assertInstanceOf(Conference::class, $conference);

    return $conference;
  }

  /**
   * @param iterable<Conference> $conferences
   * @return list<string>
   */
  protected function titles(iterable $conferences): array
  {
    $titles = [];
    foreach ($conferences as $conference) {
      $titles[] = $conference->getTitle();
    }

    return $titles;
  }

  /**
   * Reads a field without Extbase, also from a record that is deleted.
   */
  protected function stored(string $table, string $field, int $uid): mixed
  {
    $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable($table);
    $queryBuilder->getRestrictions()->removeAll();

    return $queryBuilder
      ->select($field)
      ->from($table)
      ->where($queryBuilder->expr()->eq('uid', $uid))
      ->executeQuery()
      ->fetchOne();
  }
}
