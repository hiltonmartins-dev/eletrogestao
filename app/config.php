<?php
declare(strict_types=1);
// Edite no VS Code para adaptar à hospedagem. Não publique credenciais no Git.
return [
    'host' => '127.0.0.1', 'port' => 3306, 'database' => 'eletrogestao',
    'user' => 'root', 'password' => '',
    // Vazio: configuração inicial somente a partir de localhost.
    // Na hospedagem, use uma chave longa aleatória antes de abrir setup.php.
    'setup_key' => '',
    'https_only' => false,
];
