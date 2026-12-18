<?php

namespace SilverStripe\VersionedAdmin\Extensions;

use SilverStripe\Admin\Forms\UsedOnTable;
use SilverStripe\Core\Extension;
use SilverStripe\Dev\Deprecation;
use SilverStripe\Versioned\ChangeSetItem;

/**
 * @extends Extension<UsedOnTable>
 * @deprecated 6.4.0 Will be moved to silverstripe/campaign-admin in a future major release
 */
class UsedOnTableExtension extends Extension
{
    public function __construct()
    {
        Deprecation::withSuppressedNotice(fn() => Deprecation::notice(
            '6.4.0',
            'Will be moved to silverstripe/campaign-admin in a future major release',
            Deprecation::SCOPE_CLASS
        ));
        parent::__construct();
    }

    /**
     * @var array $excludedClasses
     */
    protected function updateUsageExcludedClasses(array &$excludedClasses)
    {
        $excludedClasses[] = ChangeSetItem::class;
    }
}
