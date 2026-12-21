<?php
namespace Awz\Editor\Controller;

use Awz\Editor\ItemBase as Item;
use Awz\Editor\Iblock;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Loader;

Loader::includeModule('iblock');

/**
 * Базовый контроллер: общие фильтры и хелперы загрузки блоков.
 * Конкретная логика - в трейтах Api\Sections / Api\Items / Api\EditPage,
 * роутинг - через класс Api\Editor (lib/controller/api/editor.php).
 * Endpoint: /bitrix/services/main/ajax.php?action=awz:editor.api.editor.<action>
 */
abstract class Api extends Controller
{
    protected function getDefaultPreFilters(): array
    {
        $filters = parent::getDefaultPreFilters();
        $filters[] = new Csrf();
        return $filters;
    }

    /**
     * Слияние карт экшенов из трейтов
     */
    public static function mergeConfigureActions(array ...$sets): array
    {
        $result = [];
        foreach ($sets as $set) {
            $result = array_merge($result, $set);
        }
        return $result;
    }

    /**
     * Загрузка блока по id: данные строки через Item::loadRow(),
     * TYPE - полное имя класса с неймспейсом, объект - через статический load()
     */
    protected function loadItem(int $id): ?Item
    {
        $row = Item::loadRow($id);
        if (!$row) {
            $this->errorCollection[] = new \Bitrix\Main\Error(
                'Element '.$id.' not found in iblock '.Iblock::getIblockId()
            );
            return null;
        }
        $type = (string)($row['PROPERTIES']['TYPE']['VALUE'] ?? '');
        // TYPE хранит FQN класса; регистр нормализуется через реестр
        $class = $type !== '' && class_exists($type)
            ? $type
            : (\Awz\Editor\Items\Registry::resolveClass($type) ?? '');
        if ($class === '' || !class_exists($class)) {
            $this->errorCollection[] = new \Bitrix\Main\Error(
                'Type unknown: "'.$type.'" (iblock '.($row['IBLOCK_ID'] ?? '').')'
            );
            return null;
        }
        /** @var Item $item */
        $item = $class::load($id);
        if (!$item) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Load error');
            return null;
        }
        return $item;
    }

    /**
     * Проверка прав редактирования настроек модуля
     */
    protected function checkEditSettings(): bool
    {
        if (!\Awz\Editor\Access\AccessController::isEditSettings()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return false;
        }
        return true;
    }

    /**
     * HTML прав по ролям (форма редактирования ACCESS)
     */
    protected function buildRightsHtml(\Awz\Editor\ItemBase $item, string $rowClass = 'awz-editor-rights-row'): string
    {
        $access = $item->getAccess();
        $roles = [];
        $rolesRes = \Awz\Editor\Access\Tables\RoleTable::query()->addSelect('ID')->addSelect('NAME')->exec();
        foreach ($rolesRes as $role) {
            $roles[] = $role;
        }
        if (!$roles) return '';
        $canEditRight = \Awz\Editor\Access\AccessController::isEditRight();
        // общие права ролей на все блоки: соответствующие переключатели отключаются
        $globalRoles = [
            'view' => \Awz\Editor\Access\AccessController::getPermissionRoles(
                (string)\Awz\Editor\Access\Custom\PermissionDictionary::MODULE_ITEM_VIEW
            ),
            'edit' => \Awz\Editor\Access\AccessController::getPermissionRoles(
                (string)\Awz\Editor\Access\Custom\PermissionDictionary::MODULE_ITEM_EDIT
            ),
            'delete' => \Awz\Editor\Access\AccessController::getPermissionRoles(
                (string)\Awz\Editor\Access\Custom\PermissionDictionary::MODULE_ITEM_DELETE
            ),
            'rollback' => \Awz\Editor\Access\AccessController::getPermissionRoles(
                (string)\Awz\Editor\Access\Custom\PermissionDictionary::MODULE_ITEM_ROLLBACK
            ),
        ];
        $result = '<div class="'.($rowClass === 'awz-editor-rights' ? 'awz-editor-rights' : 'awz-rights').'"><b>Права по ролям</b>';
        if (!$canEditRight) {
            $result .= ' <span class="awz-rights-ro">(только просмотр)</span>';
        }
        $rights = ['view' => 'просмотр', 'edit' => 'редактирование', 'delete' => 'удаление', 'rollback' => 'откат'];
        $result .= '<div class="awz-rights-table"><div class="awz-rights-head">'
            .'<span class="awz-rights-role">Роль</span>';
        foreach ($rights as $label) {
            $result .= '<span class="awz-rights-col">'.$label.'</span>';
        }
        $result .= '</div>';
        $idx = 0;
        foreach ($roles as $role) {
            $roleKey = (string)$role['NAME'];
            $roleId = (int)$role['ID'];
            $isGuestRole = \Awz\Editor\PageRights::isGuestRole($roleKey);
            $rowClassFull = $rowClass.($isGuestRole ? ' awz-rights-row-guest' : '');
            $result .= '<div class="'.$rowClassFull.'" data-role="'.htmlspecialcharsbx($roleKey).'">'
                .'<span class="awz-rights-role">'.htmlspecialcharsbx($roleKey).'</span>';
            foreach ($rights as $right => $label) {
                $inputId = 'awz-rights-'.$idx.'-'.$right;
                $isGlobal = !empty($globalRoles[$right][$roleId]);
                $checked = ($isGlobal || ($access[$roleKey][$right] ?? '') === 'Y') ? ' checked' : '';
                if ($isGuestRole) {
                    // роль «Гость»: редактируется только право «просмотр»,
                    // остальные права заблокированы всегда
                    $disabled = ($canEditRight && $right === 'view') ? '' : ' disabled';
                    $title = $right === 'view'
                        ? ''
                        : ' title="Роль «Гость»: доступен только просмотр"';
                } else {
                    // глобально заданное право роли заблокировано для правки,
                    // неактивные права можно включать/выключать
                    $disabled = ($canEditRight && !$isGlobal) ? '' : ' disabled';
                    $title = $isGlobal ? ' title="Право задано глобально для роли"' : '';
                }
                $result .= '<div class="form-check form-switch awz-rights-switch">'
                    .'<input class="form-check-input awz-editor-right" type="checkbox" role="switch" data-right="'.$right.'" id="'.$inputId.'"'.$checked.$disabled.$title.'>'
                    .'<label class="form-check-label" for="'.$inputId.'">'.$label.'</label>'
                    .'</div>';
            }
            $result .= '</div>';
            $idx++;
        }
        $result .= '</div></div>';
        return $result;
    }
}
