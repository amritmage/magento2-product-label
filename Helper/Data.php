<?php

namespace Razecode\ProductLabel\Helper;

use Magento\Backend\Model\UrlInterface as BackendUrlInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Filesystem;
use Magento\MediaStorage\Model\File\UploaderFactory;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

class Data extends AbstractHelper
{
    const MEDIA_PATH = 'productlabel';

    /**
     * @var BackendUrlInterface
     */
    private $backendUrl;

    /**
     * @var Filesystem
     */
    private $filesystem;

    /**
     * @var UploaderFactory
     */
    private $fileUploaderFactory;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var LoggerInterface
     */
    private $logger;

    public function __construct(
        Context $context,
        BackendUrlInterface $backendUrl,
        Filesystem $filesystem,
        UploaderFactory $fileUploaderFactory,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->backendUrl = $backendUrl;
        $this->filesystem = $filesystem;
        $this->fileUploaderFactory = $fileUploaderFactory;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
    }

    public function getProductLabelUrl()
    {
        return $this->backendUrl->getUrl('razecode/productlabel/products', ['_current' => true]);
    }

    public function getBaseDir()
    {
        return $this->filesystem->getDirectoryRead(DirectoryList::MEDIA)
            ->getAbsolutePath(self::MEDIA_PATH);
    }

    public function getBaseUrl()
    {
        return $this->storeManager->getStore()->getBaseUrl(
            \Magento\Framework\UrlInterface::URL_TYPE_MEDIA
        ) . self::MEDIA_PATH . '/';
    }

    public function getAllowedExt()
    {
        return ['jpg', 'jpeg', 'png', 'gif'];
    }

    public function uploadFile($scope, $model)
    {
        $uploader = $this->fileUploaderFactory->create(['fileId' => $scope]);
        $uploader->setAllowedExtensions($this->getAllowedExt());
        $uploader->setAllowRenameFiles(true);
        $uploader->setFilesDispersion(true);
        $uploader->setAllowCreateFolders(true);

        if ($uploader->save($this->getBaseDir())) {
            $model->setLabelImage($uploader->getUploadedFileName());
        }

        return $model;
    }

    public function uploadedFile($scope, $uploadedFile)
    {
        try {
            $uploader = $this->fileUploaderFactory->create(['fileId' => $scope]);
            $uploader->setAllowedExtensions($this->getAllowedExt());
            $uploader->setAllowRenameFiles(true);
            $uploader->setFilesDispersion(true);
            $uploader->setAllowCreateFolders(true);

            if ($uploader->save($this->getBaseDir())) {
                return $uploader->getUploadedFileName();
            }
        } catch (\Exception $e) {
            $this->logger->error('Razecode ProductLabel upload error: ' . $e->getMessage());
        }

        return $uploadedFile;
    }
}
