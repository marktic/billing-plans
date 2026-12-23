<?php

declare(strict_types=1);

use Nip\Config\Config;
use Nip\Container\Container;
use Nip\Inflector\Inflector;

require dirname(__DIR__) . '/vendor/autoload.php';

$container = new Container();
$container->set('inflector', Inflector::instance());
$container->set('config', new Config([], true));
Container::setInstance($container);
