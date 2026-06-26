<?php

declare(strict_types=1);

namespace Jh3ady\InertiaBundle\Tests\Twig;

use Jh3ady\InertiaBundle\Inertia;
use Jh3ady\InertiaBundle\Twig\InertiaRuntime;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class InertiaRuntimeTest extends TestCase
{
    public function testRendersMountElementAndPageScript(): void
    {
        $html = $this->render(['component' => 'Welcome', 'props' => ['name' => 'Mandataire']]);

        self::assertStringContainsString('<div id="app"></div>', $html);
        self::assertStringContainsString('<script data-page="app" type="application/json">', $html);
        self::assertStringContainsString('"component":"Welcome"', $html);
    }

    public function testHonoursAnExplicitRootId(): void
    {
        $html = $this->render(['component' => 'Welcome'], id: 'root');

        self::assertStringContainsString('<div id="root"></div>', $html);
        self::assertStringContainsString('<script data-page="root" type="application/json">', $html);
    }

    public function testRendersAnEmptyPageWhenNoneWasStored(): void
    {
        $runtime = new InertiaRuntime($this->requestStack(new Request()), 'app');

        self::assertStringContainsString('type="application/json">[]</script>', $runtime->renderRoot());
    }

    public function testHexEscapesAngleBracketsToPreventScriptTagBreakout(): void
    {
        $html = $this->render([
            'component' => 'Welcome',
            'props' => ['bio' => '</script><script>alert(1)</script>'],
        ]);

        // No literal breakout, and the value still decodes back intact.
        self::assertStringNotContainsString('</script><script>', $html);

        preg_match('#type="application/json">(.*?)</script>#s', $html, $matches);
        $page = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('</script><script>alert(1)</script>', $page['props']['bio']);
    }

    /**
     * @param array<string, mixed> $page
     */
    private function render(array $page, ?string $id = null): string
    {
        $request = new Request();
        $request->attributes->set(Inertia::PAGE_ATTRIBUTE, $page);

        return (new InertiaRuntime($this->requestStack($request), 'app'))->renderRoot($id);
    }

    private function requestStack(Request $request): RequestStack
    {
        $stack = new RequestStack();
        $stack->push($request);

        return $stack;
    }
}
