<?php

declare(strict_types=1);

namespace Jh3ady\InertiaBundle\Tests;

use Jh3ady\InertiaBundle\Inertia;
use Jh3ady\InertiaBundle\Twig\InertiaExtension;
use Jh3ady\InertiaBundle\Twig\InertiaRuntime;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\RuntimeLoader\RuntimeLoaderInterface;

final class InertiaTest extends TestCase
{
    public function testRendersHtmlDocumentOnInitialLoad(): void
    {
        $inertia = $this->createInertia(new Request());

        $response = $inertia->render('Welcome', ['name' => 'Mandataire']);

        self::assertInstanceOf(Response::class, $response);
        self::assertNotInstanceOf(JsonResponse::class, $response);
        self::assertSame('X-Inertia', $response->headers->get('Vary'));

        $page = $this->extractPageFromHtml($response->getContent());
        self::assertSame('Welcome', $page['component']);
        self::assertSame(['name' => 'Mandataire'], $page['props']);
    }

    public function testRendersJsonPageOnInertiaRequest(): void
    {
        $request = new Request();
        $request->headers->set('X-Inertia', 'true');
        $inertia = $this->createInertia($request);

        $response = $inertia->render('Welcome', ['name' => 'Mandataire']);

        self::assertInstanceOf(JsonResponse::class, $response);
        self::assertSame('true', $response->headers->get('X-Inertia'));
        self::assertSame('X-Inertia', $response->headers->get('Vary'));

        $page = json_decode((string) $response->getContent(), true);
        self::assertSame('Welcome', $page['component']);
        self::assertSame(['name' => 'Mandataire'], $page['props']);
        self::assertSame('/dashboard', $page['url']);
        self::assertSame('v1', $page['version']);
    }

    public function testSharedPropsAreMergedIntoEveryResponse(): void
    {
        $request = new Request();
        $request->headers->set('X-Inertia', 'true');
        $inertia = $this->createInertia($request);

        $inertia->share('locale', 'fr');
        $response = $inertia->render('Welcome', ['name' => 'Mandataire']);

        $page = json_decode((string) $response->getContent(), true);
        self::assertSame(['locale' => 'fr', 'name' => 'Mandataire'], $page['props']);
    }

    public function testResetClearsSharedPropsBetweenRequests(): void
    {
        $request = new Request();
        $request->headers->set('X-Inertia', 'true');
        $inertia = $this->createInertia($request);

        $inertia->share('locale', 'fr');
        $inertia->reset();
        $response = $inertia->render('Welcome', ['name' => 'Mandataire']);

        $page = json_decode((string) $response->getContent(), true);
        self::assertSame(['name' => 'Mandataire'], $page['props']);
    }

    public function testPartialReloadKeepsOnlyRequestedPropsAndTrimsWhitespace(): void
    {
        $request = new Request();
        $request->headers->set('X-Inertia', 'true');
        $request->headers->set('X-Inertia-Partial-Component', 'Welcome');
        $request->headers->set('X-Inertia-Partial-Data', 'name, stats');
        $inertia = $this->createInertia($request);

        $response = $inertia->render('Welcome', ['name' => 'Mandataire', 'stats' => [1], 'extra' => 'x']);

        $page = json_decode((string) $response->getContent(), true);
        self::assertSame(['name' => 'Mandataire', 'stats' => [1]], $page['props']);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractPageFromHtml(string $html): array
    {
        self::assertSame(1, preg_match('#<script data-page="app" type="application/json">(.*?)</script>#s', $html, $matches));

        return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    }

    private function createInertia(Request $request): Inertia
    {
        $request->server->set('REQUEST_URI', '/dashboard');
        $requestStack = new RequestStack();
        $requestStack->push($request);

        $twig = new Environment(new ArrayLoader(['app.html.twig' => '{{ inertia() }}']));
        $twig->addExtension(new InertiaExtension());
        $twig->addRuntimeLoader(new class(new InertiaRuntime($requestStack, 'app')) implements RuntimeLoaderInterface {
            public function __construct(private readonly InertiaRuntime $runtime)
            {
            }

            public function load(string $class): ?object
            {
                return $class === InertiaRuntime::class ? $this->runtime : null;
            }
        });

        return new Inertia($requestStack, $twig, 'app.html.twig', 'v1');
    }
}
