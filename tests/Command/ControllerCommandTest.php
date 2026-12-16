<?php

declare(strict_types=1);

namespace Yiisoft\Yii\Gii\Tests\Command;

use Symfony\Component\Console\Tester\CommandTester;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Validator\RuleHandlerResolver\SimpleRuleHandlerContainer;
use Yiisoft\Validator\RuleHandlerResolverInterface;
use Yiisoft\Yii\Gii\Command\ControllerCommand;
use Yiisoft\Yii\Gii\Tests\TestCase;

final class ControllerCommandTest extends TestCase
{
    public function testGenerateWithDefaultValidatorConfiguration(): void
    {
        $runtime = __DIR__ . '/../runtime';
        $container = $this->getContainer([
            RuleHandlerResolverInterface::class => SimpleRuleHandlerContainer::class,
            ...require __DIR__ . '/../../config/di.php',
            Aliases::class => new Aliases([
                '@root' => $runtime,
                '@src' => $runtime,
                '@runtime' => $runtime,
            ]),
        ]);
        $tester = new CommandTester($container->get(ControllerCommand::class));

        $tester->execute(
            [
                'controllerClass' => 'SampleController',
                '--actions' => 'index',
                '--viewsPath' => '@runtime/gii-views',
            ],
            ['interactive' => false],
        );

        $tester->assertCommandIsSuccessful();
        $this->assertFileExists($runtime . '/Controller/SampleController.php');
        $this->assertFileExists($runtime . '/gii-views/sample/index.php');
    }
}
