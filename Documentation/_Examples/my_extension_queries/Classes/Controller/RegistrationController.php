<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionQueries\Controller;

use MyVendor\MyExtensionQueries\Domain\Model\Participant;
use MyVendor\MyExtensionQueries\Domain\Repository\ParticipantRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Mail\MailMessage;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;

class RegistrationController extends ActionController
{
  public function __construct(
    protected readonly ParticipantRepository $participantRepository,
    protected readonly PersistenceManagerInterface $persistenceManager,
    protected readonly MailerInterface $mailer,
  ) {}

  public function newAction(): ResponseInterface
  {
    return $this->htmlResponse();
  }

  public function registerAction(Participant $participant): ResponseInterface
  {
    $this->participantRepository->add($participant);

    // Save now: send() throws an exception if the mail cannot be sent.
    $this->persistenceManager->persistAll();

    $mail = (new MailMessage())
      ->to($participant->getEmail())
      ->subject('Your registration')
      ->text('You are registered for the conference.');
    $this->mailer->send($mail);

    return $this->redirect('confirm');
  }

  public function confirmAction(): ResponseInterface
  {
    return $this->htmlResponse();
  }
}
