<?php declare(strict_types=1);

namespace Reqser\Plugin\Service;

use Psr\Log\LoggerInterface;
use Reqser\Plugin\Exception\CmsElementRenderException;
use Reqser\Plugin\Exception\CmsRenderContextException;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotCollection;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CmsSlotsDataResolver;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Adapter\Twig\TemplateFinder;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\Struct\ArrayEntity;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\Context\AbstractSalesChannelContextFactory;
use Shopware\Core\System\SalesChannel\Context\SalesChannelContextService;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use Twig\Environment as TwigEnvironment;
use Twig\Error\LoaderError;

/**
 * Renders a single CMS slot to HTML using Shopware's element resolvers and storefront Twig templates.
 *
 * @see \Tests\Integration\Shopware\T02_Plugin\T18_RenderElementSalesChannelTest Ticket 410, the render has to run in the sales channel the page runs in
 */
class ReqserCmsRenderService
{
    /**
     * Contexts built by this instance, keyed by `{salesChannelId}|{languageId}`. The key
     * `default|default` is the oldest active Storefront channel in its own language.
     *
     * @var array<string, SalesChannelContext>
     */
    private array $cachedSalesChannelContexts = [];

    /**
     * @param EntityRepository<\Shopware\Core\System\SalesChannel\SalesChannelCollection> $salesChannelRepository
     */
    public function __construct(
        private readonly TwigEnvironment $twig,
        private readonly TemplateFinder $templateFinder,
        private readonly EntityRepository $salesChannelRepository,
        private readonly AbstractSalesChannelContextFactory $salesChannelContextFactory,
        private readonly LoggerInterface $logger,
        private readonly CmsSlotsDataResolver $cmsSlotsDataResolver
    ) {
    }

    /**
     * Render CMS element data to HTML
     *
     * Without `$salesChannelId` the element renders in the oldest active Storefront sales
     * channel, as it always did. With it, the element renders in that channel (and in
     * `$languageId`, when given), the context a visitor's page runs in. A resolver that
     * depends on the channel (its theme, its domain) then fills `element.data` like the page.
     *
     * @param string $type
     * @param array<string, mixed> $config
     * @param string|null $salesChannelId Lowercase hex id of an active Storefront channel
     * @param string|null $languageId Lowercase hex id of a language the channel has
     * @return array{html: string, salesChannelId: string, languageId: string} `html` is Base64
     * @throws \RuntimeException If the template is missing or no storefront sales channel exists
     * @throws CmsRenderContextException If the channel or the language cannot be used
     * @throws CmsElementRenderException If the element cannot be rendered in isolation (degradable)
     */
    public function renderCmsElement(
        string $type,
        array $config,
        Context $frameworkContext,
        string|null $salesChannelId = null,
        string|null $languageId = null
    ): array {
        $rendered = $this->renderElementTemplate($type, $config, $frameworkContext, $salesChannelId, $languageId);

        return [
            'html' => base64_encode($rendered['html']),
            'salesChannelId' => $rendered['salesChannelId'],
            'languageId' => $rendered['languageId'],
        ];
    }

    /**
     * Render the element using its Twig template.
     *
     * @param string $type
     * @param array<string, mixed> $config
     * @return array{html: string, salesChannelId: string, languageId: string}
     */
    private function renderElementTemplate(
        string $type,
        array $config,
        Context $frameworkContext,
        string|null $salesChannelId,
        string|null $languageId
    ): array {
        $templatePath = '@Storefront/storefront/element/cms-element-' . $type . '.html.twig';

        $this->templateFinder->reset();

        try {
            $resolvedTemplate = $this->templateFinder->find($templatePath);
        } catch (LoaderError $e) {
            // Template absent — hard error (non-2xx).
            throw new \RuntimeException(
                "Template not found for CMS element type: {$type}. "
                . "TemplateFinder searched all registered bundle namespaces. "
                . "Original error: " . $e->getMessage()
            );
        }

        $salesChannelContext = $this->getSalesChannelContext($frameworkContext, $salesChannelId, $languageId);

        // A per-element render failure is degradable.
        try {
            $slot = $this->buildResolvedSlot($type, $config, $salesChannelContext);

            $html = $this->twig->render($resolvedTemplate, [
                'context' => $salesChannelContext,
                'element' => $slot,
            ]);

            return [
                'html' => $html,
                'salesChannelId' => $salesChannelContext->getSalesChannelId(),
                'languageId' => $salesChannelContext->getContext()->getLanguageId(),
            ];
        } catch (\Throwable $e) {
            throw CmsElementRenderException::forType($type, $e);
        }
    }

