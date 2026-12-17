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
        $file = $runtime . '/Controller/SampleController.php';
        $this->assertStringContainsString('use Yiisoft\Yii\View\Renderer\WebViewRenderer;', file_get_contents($file));
        $this->assertStringContainsString("withViewPath('@runtime/gii-views')", file_get_contents($file));
        $this->assertFileExists($runtime . '/gii-views/index.php');
    }

    public function testRelativeController(): void
    {
        $root = __DIR__ . '/../runtime';
        $container = $this->getContainer([
            ...require __DIR__ . '/../../config/di.php',
            Aliases::class => new Aliases(['@root' => $root]),
        ]);
        $tester = new CommandTester($container->get(ControllerCommand::class));
        file_put_contents($root . '/composer.json', json_encode(['autoload' => ['psr-4' => ['Site\\' => 'lib/']]]));

        $tester->execute(['controllerClass' => 'Presentation\\Post\\PostController'], ['interactive' => false]);

        $tester->assertCommandIsSuccessful();
        $directory = $root . '/lib/Presentation/Post';
        $code = file_get_contents($directory . '/PostController.php');
        $this->assertStringContainsString('namespace Site\\Presentation\\Post;', $code);
        $this->assertStringContainsString('withViewPath(__DIR__)', $code);
        $this->assertFileExists($directory . '/index.php');
    }
}
