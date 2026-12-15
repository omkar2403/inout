<?php
declare(strict_types=1);

namespace InOut\Koha;

use mysqli;

final class MysqlPatronProvider implements PatronProviderInterface
{
    public function __construct(private readonly mysqli $koha)
    {
    }

    public function findActiveByCard(string $cardNumber, string $today): ?PatronDTO
    {
        $stmt = $this->koha->prepare("
            SELECT
                TRIM(CONCAT_WS(' ', COALESCE(b.title, ''), COALESCE(b.firstname, ''), COALESCE(b.surname, ''))) AS fullname,
                b.borrowernumber,
                COALESCE(b.sex, '') AS sex,
                COALESCE(b.sort1, '') AS sort1,
                COALESCE(b.sort2, '') AS sort2,
                COALESCE(b.mobile, '') AS mobile,
                COALESCE(b.email, '') AS email,
                b.dateexpiry,
                b.debarred,
                pi.imagefile,
                COALESCE(c.description, '') AS category_desc,
                COALESCE(br.branchname, '') AS branch_name
            FROM borrowers b
            LEFT JOIN patronimage pi ON pi.borrowernumber = b.borrowernumber
            LEFT JOIN categories c ON c.categorycode = b.categorycode
            LEFT JOIN branches br ON br.branchcode = b.branchcode
            WHERE b.cardnumber = ? AND b.dateexpiry > ?
            LIMIT 1
        ");
        $stmt->bind_param('ss', $cardNumber, $today);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if (!$row) {
            return null;
        }

        return new PatronDTO(
            cardNumber: $cardNumber,
            fullName: (string)$row['fullname'],
            borrowerNumber: (int)$row['borrowernumber'],
            sex: (string)$row['sex'],
            categoryDesc: (string)$row['category_desc'],
            branchName: (string)$row['branch_name'],
            sort1: (string)$row['sort1'],
            sort2: (string)$row['sort2'],
            mobile: (string)$row['mobile'],
            email: (string)$row['email'],
            dateExpiry: $row['dateexpiry'] ?: null,
            debarred: $row['debarred'] ?: null,
            imageData: $row['imagefile'] ?? null
        );
    }
}
