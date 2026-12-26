<?php

declare(strict_types=1);

namespace App\Core;

use Smarty\Smarty;

final class View
{
    private ?Smarty $smarty = null;

    /** @var array<string, mixed> */
    private array $globals = [];

    public function __construct(private readonly Config $config)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = []): void
    {
        $smarty = $this->smarty();

        foreach ($this->globals + $data as $key => $value) {
            $smarty->assign($key, $value);
        }

        $smarty->display($template . '.tpl');
    }

    public function assignGlobal(string $key, mixed $value): void
    {
        $this->globals[$key] = $value;
    }

    public function getSmarty(): Smarty
    {
        return $this->smarty();
    }

    private function smarty(): Smarty
    {
        if ($this->smarty !== null) {
            return $this->smarty;
        }

        $root = dirname(__DIR__, 2);

        $smarty = new Smarty();
        $smarty->setTemplateDir((string) $this->config->get('SMARTY_TEMPLATE_DIR', $root . '/templates'));
        $smarty->setCompileDir((string) $this->config->get('SMARTY_TEMPLATES_C_DIR', $root . '/var/templates_c'));
        $smarty->setCacheDir((string) $this->config->get('SMARTY_CACHE_DIR', $root . '/var/cache'));
        $smarty->setCaching(Smarty::CACHING_OFF);
        $smarty->setForceCompile($this->isDebug());
        $smarty->setLeftDelimiter('{{');
        $smarty->setRightDelimiter('}}');

        $this->smarty = $smarty;

        return $smarty;
    }

    private function isDebug(): bool
    {
        return in_array(
            strtolower((string) $this->config->get('APP_DEBUG', 'false')),
            ['1', 'true', 'on', 'yes'],
            true,
        );
    }
}
