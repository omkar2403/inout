<?php
declare(strict_types=1);

namespace InOut\Koha;

/**
 * Koha REST API adapter (/api/v1/patrons) for decoupled/remote kiosk deployments.
 */
final class RestPatronProvider implements PatronProviderInterface
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $authHeader = '',
        private readonly int $timeoutSeconds = 5
    ) {
    }

    public function findActiveByCard(string $cardNumber, string $today): ?PatronDTO
    {
        $url = rtrim($this->baseUrl, '/') . '/api/v1/patrons?cardnumber=' . rawurlencode($cardNumber);
        $headers = ['Accept: application/json'];
        if ($this->authHeader !== '') {
            $headers[] = 'Authorization: ' . $this->authHeader;
        }

        $ctx = stream_context_create([
            'http' => [
                'method'        => 'GET',
                'header'        => implode("\r\n", $headers),
                'timeout'       => $this->timeoutSeconds,
                'ignore_errors' => true,
            ],
        ]);

        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) {
            return null;
        }

        $data = json_decode($body, true);
        if (!is_array($data) || empty($data[0]) || !is_array($data[0])) {
            return null;
        }

        $p = $data[0];
        $expiry = $p['expiry_date'] ?? null;
        if ($expiry !== null && $expiry <= $today) {
            return null;
        }

        $fullName = trim(implode(' ', array_filter([
            $p['title'] ?? '',
            $p['firstname'] ?? '',
            $p['surname'] ?? '',
        ])));

        return new PatronDTO(
            cardNumber: $cardNumber,
            fullName: $fullName,
            borrowerNumber: (int)($p['patron_id'] ?? 0),
            sex: (string)($p['gender'] ?? ''),
            categoryDesc: (string)($p['category_id'] ?? ''),
            branchName: (string)($p['library_id'] ?? ''),
            sort1: (string)($p['statistics_1'] ?? ''),
            sort2: (string)($p['statistics_2'] ?? ''),
            mobile: (string)($p['mobile'] ?? ''),
            email: (string)($p['email'] ?? ''),
            dateExpiry: $expiry,
            debarred: $p['restricted'] ?? null,
            imageData: null
        );
    }
}
