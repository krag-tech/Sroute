<?php
// Makes the sample shop's database for both folders.
foreach (['before', 'after'] as $folder) {
    $file = __DIR__.($folder === 'after' ? '/after/site/shop.sqlite' : '/before/shop.sqlite');
    @unlink($file);
    $db = new PDO("sqlite:$file");
    $db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, price INTEGER, about TEXT); CREATE TABLE messages (id INTEGER PRIMARY KEY, name TEXT, email TEXT, message TEXT); CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, password TEXT)');
    $add = $db->prepare('INSERT INTO products (name, price, about) VALUES (?, ?, ?)');
    foreach ([['Clay teapot', 2400, 'Holds four cups.'], ['Cinnamon box', 1850, 'Carved from cinnamon wood.'], ['Coir doormat', 1200, 'Rough, strong and easy to wash.'], ['Brass lamp', 6900, 'Hand polished, 30 cm tall.']] as $row) {
        $add->execute($row);
    }
    $db->prepare('INSERT INTO users (name, password) VALUES (?, ?)')->execute(['sample', md5('sample')]);
}
echo "Made both databases.\n";
