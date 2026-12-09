<?php declare(strict_types=1);

namespace Reqser\Plugin\Core\Api\Controller;

use Psr\Log\LoggerInterface;
use Reqser\Plugin\Core\Api\Attribute\ReqserApiAuth;
use Reqser\Plugin\Service\ReqserCmsRenderService;
use Reqser\Plugin\Service\ReqserCmsTwigFileService;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Admin API Controller for Reqser CMS Operations
 * Accessible only via authenticated API requests
 */
#[Route(defaults: ['_routeScope' => ['api']])]
#[ReqserApiAuth]
class ReqserCmsApiController extends AbstractController
{
    private ReqserCmsTwigFileService $cmsTwigFileService;
    private ReqserCmsRenderService $cmsRenderService;
    private LoggerInterface $logger;

    /**
     * @param ReqserCmsTwigFileService $cmsTwigFileService
     * @param ReqserCmsRenderService $cmsRenderService
     * @param LoggerInterface $logger
     */
    public function __construct(
        ReqserCmsTwigFileService $cmsTwigFileService,
        ReqserCmsRenderService $cmsRenderService,
        LoggerInterface $logger
    ) {
        $this->cmsTwigFileService = $cmsTwigFileService;
        $this->cmsRenderService = $cmsRenderService;
        $this->logger = $logger;
    }

    /**
     * API endpoint to get active storefront Twig template files.
     *
     * @param Request $request
     * @param Context $context
     * @return JsonResponse
     */
    #[Route(
        path: '/api/_action/reqser/cms/twig-files',
        name: 'api.action.reqser.cms.twig_files',
        methods: ['GET']
    )]
    public function getTwigFiles(Request $request, Context $context): JsonResponse
    {
        try {
            $dump = $this->cmsTwigFileService->getAllActiveTwigFiles();
            $twigFiles = $dump['twigFiles'] ?? [];
            $warnings = $dump['warnings'] ?? [];

            $payload = [
                'success' => true,
                'data' => [
                    'twigFiles' => $twigFiles,
                ],
                'timestamp' => date('Y-m-d H:i:s'),
            ];
            if (!empty($warnings)) {
                $payload['data']['_warnings'] = $warnings;
            }

            return new JsonResponse($payload);

        } catch (\Throwable $e) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Error retrieving storefront Twig files',
                'message' => $e->getMessage(),
                'exceptionType' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ], 500);
        }
    }

    /**
     * API endpoint to render a CMS element
     *
     * Body: `type`, `config`, and since 2.0.46 the optional `salesChannelId` and `languageId`.
     * Without them the oldest active Storefront channel is used. A channel that is missing,
     * inactive or not a Storefront, or a language the channel lacks, answers 400.
     *
     * @param Request $request
     * @param Context $context
     * @return JsonResponse
     */
    #[Route(
        path: '/api/_action/reqser/cms/render-element',
        name: 'api.action.reqser.cms.render_element',
        methods: ['POST']
    )]
    public function renderElement(Request $request, Context $context): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            if (!is_array($data)) {
                return new JsonResponse([
                    'success' => false,
                    'error' => 'Invalid JSON in request body'
                ], 400);
            }

            // Validate required parameters
            $type = $data['type'] ?? null;
            $config = $data['config'] ?? null;

            if (empty($type)) {
                return new JsonResponse([
                    'success' => false,
                    'error' => 'Missing required parameter: type (e.g., "text", "image", "html")'
                ], 400);
            }

            if (empty($config)) {
                return new JsonResponse([
                    'success' => false,
                    'error' => 'Missing required parameter: config'
                ], 400);
            }

            // If config is a JSON string (as stored in database), decode it
            if (is_string($config)) {
                $decodedConfig = json_decode($config, true);
                if ($decodedConfig === null && json_last_error() !== JSON_ERROR_NONE) {
                    return new JsonResponse([
                        'success' => false,
                        'error' => 'Invalid JSON in config parameter: ' . json_last_error_msg()
                    ], 400);
                }
                $config = $decodedConfig;
            }

            // Ensure config is now an array
            if (!is_array($config)) {
                return new JsonResponse([
                    'success' => false,
                    'error' => 'Invalid config parameter: must be an object/array or valid JSON string'
                ], 400);
            }

            // Optional render context since 2.0.46: the sales channel and language the page runs in
            $salesChannelId = $data['salesChannelId'] ?? null;
            $languageId = $data['languageId'] ?? null;

            foreach (['salesChannelId' => $salesChannelId, 'languageId' => $languageId] as $name => $value) {
                if ($value !== null && (!\is_string($value) || !Uuid::isValid($value))) {
                    return new JsonResponse([
                        'success' => false,
                        'error' => 'Invalid parameter',
                        'message' => 'The parameter "' . $name . '" must be a valid UUID',
                    ], 400);
                }
            }

            if ($languageId !== null && $salesChannelId === null) {
                return new JsonResponse([
                    'success' => false,
                    'error' => 'Invalid parameter',
                    'message' => 'The parameter "languageId" needs "salesChannelId"',
                ], 400);
            }

            // Render the CMS element
            $rendered = $this->cmsRenderService->renderCmsElement(
                $type,
                $config,
                $context,
                $salesChannelId !== null ? strtolower($salesChannelId) : null,
                $languageId !== null ? strtolower($languageId) : null
            );

            return new JsonResponse([
                'success' => true,
                'data' => [
                    'html' => $rendered['html'],  // Base64 encoded HTML
                    'salesChannelId' => $rendered['salesChannelId'],
                    'languageId' => $rendered['languageId'],
                ],
                'timestamp' => date('Y-m-d H:i:s')
            ]);

        } catch (\Reqser\Plugin\Exception\CmsRenderContextException $e) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Invalid parameter',
                'message' => $e->getMessage(),
            ], 400);
        } catch (\Reqser\Plugin\Exception\CmsElementRenderException $e) {
            // Element cannot be rendered in isolation — degrade to a structured 200 so the caller skips it.
            $previous = $e->getPrevious();
            return new JsonResponse([
                'success' => false,
                'renderable' => false,
                'error' => 'CMS element could not be rendered',
                'message' => $e->getMessage(),
                'elementType' => $e->getElementType(),
                'exceptionType' => $previous !== null ? get_class($previous) : get_class($e),
                'timestamp' => date('Y-m-d H:i:s'),
            ], 200);
        } catch (\Throwable $e) {
            // Return error in API response
            return new JsonResponse([
                'success' => false,
                'error' => 'Error rendering CMS element',
                'message' => $e->getMessage(),
                'exceptionType' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500);
        }
    }
}

