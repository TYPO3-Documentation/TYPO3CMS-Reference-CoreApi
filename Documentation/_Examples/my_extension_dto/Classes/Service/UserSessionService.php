<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionDto\Service;

use MyVendor\MyExtensionDto\Domain\Model\Dto\MeasurementsDto;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;

class UserSessionService
{
  public const SESSION_KEY = 'tx_myextensiondto_measurements';

  public function storeIntoSession(
    RequestInterface $request,
    MeasurementsDto $measurementsDto,
  ): void {
    $user = $this->getFrontendUser($request);
    // We use type ses to store the data in the session
    $user->setKey(
      'ses',
      self::SESSION_KEY,
      $measurementsDto->serialize(),
    );
    // Optional: TYPO3 also writes the session data at the end of the request
    $user->storeSessionData();
  }

  public function loadFromSession(RequestInterface $request): ?MeasurementsDto
  {
    $user = $this->getFrontendUser($request);
    $data = $user->getKey('ses', self::SESSION_KEY);
    if (!is_string($data)) {
      return null;
    }
    return MeasurementsDto::deserialize($data);
  }

  private function getFrontendUser(
    RequestInterface $request,
  ): FrontendUserAuthentication {
    // This attribute also exists if no frontend user is logged in
    return $request->getAttribute('frontend.user');
  }
}
