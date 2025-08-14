<?php

namespace App\Message;

use Symfony\Component\Messenger\Attribute\AsMessage;

#[AsMessage('async')]
final class IndexProductMessage
{
    public function __construct(public int $productId)
    {
    }
}
