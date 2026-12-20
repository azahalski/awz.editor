<?php
namespace Awz\Editor;

use Awz\Editor\UserType\Editor as UserTypeEditor;

/**
 * Обработчики админ-форм (совместимый EventManager).
 * main::OnAdminTabControlBegin - отдельный таб формы элемента ИБ
 * для каждого свойства типа awz_editor_json (заголовок таба = название свойства).
 * Поле редактора переносится в таб скриптом содержимого таба.
 */
class AdminTabs
{
    public static function onAdminTabControlBegin(&$form): void
    {
        if (!is_object($form) || !isset($form->tabs) || !is_array($form->tabs)) {
            return;
        }
        if (stripos((string)($_SERVER['SCRIPT_NAME'] ?? ''), 'iblock_element_edit.php') === false) {
            return;
        }

        $iblockId = (int)($_REQUEST['IBLOCK_ID'] ?? 0);
        if (!$iblockId) {
            $elementId = (int)($_REQUEST['ID'] ?? 0);
            if ($elementId > 0) {
                $res = \CIBlockElement::GetList(
                    [],
                    ['ID' => $elementId, 'CHECK_PERMISSIONS' => 'N'],
                    false, false, ['ID', 'IBLOCK_ID']
                );
                if ($row = $res->Fetch()) {
                    $iblockId = (int)$row['IBLOCK_ID'];
                }
            }
        }
        if (!$iblockId) {
            return;
        }

        $res = \CIBlockProperty::GetList(
            ['SORT' => 'ASC', 'ID' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'USER_TYPE' => UserTypeEditor::USER_TYPE]
        );
        while ($prop = $res->Fetch()) {
            $propId = (int)$prop['ID'];
            $name = trim((string)($prop['NAME'] ?? ''));
            if ($name === '') {
                $name = 'Редактор блоков';
            }
            $form->tabs[] = [
                'DIV'    => 'awz_editor_prop_' . $propId,
                'TAB'    => htmlspecialcharsbx($name),
                'ICON'   => '',
                'TITLE'  => htmlspecialcharsbx($name),
                'CONTENT' => self::buildTabContent($propId),
            ];
        }
    }

    /**
     * Слот таба + перенос поля редактора (.awz-editor-prop-field) из строки свойств.
     * Табы рендерятся после первой вкладки (там выводятся свойства), поле уже в DOM.
     * После перезагрузки формы (сохранение) таб редактора выбирается автоматически,
     * если в урле нет явного якоря на другой таб.
     */
    protected static function buildTabContent(int $propId): string
    {
        $slotId = 'awz-editor-tab-' . $propId;
        $slot = htmlspecialcharsbx($slotId);
        $tabDiv = 'awz_editor_prop_' . $propId;

        // селектор без кавычек: содержимое таба админ-форма экранирует (&quot;)
        return '<div id="' . $slot . '" class="awz-editor-tab-slot"></div>'
            . '<script>(function(){'
            . 'var slot=document.getElementById("' . $slotId . '");'
            . 'if(!slot)return;'
            . 'var fields=document.querySelectorAll(".awz-editor-prop-field");'
            . 'for(var i=0;i<fields.length;i++){'
            . 'var f=fields[i];'
            . 'if(parseInt(f.getAttribute("data-prop-id"),10)!==' . $propId . ')continue;'
            . 'var row=f.closest?f.closest("tr"):null;'
            . 'if(row&&!row.contains(slot))row.style.display="none";'
            . 'slot.appendChild(f);'
            . 'break;'
            . '}'
            // авто-выбор таба после перезагрузки (сохранение формы возвращает первую вкладку)
            . 'var sel=function(){'
            . 'try{'
            . 'var div="' . $tabDiv . '";'
            . 'if(window.tabControl&&typeof tabControl.SelectTab==="function"){tabControl.SelectTab(div);return;}'
            . 'if(window.location.hash&&window.location.hash!=="#"+div)return;'
            . 'var a=document.querySelector(\'.adm-detail-tabs-block a[href="#\'+div+\'"],a[data-div="\'+div+\'"],#tab_\'+div);'
            . 'if(a)a.click();'
            . '}catch(e){}'
            . '};'
            . 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",function(){setTimeout(sel,50);});}'
            . 'else{setTimeout(sel,50);}'
            . '})();</script>';
    }
}
