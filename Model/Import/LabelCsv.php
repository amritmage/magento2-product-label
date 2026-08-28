<?php

namespace Razecode\ProductLabel\Model\Import;

use Razecode\ProductLabel\Model\ProductLabelFactory;

class LabelCsv
{
    /**
     * @var ProductLabelFactory
     */
    private $productLabelFactory;

    public function __construct(ProductLabelFactory $productLabelFactory)
    {
        $this->productLabelFactory = $productLabelFactory;
    }

    public function importFromFile(string $filePath): int
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new \RuntimeException(__('Unable to read import file.'));
        }

        $headers = fgetcsv($handle);
        if (!$headers) {
            fclose($handle);
            throw new \RuntimeException(__('CSV file is empty.'));
        }

        $count = 0;
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($headers)) {
                continue;
            }
            $data = array_combine($headers, $row);
            $model = $this->productLabelFactory->create();

            if (!empty($data['productlabel_id'])) {
                $model->load((int)$data['productlabel_id']);
            }

            unset($data['productlabel_id']);
            $model->addData($data);
            $model->save();
            $count++;
        }

        fclose($handle);
        return $count;
    }
}
