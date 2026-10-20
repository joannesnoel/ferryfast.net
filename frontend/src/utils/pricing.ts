import type { ScheduleAccommodation, PassengerType } from '@/types';
import { toAmount } from '@/composables/useFormatters';

/**
 * Platform service fee. Mirrors `calculatePlatformFee()` in the API
 * (a flat 2.5% of the fare subtotal, no minimum) so the amounts shown
 * before checkout match what the booking is actually charged.
 */
export const PLATFORM_FEE_RATE = 0.025;

export function calculatePlatformFee(subtotal: number): number {
  return Math.round(subtotal * PLATFORM_FEE_RATE * 100) / 100;
}

/**
 * Fare for one passenger of the given type on a schedule accommodation.
 * Matches `ScheduleAccommodation::getPriceForType()` in the API.
 */
export function getFareForType(acc: ScheduleAccommodation, type: PassengerType): number {
  const adult = toAmount(acc.adult_price ?? acc.price);
  switch (type) {
    case 'child':
      return acc.child_price !== null && acc.child_price !== undefined ? toAmount(acc.child_price) : adult * 0.5;
    case 'infant':
      return toAmount(acc.infant_price);
    default:
      return adult;
  }
}

/**
 * The accommodation class id an accommodation belongs to (API sends it in two shapes).
 */
export function getAccommodationClassId(acc: ScheduleAccommodation): number {
  return acc.vessel_accommodation?.accommodation_class_id ?? acc.accommodation_class?.id ?? 0;
}

export function getAccommodationClassName(acc: ScheduleAccommodation): string {
  return acc.vessel_accommodation?.accommodation_class?.name ?? acc.accommodation_class?.name ?? 'Standard';
}
