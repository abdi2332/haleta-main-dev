<?php

namespace Helper\SideBar;

class SideBar {
    /**
     * The title of the sidebar
     * this is a translation key
     *
     * @var string
     */
    public $title;

    /**
     * The list of
     * items in that sidebar
     *
     * @var array<int, \Helper\SideBar\SideBarItem>
     */
    public $items;

    public function __construct(string $title, array $items) {
        $this->title = $title;
        $this->items = $items;
    }

    /**
     * Creates a new Sidebar item instance
     *
     * @param string $title
     * @param array<int, \Helper\SideBar\SideBarItem> $items
     *
     * @return \Helper\SideBar\SideBar
     */
    public static function make(string $title, array $items): SideBar {
        return new static($title, $items);
    }

    /**
     * Parses the sidebars
     * and sub items in to an array
     *
     * @return array<int, mixed>
     */
    public function toJson(): array {
        $items = [];
        foreach ($this->items as $item) {
            array_push($items, $item->toJson());
        }

        return [
            'title' => $this->title,
            'items' => $items,
        ];
    }

    /**
     * Create a new sidebar
     * and parse to an array
     *
     * @param array<int, \Helper\SideBar\SideBar>
     *
     * @return array<int, mixed>
     */
    public static function create(array $sideBars): array {
        $json = [];
        foreach ($sideBars as $sideBar) {
            array_push($json, $sideBar->toJson());
        }

        return $json;
    }
}