<?php

namespace Razecode\ProductLabel\Model;

use Razecode\ProductLabel\Model\ResourceModel\ProductLabel as ProductLabelResource;

class CategoryLabelProvider
{
    /**
     * @var ProductLabelResource
     */
    private $resource;

    /**
     * @var array|null
     */
    private $labels = null;

    public function __construct(ProductLabelResource $resource)
    {
        $this->resource = $resource;
    }

    /**
     * @return array
     */
    private function getActiveLabels(): array
    {
        if ($this->labels === null) {
            $connection = $this->resource->getConnection();
            $select = $connection->select()
                ->from(
                    $this->resource->getMainTable(),
                    ['productlabel_id', 'label_position', 'label_image', 'category_group']
                )
                ->where('is_active = ?', 1);

            $this->labels = [];
            foreach ($connection->fetchAll($select) as $label) {
                if (!empty($label['category_group'])) {
                    $label['category_group'] = explode(',', (string)$label['category_group']);
                    $this->labels[] = $label;
                }
            }
        }

        return $this->labels;
    }

    /**
     * @param array $categoryIds
     * @return array
     */
    public function getLabelsForCategories(array $categoryIds): array
    {
        $labelData = [];

        foreach ($categoryIds as $categoryId) {
            if ((int)$categoryId === 2) {
                continue;
            }

            foreach ($this->getActiveLabels() as $label) {
                if (in_array((string)$categoryId, $label['category_group'], true)) {
                    $labelData[] = $label;
                }
            }
        }

        return $labelData;
    }
}
