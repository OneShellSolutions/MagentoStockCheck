<?php
// Standalone unit tests, no Magento install needed: just load the module's plain classes.
spl_autoload_register(static function (string $class): void {
    $prefix = 'OneShell\\StockCheck\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/../' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
