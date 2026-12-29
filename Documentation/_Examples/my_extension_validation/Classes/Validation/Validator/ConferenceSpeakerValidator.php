<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionValidation\Validation\Validator;

use TYPO3\CMS\Extbase\Validation\Validator\AbstractValidator;

class ConferenceSpeakerValidator extends AbstractValidator
{
  protected function isValid(mixed $value): void
  {
    if ($value->getStartDate() === null) {
      return;
    }
    $secondsUntilStart = $value->getStartDate()->getTimestamp() - time();
    $weeksUntilStart = (int)($secondsUntilStart / 604800);
    if ($weeksUntilStart < 4 && $value->getSpeaker() === '') {
      $this->addErrorForProperty(
        'speaker',
        $this->translateErrorMessage(
          'my_extension_validation.messages:validator.speakerRequired',
        ),
        1716300100,
      );
    }
  }
}
