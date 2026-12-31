<?php

declare(strict_types=1);

namespace MyVendor\MyExtension\Mail;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Mail\MailerFactory;
use TYPO3\CMS\Core\Mail\MailMessage;

final readonly class OrderNotifier
{
  public function __construct(
    private MailerFactory $mailerFactory,
  ) {}

  public function notify(
    ServerRequestInterface $request,
    string $recipient,
  ): void {
    $email = new MailMessage();
    $email
      ->to($recipient)
      ->subject('Your order')
      ->text('Thank you for your order.');

    $this->mailerFactory->getMailerForRequest($request)->send($email);
  }
}
