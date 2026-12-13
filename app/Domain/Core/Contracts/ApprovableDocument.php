<?php

namespace App\Domain\Core\Contracts;

use App\Models\User;

interface ApprovableDocument
{
    public function onApprovalApproved(User $actor): void;

    public function onApprovalRejected(User $actor, ?string $comment = null): void;
}