    /**
     * Build a CMS slot and resolve its data through Shopware's element resolvers,
     * falling back to a flattened-config ArrayEntity for types without a resolver.
     *
     * @param array<string, mixed> $config
     */
    private function buildResolvedSlot(string $type, array $config, SalesChannelContext $salesChannelContext): CmsSlotEntity
    {
        $slot = new CmsSlotEntity();
        $slot->setId(Uuid::randomHex());
        $slot->setType($type);
        $slot->setSlot($type);
        $slot->setBlockId(Uuid::randomHex());
        $slot->setLocked(false);
        $slot->setCmsBlockVersionId(null);
        $slot->setConfig($config);
        $slot->addTranslated('config', $config);
        $slot->setData(new ArrayEntity($this->flattenConfigValues($config)));

        $this->cmsSlotsDataResolver->resolve(
            new CmsSlotCollection([$slot]),
            new ResolverContext($salesChannelContext, new Request())
        );

        return $slot;
    }

    /**
     * Flatten {value, source} config entries to their raw value, for element types
     * whose template reads element.data.* but which have no resolver.
     *
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private function flattenConfigValues(array $config): array
    {
        $data = [];

        foreach ($config as $key => $value) {
            $data[$key] = (\is_array($value) && \array_key_exists('value', $value)) ? $value['value'] : $value;
        }

        return $data;
    }

    /**
     * @throws CmsRenderContextException If a given channel or language cannot be used
     */
    private function getSalesChannelContext(
        Context $frameworkContext,
        string|null $requestedSalesChannelId = null,
        string|null $requestedLanguageId = null
    ): SalesChannelContext {
        $cacheKey = ($requestedSalesChannelId ?? 'default') . '|' . ($requestedLanguageId ?? 'default');

        if (isset($this->cachedSalesChannelContexts[$cacheKey])) {
            return $this->cachedSalesChannelContexts[$cacheKey];
        }

        $salesChannelId = $requestedSalesChannelId === null
            ? $this->findOldestStorefrontChannelId($frameworkContext)
            : $this->assertUsableChannel($requestedSalesChannelId, $requestedLanguageId, $frameworkContext);

        $options = [];
        if ($requestedLanguageId !== null) {
            $options[SalesChannelContextService::LANGUAGE_ID] = $requestedLanguageId;
        }

        $this->cachedSalesChannelContexts[$cacheKey] = $this->salesChannelContextFactory->create(
            Uuid::randomHex(),
            $salesChannelId,
            $options
        );

        return $this->cachedSalesChannelContexts[$cacheKey];
    }

    private function findOldestStorefrontChannelId(Context $frameworkContext): string
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('typeId', Defaults::SALES_CHANNEL_TYPE_STOREFRONT));
        $criteria->addFilter(new EqualsFilter('active', true));
        $criteria->addSorting(new FieldSorting('createdAt', FieldSorting::ASCENDING));
        $criteria->setLimit(1);

        $salesChannelId = $this->salesChannelRepository->searchIds($criteria, $frameworkContext)->firstId();

        if ($salesChannelId === null) {
            $this->logger->warning('ReqserCmsRenderService: no active storefront sales channel found', [
                'file' => __FILE__,
                'line' => __LINE__,
            ]);
            throw new \RuntimeException(
                'Cannot render CMS element: no active Storefront sales channel exists in this Shopware instance.'
            );
        }

        return $salesChannelId;
    }

    /**
     * The channel has to exist, be active and be a Storefront. A given language has to be one
     * of the channel's languages. There is no fallback: a caller that names a channel wants
     * that channel.
     */
    private function assertUsableChannel(
        string $salesChannelId,
        string|null $languageId,
        Context $frameworkContext
    ): string {
        $criteria = new Criteria([$salesChannelId]);
        $criteria->addFilter(new EqualsFilter('typeId', Defaults::SALES_CHANNEL_TYPE_STOREFRONT));
        $criteria->addFilter(new EqualsFilter('active', true));

        if ($this->salesChannelRepository->searchIds($criteria, $frameworkContext)->firstId() === null) {
            throw CmsRenderContextException::unusableChannel($salesChannelId);
        }

        if ($languageId !== null) {
            $criteria->addFilter(new EqualsFilter('languages.id', $languageId));

            if ($this->salesChannelRepository->searchIds($criteria, $frameworkContext)->firstId() === null) {
                throw CmsRenderContextException::unusableLanguage($salesChannelId, $languageId);
            }
        }

        return $salesChannelId;
    }
}
