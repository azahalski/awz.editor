<?php
namespace Awz\Editor\Controller\Api;

use Awz\Editor\Controller\Api as BaseApi;

/**
 * Роутинг-контроллер: все экшены модуля через трейты по логике.
 * Endpoint: /bitrix/services/main/ajax.php?action=awz:editor.api.editor.<action>
 */
class Editor extends BaseApi
{
    use Sections;
    use Items;
    use EditPage;
    use Docs;
    use Stylesets;
    use Quickvariants;
    use Versions;

    public function configureActions(): array
    {
        return self::mergeConfigureActions(
            Sections::getSectionsActions(),
            Items::getItemsActions(),
            EditPage::getEditPageActions(),
            Docs::getDocsActions(),
            Stylesets::getStylesetsActions(),
            Quickvariants::getQuickvariantsActions(),
            Versions::getVersionsActions()
        );
    }
}