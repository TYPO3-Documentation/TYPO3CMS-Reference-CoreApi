<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionSecurityVoters\Service;

use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use TYPO3\CMS\Backend\Module\ModuleRegistry;
use TYPO3\CMS\Core\Security\Authorization\Policy\Scope;
use TYPO3\CMS\Core\Security\Authorization\SecurityRole;

final readonly class ModuleLinkService
{
  public function __construct(
    private AuthorizationCheckerInterface $authorizationChecker,
    private ModuleRegistry $moduleRegistry,
  ) {}

  public function canOpenPageModule(): bool
  {
    return $this->authorizationChecker->isGranted(
      Scope::ACCESS,
      $this->moduleRegistry->getModule('web_layout'),
    );
  }

  public function isAdministrator(): bool
  {
    return $this->authorizationChecker->isGranted(
      SecurityRole::ADMIN->value,
    );
  }
}
