<?php
declare(strict_types=1);

namespace InOut\Koha;

final class PatronDTO
{
    public function __construct(
        public readonly string $cardNumber,
        public readonly string $fullName,
        public readonly int $borrowerNumber,
        public readonly string $sex,
        public readonly string $categoryDesc,
        public readonly string $branchName,
        public readonly string $sort1,
        public readonly string $sort2,
        public readonly string $mobile,
        public readonly string $email,
        public readonly ?string $dateExpiry,
        public readonly ?string $debarred,
        public readonly ?string $imageData
    ) {
    }

    public function getWarning(string $today): ?string
    {
        if (!empty($this->debarred)) {
            return 'Patron account is currently restricted in Koha.';
        }
        if (!empty($this->dateExpiry)) {
            $daysLeft = (int)((strtotime($this->dateExpiry) - strtotime($today)) / 86400);
            if ($daysLeft >= 0 && $daysLeft <= 7) {
                return "Membership expires in {$daysLeft} day(s).";
            }
        }
        return null;
    }
}
