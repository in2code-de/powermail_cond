<?php

declare(strict_types=1);

namespace In2code\PowermailCond\EventListener;

use In2code\Powermail\Domain\Model\Mail;
use In2code\Powermail\Domain\Repository\MailRepository;
use In2code\Powermail\Events\FormControllerOptinConfirmActionBeforeRenderViewEvent;
use In2code\Powermail\Utility\HashUtility;
use In2code\PowermailCond\Service\ConfirmedOptinMailRegistry;

class RegisterConfirmedOptinMail
{
    public function __construct(
        private readonly ConfirmedOptinMailRegistry $confirmedOptinMailRegistry,
        private readonly MailRepository $mailRepository
    ) {
    }

    public function __invoke(FormControllerOptinConfirmActionBeforeRenderViewEvent $event): void
    {
        $mail = $this->getMail($event);
        if ($mail instanceof Mail && HashUtility::isHashValid($event->getHash(), $mail)) {
            $this->confirmedOptinMailRegistry->setConfirmedMailUid((int)$mail->getUid());
        }
    }

    // powermail 11 passes only the requested uid and dispatches the event before it checks the hash
    private function getMail(FormControllerOptinConfirmActionBeforeRenderViewEvent $event): ?Mail
    {
        $mail = method_exists($event, 'getMail')
            ? $event->getMail()
            : $this->mailRepository->findByUid($event->getMailIdentifier());

        return $mail instanceof Mail ? $mail : null;
    }
}
