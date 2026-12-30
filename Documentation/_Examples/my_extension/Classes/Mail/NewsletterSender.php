<?php

declare(strict_types=1);

namespace MyVendor\MyExtension\Mail;

use TYPO3\CMS\Core\Mail\MailerFactory;
use TYPO3\CMS\Core\Mail\MailMessage;

final readonly class NewsletterSender
{
  public function __construct(
    private MailerFactory $mailerFactory,
  ) {}

  public function send(string $recipient, string $text): void
  {
    $email = new MailMessage();
    $email
      ->to($recipient)
      ->subject('Our newsletter')
      ->text($text);

    $this->mailerFactory->getMailer('newsletter')->send($email);
  }
}
