<?php

return [
    'status' => [
        '401' => 'Please log in.',
        '403' => 'You are not allowed to do this.',
        '404' => 'Not found.',
        '405' => 'This method is not supported here.',
        '413' => 'The request is too large.',
        '422' => 'Validation failed',
        '429' => 'Too many requests. Please try again later.',
        '500' => 'Something went wrong on our side.',
        '503' => 'The service is not available at the moment.',
    ],
    'credentials' => 'E-mail or password is wrong.',
    'reset_requested' => 'If the address is known, a message with a link is on its way.',
    'reset_failed' => 'The link is invalid or has expired.',
    'duplicate' => 'This already exists.',
    'last_admin' => 'At least one active administrator has to remain.',
    'malformed_json' => 'The body is not valid JSON.',
    'malformed_text' => 'The text is not valid UTF-8 or contains a NUL character.',
    'invalid_cursor' => 'The cursor is invalid.',
    'version_gone' => 'API :version has been switched off, use :successor.',
];
