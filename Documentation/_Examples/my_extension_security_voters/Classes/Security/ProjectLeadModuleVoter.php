<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionSecurityVoters\Security;

use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use TYPO3\CMS\Backend\Module\ModuleInterface;
use TYPO3\CMS\Core\Attribute\AsSecurityVoter;
use TYPO3\CMS\Core\Authentication\Principal;
use TYPO3\CMS\Core\Security\Authorization\Policy\Scope;
use TYPO3\CMS\Core\Security\Authorization\SecurityRole;
use TYPO3\CMS\Core\Security\Authorization\Voter\PrincipalVoter;

/**
 * @extends PrincipalVoter<string, ModuleInterface>
 */
#[AsSecurityVoter]
final class ProjectLeadModuleVoter extends PrincipalVoter
{
  private const int PROJECT_LEAD_GROUP_ID = 3;

  protected function supports(string $attribute, mixed $subject): bool
  {
    return $attribute === Scope::ACCESS
      && $subject instanceof ModuleInterface
      && $subject->getAccess() === 'projectLead';
  }

  protected function voteOnPrincipal(
    string $attribute,
    mixed $subject,
    Principal $principal,
    ?Vote $vote = null,
  ): bool {
    // A frontend group can have the same ID as the backend group
    if (!$principal->isBackendUser()) {
      return false;
    }
    return $this->hasRole($principal, SecurityRole::ADMIN)
      || in_array(
        self::PROJECT_LEAD_GROUP_ID,
        $principal->context->groupIds,
        true,
      );
  }
}
