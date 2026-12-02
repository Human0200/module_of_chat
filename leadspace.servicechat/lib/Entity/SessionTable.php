<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Entity;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\Type\DateTime;

final class SessionTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'b_leadspace_servicechat_session';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary()
                ->configureAutocomplete(),
            (new IntegerField('USER_ID'))
                ->configureRequired(),
            (new IntegerField('B24_CONTACT_ID'))
                ->configureNullable(),
            (new IntegerField('B24_CHAT_ID'))
                ->configureNullable(),
            (new StringField('LINE_ID'))
                ->configureDefaultValue(''),
            (new DatetimeField('DATE_CREATE'))
                ->configureDefaultValue(static fn (): DateTime => new DateTime()),
            (new DatetimeField('DATE_UPDATE'))
                ->configureDefaultValue(static fn (): DateTime => new DateTime()),
        ];
    }
}
