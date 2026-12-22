<?php

declare(strict_types=1);

namespace Commerce365\MagentoApiExtensions\Service;

use Commerce365\MagentoApiExtensions\Api\Data\AttributeOptionSwatchDataInterface;
use Magento\Catalog\Model\Product\Media\Config;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Io\File;
use Magento\MediaStorage\Model\File\Uploader;
use Magento\Swatches\Helper\Media;

class SwatchUploader
{
    private const ALLOWED_EXTENSIONS = ['png', 'jpg', 'jpeg', 'gif'];

    public function __construct(
        private readonly Filesystem $filesystem,
        private readonly Media $swatchHelper,
        private readonly File $file,
        private readonly Config $config
    ) {}

    public function upload(AttributeOptionSwatchDataInterface $swatchData): string
    {
        $fileContent = base64_decode($swatchData->getFile());

        $filename = basename((string) $swatchData->getFilename());
        if (!in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), self::ALLOWED_EXTENSIONS, true)) {
            throw new LocalizedException(__('Invalid swatch image.'));
        }

        $mediaDirectory = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        $dispersionPath = Uploader::getDispersionPath($filename);
        $mediaDirectory->writeFile(
            $this->config->getBaseTmpMediaPath() . $dispersionPath . '/' . $filename,
            $fileContent
        );

        $newFile = $this->swatchHelper
            ->moveImageFromTmp($dispersionPath . DIRECTORY_SEPARATOR . $filename);
        $this->swatchHelper->generateSwatchVariations($newFile);

        return $newFile;
    }
}
