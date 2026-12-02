<?php

declare(strict_types=1);

namespace Leadspace\Servicechat\Entity;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\TextField;
use Bitrix\Main\Type\DateTime;

final class MessageTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'b_leadspace_servicechat_message';
    }

    public static function getMap(): array
    {
        return [
            (new IntegerField('ID'))
                ->configurePrimary()
                ->configureAutocomplete(),
            (new IntegerField('SESSION_ID'))
                ->configureRequired(),
            (new StringField('DIRECTION'))
                ->configureDefaultValue('in'),
            (new StringField('AUTHOR_NAME'))
                ->configureDefaultValue(''),
            (new TextField('MESSAGE_TEXT'))
                ->configureRequired(),
            (new IntegerField('B24_MESSAGE_ID'))
                ->configureNullable(),
            (new DatetimeField('DATE_CREATE'))
                ->configureDefaultValue(static fn (): DateTime => new DateTime()),
        ];
    }
}
