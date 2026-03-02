<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\SalesQuantity\Business\Order\Item;

use Generated\Shared\Transfer\ItemCollectionTransfer;
use Generated\Shared\Transfer\ItemTransfer;

class ItemTransformer implements ItemTransformerInterface
{
    public function transformNonSplittableItem(ItemTransfer $itemTransfer): ItemCollectionTransfer
    {
        return (new ItemCollectionTransfer())->addItem($itemTransfer);
    }
}
