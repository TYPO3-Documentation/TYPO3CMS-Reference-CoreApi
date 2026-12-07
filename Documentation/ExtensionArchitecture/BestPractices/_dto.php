<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\GeneralUtility;

// The actual "plain" DTO, just setters and getters
class PersonDTO
{
  protected string $firstName;
  protected string $lastName;

  public function getFirstName(): string
  {
    return $this->firstName;
  }

  public function setFirstName(string $firstName): void
  {
    $this->firstName = $firstName;
  }

  public function getLastName(): string
  {
    return $this->lastName;
  }

  public function setLastName(string $lastName): void
  {
    $this->lastName = $lastName;
  }
}

// The Extbase domain model entity.
// Note that the getters and setters can be easily mapped
// to the DTO since they have the same names!
class Person extends \TYPO3\CMS\Extbase\DomainObject\AbstractEntity
{
  protected string $firstName;
  protected string $lastName;

  public function getFirstName(): string
  {
    return $this->firstName;
  }

  public function setFirstName(string $firstName): void
  {
    $this->firstName = $firstName;
  }

  public function getLastName(): string
  {
    return $this->lastName;
  }

  public function setLastName(string $lastName): void
  {
    $this->lastName = $lastName;
  }
}

// An Extbase controller utilizing DTO-to-entity transfer
class DtoController extends TYPO3\CMS\Extbase\Mvc\Controller\ActionController
{
  public function __construct(protected MyVendor\MyExtension\Domain\Repository\PersonRepository $personRepository) {}

  public function createAction(): Psr\Http\Message\ResponseInterface
  {
    // Set up a DTO to be filled with input data.
    // The Fluid template would use <f:form> and its helpers.
    $this->view->assign('personDTO', new PersonDTO());
    return $this->htmlResponse();
  }

  public function saveAction(PersonDTO $personDTO): Psr\Http\Message\ResponseInterface
  {
    // Transfer all data to a proper Extbase entity.
    // Create an empty entity first:
    $person = GeneralUtility::makeInstance(Person::class);

    // Use setters/getters for propagation
    $person->setFirstName($personDTO->getFirstName());
    $person->setLastName($personDTO->getLastName());

    // Persist the extbase entity
    $this->personRepository->add($person);

    // The "old" DTO needs no further processing.
    return $this->redirect('create');
  }
}
