<?php

declare(strict_types=1);

namespace In2code\PowermailCond\Service;

class ConfirmedOptinMailRegistry
{
    private ?int $confirmedMailUid = null;

    public function setConfirmedMailUid(int $mailUid): void
    {
        $this->confirmedMailUid = $mailUid;
    }

    public function isConfirmedMailUid(?int $mailUid): bool
    {
        return $mailUid !== null && $mailUid === $this->confirmedMailUid;
    }
}
