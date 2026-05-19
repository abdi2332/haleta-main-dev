<?php

use App\Constants\FrontendPaths;
use Helper\SideBar\SideBar;
use Helper\SideBar\SideBarItem;

return SideBar::create([
    SideBar::make('menu', [
        SideBarItem::commons('common', null, [
            SideBarItem::manageRegions('fa-solid fa-map', FrontendPaths::MANAGE_REGIONS),
        ]),
    ]),
]);
