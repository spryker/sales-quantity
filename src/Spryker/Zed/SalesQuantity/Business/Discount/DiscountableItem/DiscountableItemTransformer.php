<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\SalesQuantity\Business\Discount\DiscountableItem;

use Generated\Shared\Transfer\CalculatedDiscountTransfer;
use Generated\Shared\Transfer\DiscountableItemTransfer;
use Generated\Shared\Transfer\DiscountableItemTransformerTransfer;
use Generated\Shared\Transfer\DiscountTransfer;

class DiscountableItemTransformer implements DiscountableItemTransformerInterface
{
    /**
     * @uses \Spryker\Zed\Discount\DiscountDependencyProvider::PLUGIN_CALCULATOR_PERCENTAGE
     *
     * @var string
     */
    protected const PLUGIN_CALCULATOR_PERCENTAGE = 'PLUGIN_CALCULATOR_PERCENTAGE';

    public function transformNonSplittableDiscountableItem(
        DiscountableItemTransformerTransfer $discountableItemTransformerTransfer
    ): DiscountableItemTransformerTransfer {
        $roundingError = $discountableItemTransformerTransfer->getRoundingError();
        $discountableItemTransfer = $discountableItemTransformerTransfer->getDiscountableItem();
        $discountTransfer = $discountableItemTransformerTransfer->getDiscount();
        $totalDiscountAmount = $discountableItemTransformerTransfer->getTotalDiscountAmount();
        $totalAmount = $discountableItemTransformerTransfer->getTotalAmount();
        $quantity = $discountableItemTransformerTransfer->getQuantity();

        $calculatedDiscountTransfer = $this->createBaseCalculatedDiscountTransfer($discountTransfer);

        $iterationUnitPrice = (int)$discountableItemTransfer->getUnitPrice();
        if ($this->isDiscountPriorityIterationApplicable($discountableItemTransfer, $discountTransfer)) {
            $iterationUnitPrice = $this->calculatePriorityIterationUnitPrice($discountableItemTransfer, $discountTransfer, $iterationUnitPrice);
        }

        $singleItemAmountShare = $iterationUnitPrice * $quantity / $totalAmount;

        $itemDiscountAmount = ($totalDiscountAmount * $singleItemAmountShare) + $roundingError;
        $itemDiscountAmountRounded = $this->roundItemDiscountAmount($itemDiscountAmount);
        $roundingError = $itemDiscountAmount - $itemDiscountAmountRounded;

        $distributedDiscountTransfer = clone $calculatedDiscountTransfer;
        $distributedDiscountTransfer->setIdDiscount($discountTransfer->getIdDiscount());
        $distributedDiscountTransfer->setSumAmount($itemDiscountAmountRounded);
        $distributedDiscountTransfer->setUnitAmount((int)round($itemDiscountAmountRounded / $quantity));
        $distributedDiscountTransfer->setQuantity($quantity);

        $discountableItemTransfer->getOriginalItemCalculatedDiscounts()->append($distributedDiscountTransfer);

        $discountableItemTransformerTransfer
            ->setRoundingError($roundingError)
            ->setDiscountableItem($discountableItemTransfer);

        return $discountableItemTransformerTransfer;
    }

    protected function roundItemDiscountAmount(float $itemDiscountAmount): int
    {
        if ($itemDiscountAmount > 0 && $itemDiscountAmount < 1) {
            return 1;
        }

        return (int)round($itemDiscountAmount);
    }

    protected function createBaseCalculatedDiscountTransfer(DiscountTransfer $discountTransfer): CalculatedDiscountTransfer
    {
        $calculatedDiscountTransfer = new CalculatedDiscountTransfer();
        $calculatedDiscountTransfer->fromArray($discountTransfer->toArray(), true);

        return $calculatedDiscountTransfer;
    }

    protected function calculatePriorityIterationUnitPrice(
        DiscountableItemTransfer $discountableItemTransfer,
        DiscountTransfer $discountTransfer,
        int $iterationUnitPrice
    ): int {
        foreach ($discountableItemTransfer->getOriginalItemCalculatedDiscounts() as $calculatedDiscountTransfer) {
            if ($calculatedDiscountTransfer->getPriority() < $discountTransfer->getPriority()) {
                $iterationUnitPrice -= $calculatedDiscountTransfer->getUnitAmount();
            }
        }

        return $iterationUnitPrice;
    }

    protected function isDiscountPriorityIterationApplicable(
        DiscountableItemTransfer $discountableItemTransfer,
        DiscountTransfer $discountTransfer
    ): bool {
        if ($discountTransfer->getPriority() !== null && $discountTransfer->getCalculatorPlugin() !== static::PLUGIN_CALCULATOR_PERCENTAGE) {
            return false;
        }

        foreach ($discountableItemTransfer->getOriginalItemCalculatedDiscounts() as $calculatedDiscountTransfer) {
            if ($calculatedDiscountTransfer->getPriority() !== null) {
                return true;
            }
        }

        return false;
    }
}
