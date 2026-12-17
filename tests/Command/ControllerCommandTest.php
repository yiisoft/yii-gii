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
        $code = file_get_contents($file);
        $this->assertStringContainsString('__construct(private WebViewRenderer $viewRenderer)', $code);
        $this->assertStringContainsString(
            "\$this->viewRenderer = \$viewRenderer->withViewPath('@runtime/gii-views');",
            $code,
        );
        $this->assertStringContainsString("return \$this->viewRenderer->render('index');", $code);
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
        $this->assertStringContainsString('$this->viewRenderer = $viewRenderer->withViewPath(__DIR__);', $code);
        $this->assertFileExists($directory . '/index.php');
    }

    public function testSourceAliasSelectsSecondDirectory(): void
    {
        $root = __DIR__ . '/../runtime';
        file_put_contents($root . '/composer.json', json_encode([
            'autoload' => ['psr-4' => ['My_Site\\' => ['first/', 'src/']]],
        ]));
        $tester = $this->createTester($root);

        $tester->execute(['controllerClass' => 'My_Post\\PostController'], ['interactive' => false]);

        $tester->assertCommandIsSuccessful();
        $code = file_get_contents($root . '/src/My_Post/PostController.php');
        $this->assertStringContainsString('namespace My_Site\\My_Post;', $code);
    }

    public function testShortNamesHaveSeparateViewsWithoutViewsAlias(): void
    {
        $root = __DIR__ . '/../runtime';
        $tester = $this->createTester($root);
        foreach (['Post', 'Page'] as $name) {
            $tester->execute(['controllerClass' => $name . 'Controller'], ['interactive' => false]);
            $tester->assertCommandIsSuccessful();
            $this->assertFileExists($root . '/src/Controller/' . strtolower($name) . '/index.php');
        }
    }

    public function testRelativeControllersCannotSilentlyShareAView(): void
    {
        $root = __DIR__ . '/../runtime';
        file_put_contents($root . '/composer.json', json_encode(['autoload' => ['psr-4' => ['Site\\' => 'src/']]]));
        $tester = $this->createTester($root);
        $tester->execute(['controllerClass' => 'Web\\PostController'], ['interactive' => false]);

        $status = $tester->execute(['controllerClass' => 'Web\\PageController'], ['interactive' => false]);

        $this->assertSame(1, $status);
        $this->assertStringContainsString('--viewsPath', $tester->getDisplay());
        $this->assertFileDoesNotExist($root . '/src/Web/PageController.php');
    }

    public function testFailedViewWriteDoesNotInstallController(): void
    {
        $root = __DIR__ . '/../runtime';
        $tester = $this->createTester($root);
        touch($root . '/blocked');

        $status = $tester->execute(
            ['controllerClass' => 'PostController', '--viewsPath' => '@root/blocked'],
            ['interactive' => false],
        );

        $this->assertSame(1, $status);
        $this->assertFileDoesNotExist($root . '/src/Controller/PostController.php');
    }

    private function createTester(string $root): CommandTester
    {
        $container = $this->getContainer([
            ...require __DIR__ . '/../../config/di.php',
            Aliases::class => new Aliases(['@root' => $root, '@src' => '@root/src']),
        ]);
        return new CommandTester($container->get(ControllerCommand::class));
    }
}
