<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionValidation\Controller;

use MyVendor\MyExtensionValidation\Domain\Model\Conference;
use MyVendor\MyExtensionValidation\Validation\Validator\SeatCountValidator;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Extbase\Attribute\Validate;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

class RegistrationController extends ActionController
{
  public function registerAction(
    #[Validate(SeatCountValidator::class, options: ['minimum' => 1])]
    Conference $conference,
  ): ResponseInterface {
    // Only reached when SeatCountValidator passes
    $this->view->assign('conference', $conference);
    return $this->htmlResponse();
  }
}
