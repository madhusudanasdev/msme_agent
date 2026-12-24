<?php

return [
    'pdf_max_kb' => (int) env('SCHEME_PDF_MAX_KB', 10240),
    'pdftotext' => env('SCHEME_PDFTOTEXT', 'pdftotext'),
];
