<?php

use function Krag\Sroute\{db, notice, page, redirect, sent, validate};

if (sent()) {
    db()->insert('messages', validate([
        'name' => 'required|max:80',
        'email' => 'required|email',
        'message' => 'required|min:10|max:2000',
    ]));
    notice('Thank you. We will write back soon.');

    return redirect('/contact');
}

return page('contact', ['title' => 'Contact']);
