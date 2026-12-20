<?php
namespace Awz\Editor;

/**
 * Ранее здесь инлайнился site-editor.js на буфере — не работает:
 * на OnEndBufferContent ассеты уже отрендерены, BX.UI.Dialogs не загружен.
 *
 * Подключение расширения перенесено в компоненты editor.page / editor.landingblock:
 * Extension::load(['ui.dialogs.messagebox', 'awz.editor']) вызывается во время
 * рендера страницы, только для пользователей с правом правки (CAN_EDIT).
 */
class Buffer
{
    public static function onEndBufferContent(string &$content): void
    {
        return;
    }
}
