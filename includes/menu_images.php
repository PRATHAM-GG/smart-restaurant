<?php
// Map seeded menu item IDs to local photo assets under assets/menu/.
// Admin-added items (IDs outside this map) keep their emoji fallback.
function menu_item_image($itemId) {
    static $slugs = [
        1  => 'spring-rolls',
        2  => 'paneer-tikka',
        3  => 'soup-of-the-day',
        4  => 'pizza',
        5  => 'burger',
        6  => 'pasta',
        7  => 'noodles',
        8  => 'sandwich',
        9  => 'cold-coffee',
        10 => 'mango-shake',
        11 => 'lemonade',
        12 => 'gulab-jamun',
        13 => 'ice-cream',
        14 => 'brownie',
    ];
    $id = (int)$itemId;
    if (!isset($slugs[$id])) return null;
    $rel = 'assets/menu/' . $slugs[$id] . '.jpg';
    if (!is_file(dirname(__DIR__) . '/' . $rel)) return null;
    return '../' . $rel;
}
