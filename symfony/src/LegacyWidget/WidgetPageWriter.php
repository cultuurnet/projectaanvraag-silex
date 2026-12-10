<?php

namespace App\LegacyWidget;

use App\Widget\WidgetPageRepositoryInterface;
use CultuurNet\ProjectAanvraag\Widget\Entities\WidgetPageEntity;
use CultuurNet\ProjectAanvraag\Widget\WidgetPageInterface;
use CultuurNet\ProjectAanvraag\Widget\WidgetType\Facets;
use CultuurNet\ProjectAanvraag\Widget\WidgetType\SearchResults;

/**
 * Port of the Silex widget page command handlers (src/Widget/CommandHandler).
 *
 * The pages are WidgetPageEntity objects from LegacyWidgetPageFactory or the Silex deserializer.
 */
final class WidgetPageWriter
{
    private WidgetPageRepositoryInterface $repository;

    private WidgetPageDocumentMapper $mapper;

    private UuidGenerator $uuidGenerator;

    private string $layoutCacheDirectory;

    public function __construct(
        WidgetPageRepositoryInterface $repository,
        WidgetPageDocumentMapper $mapper,
        UuidGenerator $uuidGenerator,
        string $layoutCacheDirectory
    ) {
        $this->repository = $repository;
        $this->mapper = $mapper;
        $this->uuidGenerator = $uuidGenerator;
        $this->layoutCacheDirectory = $layoutCacheDirectory;
    }

    /**
     * CreateWidgetPageCommandHandler: stores a new page as a draft.
     */
    public function create(WidgetPageEntity $widgetPage, string $userId, int $requestTime): void
    {
        $widgetPage->setId($this->uuidGenerator->generate());
        $widgetPage->setVersion(WidgetPageInterface::CURRENT_VERSION);
        $widgetPage->setAsDraft();
        $widgetPage->setCreatedBy($userId);
        $widgetPage->setLastUpdatedBy($userId);
        $widgetPage->setCreated($requestTime);
        $widgetPage->setLastUpdated($requestTime);

        $this->determineFacetTargeting($widgetPage);

        $this->insert($widgetPage);
    }

    /**
     * UpdateWidgetPageCommandHandler: saves the posted page as the draft.
     *
     * Without a draft, the posted page becomes a new draft next to the published version.
     */
    public function update(
        WidgetPageEntity $original,
        WidgetPageEntity $newWidgetPage,
        string $userId,
        int $requestTime
    ): void {
        if (!$original->isDraft()) {
            $widgetPageToSave = $newWidgetPage;
            $widgetPageToSave->setCreatedBy($original->getCreatedBy());
        } else {
            $widgetPageToSave = $original;
            $widgetPageToSave->setRows($newWidgetPage->getRows());
            $widgetPageToSave->setTitle($newWidgetPage->getTitle());
            $widgetPageToSave->setCss($newWidgetPage->getCss());
            $widgetPageToSave->setSelectedTheme($newWidgetPage->getSelectedTheme());
        }

        $widgetPageToSave->setJquery($newWidgetPage->getJquery());
        $widgetPageToSave->setMobile($newWidgetPage->getMobile());
        $widgetPageToSave->setLanguage($newWidgetPage->getLanguage());
        $widgetPageToSave->setLastUpdatedBy($userId);
        $widgetPageToSave->setLastUpdated($requestTime);
        $widgetPageToSave->setAsDraft();

        if ($widgetPageToSave === $original) {
            $this->save($original);
        } else {
            $this->insert($widgetPageToSave);
        }

        $this->removeCachedLayout($widgetPageToSave);
    }

    /**
     * PublishWidgetPageCommandHandler: the draft replaces the published version.
     */
    public function publish(WidgetPageEntity $draft, string $userId): void
    {
        if (!$draft->isDraft()) {
            return;
        }

        $this->repository->delete((string) $draft->getId(), false);

        $draft->setLastUpdatedBy($userId);
        $draft->publish();
        $this->determineFacetTargeting($draft);
        $this->save($draft);

        $this->removeCachedLayout($draft);
    }

    /**
     * RevertWidgetPageCommandHandler: removes the draft.
     */
    public function revert(WidgetPageEntity $draft): void
    {
        if (!$draft->isDraft()) {
            return;
        }

        $this->repository->delete((string) $draft->getId(), true);
    }

    /**
     * UpgradeWidgetPageCommandHandler: removes all versions and stores the page as the published current version.
     */
    public function upgrade(WidgetPageEntity $widgetPage, string $userId): void
    {
        $this->repository->delete((string) $widgetPage->getId());

        $widgetPage->setLastUpdatedBy($userId);
        $widgetPage->setVersion(WidgetPageInterface::CURRENT_VERSION);
        $widgetPage->publish();

        // This writes the page again, because it was removed above.
        $this->save($widgetPage);
    }

    /**
     * DeleteWidgetPageCommandHandler: removes all versions.
     */
    public function delete(WidgetPageEntity $widgetPage): void
    {
        $this->repository->delete((string) $widgetPage->getId());

        $this->removeCachedLayout($widgetPage);
    }

    private function insert(WidgetPageEntity $widgetPage): void
    {
        $this->mapper->setInternalId($widgetPage, $this->uuidGenerator->generate());
        $this->repository->insert($this->mapper->toDocument($widgetPage));
    }

    /**
     * Writes a loaded page back to the "_id" it was loaded from, creating it when it no longer exists.
     */
    private function save(WidgetPageEntity $widgetPage): void
    {
        $internalId = (string) $this->mapper->getInternalId($widgetPage);
        $this->repository->upsert($internalId, $this->mapper->toDocument($widgetPage));
    }

    /**
     * Port of WidgetPageCommandHandler::determineFacetTargeting(): facets without a target filter the
     * first search results widget.
     */
    private function determineFacetTargeting(WidgetPageEntity $widgetPage): void
    {
        $widgetResultsCount = 0;
        $resultIdToTarget = 0;
        $facetWidgets = [];

        // Rows can be null for a stored page without rows, although the docblock says otherwise.
        foreach ((array) $widgetPage->getRows() as $row) {
            foreach ($row->getWidgets() as $id => $widget) {
                if ($widget instanceof SearchResults && !$widgetResultsCount) {
                    $widgetResultsCount++;
                    $resultIdToTarget = $id;
                }

                if ($widget instanceof Facets && $widgetResultsCount === 1) {
                    $facetWidgets[] = $widget;
                }
            }
        }

        if (!empty($facetWidgets) && $resultIdToTarget) {
            foreach ($facetWidgets as $facetWidget) {
                if ($facetWidget->getTargetedSearchResultsWidgetId() === '') {
                    $facetWidget->setTargettedSearchResultsWidgetId($resultIdToTarget);
                }
            }
        }
    }

    /**
     * Removes the layout javascript that WidgetController::renderPage() cached for the page.
     */
    private function removeCachedLayout(WidgetPageEntity $widgetPage): void
    {
        $file = $this->layoutCacheDirectory . '/' . $widgetPage->getId() . '.js';
        if (file_exists($file)) {
            unlink($file);
        }
    }
}
