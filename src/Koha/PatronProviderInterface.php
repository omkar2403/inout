<?php
declare(strict_types=1);

namespace InOut\Koha;

interface PatronProviderInterface
{
    public function findActiveByCard(string $cardNumber, string $today): ?PatronDTO;
}
