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
final class InfoModuleVoter extends PrincipalVoter
{
  protected function supports(string $attribute, mixed $subject): bool
  {
    return $attribute === Scope::ACCESS
      && $subject instanceof ModuleInterface
      && $subject->getIdentifier() === 'web_info_overview';
  }

  protected function voteOnPrincipal(
    string $attribute,
    mixed $subject,
    Principal $principal,
    ?Vote $vote = null,
  ): bool {
    if ($this->hasRole($principal, SecurityRole::ADMIN)) {
      return true;
    }
    $vote?->addReason('Only administrators can open this module.');
    return false;
  }
}
