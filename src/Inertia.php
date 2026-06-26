<?php

declare(strict_types=1);

namespace Jh3ady\InertiaBundle;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Environment;

/**
 * Server-side adapter for the Inertia.js v3 protocol.
 *
 * On the first visit it renders the root Twig template, which embeds the page
 * through the {{ inertia() }} function; on subsequent Inertia visits it returns
 * the page object as JSON and the client-side adapter swaps the component.
 */
final class Inertia implements ResetInterface
{
    /**
     * Request attribute under which the page object is stored for the
     * {{ inertia() }} Twig function to read back.
     */
    public const PAGE_ATTRIBUTE = '_inertia_page';

    private const HEADER_INERTIA = 'X-Inertia';
    private const HEADER_PARTIAL_COMPONENT = 'X-Inertia-Partial-Component';
    private const HEADER_PARTIAL_DATA = 'X-Inertia-Partial-Data';

    /** @var array<string, mixed> */
    private array $sharedProps = [];

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly Environment $twig,
        private readonly string $rootView,
        private readonly ?string $version = null,
    ) {
    }

    public function share(string $key, mixed $value): void
    {
        $this->sharedProps[$key] = $value;
    }

    /**
     * Clears per-request state. Symfony calls this between requests on
     * persistent worker runtimes (FrankenPHP, RoadRunner) so shared props
     * cannot leak from one request into the next.
     */
    public function reset(): void
    {
        $this->sharedProps = [];
    }

    /**
     * @param array<string, mixed> $props
     */
    public function render(string $component, array $props = []): Response
    {
        $request = $this->requestStack->getCurrentRequest();

        $page = [
            'component' => $component,
            'props' => $this->resolveProps($component, array_merge($this->sharedProps, $props), $request),
            'url' => $request?->getRequestUri() ?? '/',
            'version' => $this->version,
        ];

        if ($request?->headers->has(self::HEADER_INERTIA)) {
            return new JsonResponse($page, Response::HTTP_OK, [
                self::HEADER_INERTIA => 'true',
                'Vary' => self::HEADER_INERTIA,
            ]);
        }

        // The page is read back by the {{ inertia() }} Twig function.
        $request?->attributes->set(self::PAGE_ATTRIBUTE, $page);

        return new Response(
            $this->twig->render($this->rootView),
            Response::HTTP_OK,
            ['Vary' => self::HEADER_INERTIA],
        );
    }

    /**
     * On a partial reload the client asks for a subset of the props of the same
     * component; everything else is dropped to keep the payload small.
     *
     * @param array<string, mixed> $props
     *
     * @return array<string, mixed>
     */
    private function resolveProps(string $component, array $props, ?Request $request): array
    {
        if ($request === null) {
            return $props;
        }

        $isPartial = $request->headers->get(self::HEADER_PARTIAL_COMPONENT) === $component
            && $request->headers->has(self::HEADER_PARTIAL_DATA);

        if (!$isPartial) {
            return $props;
        }

        $only = array_filter(
            array_map('trim', explode(',', (string) $request->headers->get(self::HEADER_PARTIAL_DATA))),
            static fn (string $key): bool => $key !== '',
        );

        return array_intersect_key($props, array_flip($only));
    }
}
