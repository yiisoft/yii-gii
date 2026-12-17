<?php
declare(strict_types=1);
/**
 * This is the template for generating a controller class file.
 */

use Yiisoft\Strings\StringHelper;

/* @var $command Yiisoft\Yii\Gii\Generator\Controller\Command */

$viewPath = $command->getViewsPath() === $command->getDirectory()
    ? '__DIR__'
    : var_export($command->getViewsPath(), true);
$classDefinitionParts = [];
$classDefinitionParts[] = StringHelper::baseName($command->getControllerClass());
if (!empty($command->getBaseClass())) {
    $classDefinitionParts[] = 'extends \\' . trim($command->getBaseClass(), '\\');
}
$classDefinition = implode(' ', $classDefinitionParts) . \PHP_EOL;

echo "<?php\n";
?>

declare(strict_types=1);

namespace <?= $command->getControllerNamespace() ?>;

use Psr\Http\Message\ResponseInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final class <?= $classDefinition; ?>
{
    public function __construct(private WebViewRenderer $viewRenderer)
    {
        $this->viewRenderer = $viewRenderer->withViewPath(<?= $viewPath ?>);
    }
<?php foreach ($command->getActions() as $action) : ?>

    public function <?= $action ?>(): ResponseInterface
    {
        return $this->viewRenderer->render('<?= $action ?>');
    }
<?php endforeach; ?>
}
