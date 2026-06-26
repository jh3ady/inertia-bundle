<?php

declare(strict_types=1);

namespace Jh3ady\InertiaBundle\Twig;

use Jh3ady\InertiaBundle\Inertia;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\RuntimeExtensionInterface;

final class InertiaRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly string $rootId,
    ) {
    }

    /**
     * Renders the Inertia root: the mount element plus the page object as a
     * JSON script tag, the way the @inertiajs/react v3 client expects to read it.
     *
     * The JSON is hex-escaped (JSON_HEX_TAG) so a prop value containing
     * "</script>" can never close the tag; the output is therefore safe to emit
     * raw, which is why the Twig function is declared with is_safe => html.
     */
    public function renderRoot(?string $id = null): string
    {
        $id ??= $this->rootId;

        /** @var array<string, mixed> $page */
        $page = $this->requestStack->getCurrentRequest()?->attributes->get(Inertia::PAGE_ATTRIBUTE, []) ?? [];

        $json = json_encode($page, JSON_HEX_TAG | JSON_THROW_ON_ERROR);

        return sprintf(
            '<div id="%1$s"></div><script data-page="%1$s" type="application/json">%2$s</script>',
            htmlspecialchars($id, ENT_QUOTES),
            $json,
        );
    }
}
