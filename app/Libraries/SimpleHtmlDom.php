<?php

namespace App\Libraries;

// Asegurar que se incluye el archivo con la función str_get_html
require_once app_path('Libraries/simple_html_dom.php');

class SimpleHtmlDom
{
    public function strGetHtml($htmlContent)
    {
        // Llamar a la función global str_get_html() definida en simple_html_dom.php
        return \str_get_html($htmlContent);
    }
}
