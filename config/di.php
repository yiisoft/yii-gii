<?php

declare(strict_types=1);

use Yiisoft\Injector\Injector;
use Yiisoft\Validator\RuleHandlerResolver\RuleHandlerContainer;
use Yiisoft\Validator\Validator;
use Yiisoft\Yii\Gii\Generator\ActiveRecord\Generator as ActiveRecordGenerator;
use Yiisoft\Yii\Gii\Generator\Controller\Generator as ControllerGenerator;
use Yiisoft\Yii\Gii\GeneratorInterface;
use Yiisoft\Yii\Gii\GeneratorProxy;
use Yiisoft\Yii\Gii\Gii;
use Yiisoft\Yii\Gii\GiiInterface;
use Yiisoft\Yii\Gii\ParametersProvider;

/**
 * @var array $params
 */

$params ??= require __DIR__ . '/params.php';

return [
    GiiInterface::class => function (Injector $injector) use ($params): GiiInterface {
        $proxies = [];
        $generators = $params['yiisoft/yii-gii']['generators'];

        // Gii rule handlers need constructor injection even when the application uses the default resolver.
        $validator = $injector->make(Validator::class, [
            'ruleHandlerResolver' => $injector->make(RuleHandlerContainer::class),
            'translationCategory' => $params['yiisoft/validator']['translation.category']
                ?? Validator::DEFAULT_TRANSLATION_CATEGORY,
        ]);

        foreach ($generators as $generator) {
            $class = $generator['class'];
            $parameters = $generator['parameters'] ?? [];
            if ($class === ControllerGenerator::class || $class === ActiveRecordGenerator::class) {
                $parameters['validator'] ??= $validator;
            }
            /**
             * @var $loader Closure(): GeneratorInterface
             */
            $loader = new GeneratorProxy(
                fn() => $injector->make($class, $parameters),
                $class,
            );
            $proxies[$class::getId()] = $loader;
        }
        return new Gii($proxies, []);
    },
    ParametersProvider::class => [
        '__construct()' => [
            'templates' => $params['yiisoft/yii-gii']['parameters']['templates'],
        ],
    ],
];
