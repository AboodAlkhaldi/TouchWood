import type { ComponentType } from 'react';
import { IconArrowsLeftRight, IconAward, IconBuildingStore, IconClock, IconCreditCard, IconHeadset, IconLeaf, IconPackage, IconRosetteDiscountCheck, IconRotate, IconShieldCheck, IconStack2, IconTool, IconTruck } from '@tabler/icons-react';

/* The home's promise icons (content.md §1.4 PROMISES): the fixed list staff pick from (HomeSectionSettings::ICONS). */

export type PromiseIcon = ComponentType<{ className?: string; 'aria-hidden'?: boolean }>;

export const PROMISE_ICONS: Record<string, PromiseIcon> = {
    truck: IconTruck,
    'shield-check': IconShieldCheck,
    'badge-check': IconRosetteDiscountCheck,
    headset: IconHeadset,
    wrench: IconTool,
    package: IconPackage,
    'credit-card': IconCreditCard,
    'rotate-ccw': IconRotate,
    store: IconBuildingStore,
    clock: IconClock,
    award: IconAward,
    leaf: IconLeaf,
    // The owner's promise artwork (2026-11-24): the aluminium profiles' layers and the exchange's two arrows.
    layers: IconStack2,
    'arrow-left-right': IconArrowsLeftRight,
};

/** A promise's icon, the badge's for one not on the list. */
export function promiseIcon(name: string): PromiseIcon {
    return PROMISE_ICONS[name] ?? IconRosetteDiscountCheck;
}
