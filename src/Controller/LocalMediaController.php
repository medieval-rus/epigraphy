<?php

declare(strict_types=1);

namespace App\Controller;

use App\DataStorage\LocalMediaStorage;
use App\Persistence\Repository\Media\FileRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Annotation\Route;

final class LocalMediaController extends AbstractController
{
    /** @Route("/media/local/{hash}", name="local_media", requirements={"hash"="[a-f0-9]{32}"}, methods={"GET", "HEAD"}) */
    public function show(string $hash, FileRepository $files, LocalMediaStorage $storage): BinaryFileResponse
    {
        $file = $files->findOneBy(['hash' => $hash]);
        $path = $file ? $storage->getPath($file) : null;
        if (!$path || !is_file($path)) { throw $this->createNotFoundException(); }
        $response = new BinaryFileResponse($path);
        $mime = $file->getMediaType() ?? 'application/octet-stream';
        $inline = in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/bmp', 'image/x-ms-bmp', 'image/tiff', 'application/pdf'], true);
        $response->headers->set('Content-Type', $mime);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->setContentDisposition($inline ? ResponseHeaderBag::DISPOSITION_INLINE : ResponseHeaderBag::DISPOSITION_ATTACHMENT, $file->getFileName());
        return $response;
    }
}
