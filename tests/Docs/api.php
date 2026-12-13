<?php

declare(strict_types=1);

$symbol = static function (ReflectionFunctionAbstract $m): string {
    // PHP 8.5 resolves self to the declaring class, including inside union types.
    $type = static fn (ReflectionType $t) => preg_replace_callback(
        '/[\w\\\\]+/',
        static fn (array $part) => $m instanceof ReflectionMethod && $part[0] === $m->class
            ? 'self'
            : preg_replace('/^Collection\\\\/', '', $part[0]),
        (string) $t,
    );
    $args = [];
    foreach ($m->getParameters() as $p) {
        $args[] = ($p->hasType() ? $type($p->getType()).' ' : '')
            .($p->isPassedByReference() ? '&' : '').($p->isVariadic() ? '...' : '').'$'.$p->name
            .($p->isDefaultValueAvailable() ? ' = '.($p->getDefaultValue() === [] ? '[]' : var_export($p->getDefaultValue(), true)) : '');
    }

    return ($m instanceof ReflectionMethod && $m->isStatic() ? 'static ' : '').$m->name.'('.implode(', ', $args).')'.($m->hasReturnType() ? ': '.$type($m->getReturnType()) : '');
};

$api = ['Helpers' => ['collection' => $symbol(new ReflectionFunction('collection'))]];
foreach (['', 'Contracts/', 'Exceptions/'] as $directory) {
    foreach (glob(dirname(__DIR__, 2).'/src/'.$directory.'*.php') as $file) {
        $class = 'Collection\\'.str_replace('/', '\\', $directory).basename($file, '.php');
        $reflection = new ReflectionClass($class);
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->class === $class && !str_contains((string) $method->getDocComment(), '@internal')) {
                $api[$reflection->getShortName()][$method->name] = $symbol($method);
            }
        }
    }
}

return $api;
