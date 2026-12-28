<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionValidation\Validation\Validator;

use TYPO3\CMS\Extbase\Validation\Validator\AbstractValidator;

class ConferenceDateValidator extends AbstractValidator
{
  protected string $message =
    'my_extension_validation.messages:validator.endBeforeStart';

  /**
   * @var list<string>
   */
  protected array $translationOptions = ['message'];

  /**
   * @var array<string, array{mixed, string, string}>
   */
  protected $supportedOptions = [
    'message' => [null, 'Custom translation key or message text', 'string'],
  ];

  protected function isValid(mixed $value): void
  {
    if ($value->getStartDate() === null || $value->getEndDate() === null) {
      return;
    }
    if ($value->getEndDate() <= $value->getStartDate()) {
      $this->addErrorForProperty(
        'endDate',
        $this->translateErrorMessage($this->message),
        1716299001,
      );
    }
  }
}
