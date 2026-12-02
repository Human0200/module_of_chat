<?php

declare(strict_types=1);

if (class_exists('leadspace_servicechat')) {
    return;
}

use Bitrix\Main\Application;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Config\Configuration;
use Bitrix\Main\Config\Option;
use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\EventManager;
use Bitrix\Main\IO\FileDeleteException;
use Bitrix\Main\IO\InvalidPathException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;
use Bitrix\Main\ORM\Entity;
use Bitrix\Main\ORM\Fields;
use Bitrix\Main\SystemException;
use Leadspace\Servicechat\Internal\DTO\EventSubscriptionDto;
use Leadspace\Servicechat\Internal\Service\ServiceEventScanner;

class leadspace_servicechat extends CModule
{
    private readonly string $moduleFolder;

    public function __construct()
    {
        Loc::loadMessages(__FILE__);

        $this->MODULE_ID = 'leadspace.servicechat';
        $this->MODULE_GROUP_RIGHTS = 'Y';

        $arModuleVersion = [
            'VERSION' => '1.0.0',
            'VERSION_DATE' => '2026-12-02 18:12:00',
        ];

        // @SuppressWarnings("php:S2003")
        include __DIR__ . '/version.php';

        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        $this->MODULE_NAME = Loc::getMessage('LEADSPACE_SERVICECHAT_MODULE_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('LEADSPACE_SERVICECHAT_MODULE_DESCRIPTION');
        $this->PARTNER_NAME = Loc::getMessage('LEADSPACE_SERVICECHAT_PARTNER_NAME');
        $this->PARTNER_URI = Loc::getMessage('LEADSPACE_SERVICECHAT_PARTNER_URI');

        $this->moduleFolder = dirname(__DIR__);
    }

    /**
     * @throws LoaderException
     * @throws InvalidPathException
     * @throws ReflectionException
     * @throws SqlQueryException
     * @throws SystemException
     */
    public function DoInstall(): void
    {
        $this->checkRules();
        if ($this->hasError()) {
            $this->showError();

            return;
        }

        global $APPLICATION, $step;

        $step = (int) $step;
        if ($step < 2) {
            $APPLICATION->includeAdminFile(
                Loc::getMessage('LEADSPACE_SERVICECHAT_INSTALL_TITLE'),
                $this->moduleFolder . '/install/step1.php'
            );

            return;
        }

        $this->installDB();
        $this->installEvents();
        $this->installFiles();

        $APPLICATION->includeAdminFile(
            Loc::getMessage('LEADSPACE_SERVICECHAT_INSTALL_TITLE'),
            $this->moduleFolder . '/install/step2.php'
        );
    }

    private function checkRules(): void
    {
        global $APPLICATION;

        $requiredVersion = '8.1';
        if (version_compare(PHP_VERSION, $requiredVersion, '<')) {
            $APPLICATION->throwException(
                Loc::getMessage(
                    'LEADSPACE_SERVICECHAT_PHP_LOWER',
                    [
                        '#VER#' => $requiredVersion,
                    ]
                )
            );

            return;
        }

        if (!check_bitrix_sessid() || !CurrentUser::get()->isAdmin()) {
            $APPLICATION->throwException(Loc::getMessage('LEADSPACE_SERVICECHAT_ERROR_PERMISSION'));
        }
    }

    private function hasError(): bool
    {
        global $APPLICATION;

        return !empty($APPLICATION->getException());
    }

    /**
     * @throws InvalidPathException
     */
    private function showError(): void
    {
        global $APPLICATION;

        $APPLICATION->includeAdminFile(
            Loc::getMessage('LEADSPACE_SERVICECHAT_MODULE_INSTALL_ERROR'),
            $this->moduleFolder . '/install/error.php'
        );
    }

    /**
     * @throws LoaderException
     * @throws SqlQueryException
     */
    public function InstallDB(): void
    {
        ModuleManager::registerModule($this->MODULE_ID);
        Loader::includeModule($this->MODULE_ID);

        $this->runSqlFile('install.sql');
    }

    /**
     * @throws ReflectionException
     * @throws SystemException
     */
    public function InstallEvents(): void
    {
        foreach ($this->getEventList() as $event) {
            EventManager::getInstance()->registerEventHandler(
                fromModuleId: $event->fromModuleId,
                eventType: $event->eventName,
                toModuleId: $event->toModuleId,
                toClass: $event->className,
                toMethod: $event->handlerMethod,
                sort: $event->sort,
            );
        }
    }

    public function InstallFiles(): void
    {
        $adminPath = __DIR__ . '/admin';
        if (is_dir($adminPath)) {
            copyDirFiles($adminPath, Application::getDocumentRoot() . '/bitrix/admin', true, true);
        }

        $componentsPath = __DIR__ . '/components';
        if (is_dir($componentsPath)) {
            copyDirFiles($componentsPath, Application::getDocumentRoot() . '/bitrix/components', true, true);
        }
    }

    /**
     * @throws ArgumentException
     * @throws FileDeleteException
     * @throws LoaderException
     * @throws ReflectionException
     * @throws SqlQueryException
     * @throws SystemException
     */
    public function DoUninstall(): void
    {
        global $APPLICATION, $step;

        $step = (int) $step;
        if ($step < 2) {
            $APPLICATION->includeAdminFile(
                Loc::getMessage('LEADSPACE_SERVICECHAT_UNINSTALL_TITLE'),
                $this->moduleFolder . '/install/unstep1.php'
            );

            return;
        }

        $this->unInstallEvents();
        $this->unInstallFiles();
        $this->unInstallDB();

        $APPLICATION->includeAdminFile(
            Loc::getMessage('LEADSPACE_SERVICECHAT_UNINSTALL_TITLE'),
            $this->moduleFolder . '/install/unstep2.php'
        );
    }

    /**
     * @throws ArgumentException
     * @throws SystemException
     */
    public function UnInstallEvents(): void
    {
        $entity = Entity::compileEntity(
            'ModuleTable',
            [
                (new Fields\IntegerField('ID'))
                    ->configurePrimary()
                    ->configureAutocomplete(),
                (new Fields\StringField('TO_MODULE_ID')),
            ],
            [
                'table_name' => 'b_module_to_module',
                'namespace' => 'Leadspace\\Servicechat',
            ]
        );
        $class = $entity->getDataClass();
        $eventList = $class::query()
            ->setSelect(['ID'])
            ->where('TO_MODULE_ID', '=', $this->MODULE_ID)
            ->fetchAll();

        foreach ($eventList as $event) {
            $class::delete($event['ID']);
        }

        EventManager::getInstance()->clearLoadedHandlers();
    }

    /**
     * @throws FileDeleteException
     */
    public function UnInstallFiles(): void
    {
        $adminPath = __DIR__ . '/admin';
        if (is_dir($adminPath)) {
            deleteDirFiles($adminPath, Application::getDocumentRoot() . '/bitrix/admin');
        }

        \Bitrix\Main\IO\Directory::deleteDirectory(
            Application::getDocumentRoot() . '/bitrix/components/leadspace/service.chat'
        );
    }

    /**
     * @throws SqlQueryException
     */
    public function UnInstallDB(): void
    {
        $request = Application::getInstance()->getContext()->getRequest();
        if ($request->getPost('save_options') !== 'Y') {
            Option::delete($this->MODULE_ID);
        }

        if ($request->getPost('save_data_sql') !== 'Y') {
            $this->runSqlFile('uninstall.sql');
        }

        ModuleManager::unRegisterModule($this->MODULE_ID);
    }

    /**
     * @throws SqlQueryException
     */
    private function runSqlFile(string $fileName): void
    {
        $connection = Application::getConnection();
        $dbType = $connection->getType();
        $filePath = $this->moduleFolder . '/install/db/' . $dbType . '/' . $fileName;

        if (!is_file($filePath)) {
            return;
        }

        $sqlBatch = file_get_contents($filePath);
        if ($sqlBatch === false || trim($sqlBatch) === '') {
            return;
        }

        foreach ($connection->parseSqlBatch($sqlBatch) as $sql) {
            $connection->query($sql);
        }
    }

    /**
     * @return list<EventSubscriptionDto>
     *
     * @throws ReflectionException
     * @throws SystemException
     */
    private function getEventList(): array
    {
        $config = Configuration::getInstance($this->MODULE_ID)->get('module_config');
        if (empty($config['events'])) {
            return [];
        }

        $scanner = new ServiceEventScanner($this->MODULE_ID);
        $eventList = [];
        foreach ($config['events'] as $class) {
            $eventList = array_merge($eventList, $scanner->scan($class));
        }

        return $eventList;
    }
}
