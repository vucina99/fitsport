<?php

// Only admin routes are exposed to the browser through Ziggy.
return [
    'groups' => [
        'admin' => ['admin.*'],
    ],
];
