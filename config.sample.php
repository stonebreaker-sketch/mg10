<?php
// Vorlage für lokal: als config.php kopieren. Auf dem Server erzeugt GitHub Actions config.php aus den Secrets.
return [
    'einladungscode' => 'START-CODE-HIER',   // Secret EINLADUNGSCODE: nur für das allererste Konto (wird Admin)
    'openai_api_key' => '',                  // Secret OPENAI_API_KEY: optional, für KI-Vorschläge im Eingang
    // 'openai_model' => 'gpt-5-mini',
    // 'data_dir' => '/pfad/ausserhalb/des/webroots',
];
