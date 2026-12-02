<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\DTO;

final readonly class UserInfoDto
{
    public function __construct(
        public int $id,
        public string $name,
        public string $lastName,
        public string $secondName,
        public string $email,
        public string $phone,
        public string $login,
    ) {
    }

    public function getFullName(): string
    {
        $parts = array_filter([
            trim($this->lastName),
            trim($this->name),
            trim($this->secondName),
        ]);

        if ($parts !== []) {
            return implode(' ', $parts);
        }

        return $this->login !== '' ? $this->login : ('User #' . $this->id);
    }

    public function getOriginId(): string
    {
        return 'site_user_' . $this->id;
    }
}
