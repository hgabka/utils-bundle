<?php

namespace Hgabka\UtilsBundle\Controller;

use Composer\InstalledVersions;
use Hgabka\UtilsBundle\SystemCheck\SystemCheckRunner;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class SystemInfoController extends AbstractController
{
    public function __construct(
        private readonly SystemCheckRunner $runner,
        private readonly string $role = 'ROLE_SUPER_ADMIN',
    ) {
    }

    /**
     * @throws AccessDeniedException
     */
    public function index(): Response
    {
        $this->denyAccessUnlessGranted($this->role);

        $packages = [];
        foreach (InstalledVersions::getInstalledPackages() as $package) {
            if (str_starts_with($package, 'hgabka/')) {
                $packages[$package] = InstalledVersions::getPrettyVersion($package);
            }
        }
        ksort($packages);

        return $this->render('@HgabkaUtils/SystemInfo/index.html.twig', [
            'results' => $this->runner->run(),
            'packages' => $packages,
        ]);
    }

    /**
     * For a monitoring service: says only whether the site works, the details are for the admin.
     */
    public function health(): JsonResponse
    {
        $healthy = $this->runner->isHealthy();
        $response = new JsonResponse(['status' => $healthy ? 'ok' : 'error'], $healthy ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
