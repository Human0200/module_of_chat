<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Service;

use Leadspace\Servicechat\DTO\UserInfoDto;

final class GuestSessionService
{
    private const SESSION_KEY = 'LEADSPACE_SERVICECHAT_GUEST';

    public function getGuestUser(): ?UserInfoDto
    {
        $data = $_SESSION[self::SESSION_KEY] ?? null;
        if (!is_array($data)) {
            return null;
        }

        $id = (int) ($data['id'] ?? 0);
        $fullName = trim((string) ($data['fullName'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));

        if ($id >= 0 || $fullName === '' || $phone === '') {
            return null;
        }

        return new UserInfoDto(
            id: $id,
            name: $fullName,
            lastName: '',
            secondName: '',
            email: '',
            phone: $phone,
            login: 'guest_' . abs($id),
        );
    }

    public function registerGuest(string $fullName, string $phone): UserInfoDto
    {
        $existing = $this->getGuestUser();
        $guestId = $existing?->id ?? -random_int(100000, 1999999999);

        $cleanName = trim($fullName);
        $cleanPhone = trim($phone);

        $_SESSION[self::SESSION_KEY] = [
            'id' => $guestId,
            'fullName' => $cleanName,
            'phone' => $cleanPhone,
        ];

        return new UserInfoDto(
            id: $guestId,
            name: $cleanName,
            lastName: '',
            secondName: '',
            email: '',
            phone: $cleanPhone,
            login: 'guest_' . abs($guestId),
        );
    }
}
