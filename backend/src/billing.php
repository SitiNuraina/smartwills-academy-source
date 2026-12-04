<?php
declare(strict_types=1);

function billingAddressFieldLimits(): array
{
    return [
        'billing_address_line1' => 255,
        'billing_address_line2' => 255,
        'billing_city' => 100,
        'billing_state' => 100,
        'billing_postcode' => 20,
        'billing_country' => 100,
    ];
}

function validateBillingAddress(array $input): array
{
    $address = [];
    foreach (billingAddressFieldLimits() as $field => $limit) {
        $value = $input[$field] ?? '';
        if (!is_string($value)) {
            throw new RuntimeException('Enter a valid billing address.');
        }
        $value = trim($value);
        if (strlen($value) > $limit) {
            throw new RuntimeException('Billing address fields exceed their maximum length.');
        }
        $address[$field] = strtoupper($value);
    }

    foreach (['billing_address_line1', 'billing_city', 'billing_postcode', 'billing_country'] as $requiredField) {
        if ($address[$requiredField] === '') {
            throw new RuntimeException('Complete the required billing address fields.');
        }
    }

    return $address;
}

function saveBillingAddress(PDO $db, int $userId, array $input): void
{
    $address = validateBillingAddress($input);
    $statement = $db->prepare(
        'UPDATE users
         SET billing_address_line1 = ?, billing_address_line2 = ?, billing_city = ?,
             billing_state = ?, billing_postcode = ?, billing_country = ?
         WHERE id = ? AND active = 1'
    );
    $statement->execute([
        $address['billing_address_line1'] ?: null,
        $address['billing_address_line2'] ?: null,
        $address['billing_city'] ?: null,
        $address['billing_state'] ?: null,
        $address['billing_postcode'] ?: null,
        $address['billing_country'] ?: null,
        $userId,
    ]);
}
