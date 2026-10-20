import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { SessionStorage } from 'quasar';
import type { Schedule, ScheduleAccommodation, PassengerForm, Booking } from '@/types';
import { calculatePlatformFee, getAccommodationClassId, getFareForType } from '@/utils/pricing';

const BOOKING_STATE_KEY = 'ferry_booking_state';

export interface AccommodationSelection {
  accommodation: ScheduleAccommodation;
  quantity: number;
}

interface StoredBookingState {
  schedule: Schedule | null;
  // Serialised as an object because Maps do not survive JSON
  selectedAccommodations: Record<string, AccommodationSelection>;
  passengers: PassengerForm[];
  contactInfo: {
    name: string;
    email: string;
    phone: string;
  };
  currentStep: number;
  pendingBooking: { reference: string; scheduleId: number; expiresAt: string } | null;
}

export const useBookingStore = defineStore('booking', () => {
  // State
  const schedule = ref<Schedule | null>(null);
  const selectedAccommodations = ref<Map<number, AccommodationSelection>>(new Map());
  const passengers = ref<PassengerForm[]>([]);
  const contactInfo = ref({
    name: '',
    email: '',
    phone: '',
  });
  const currentStep = ref(1);
  const currentBooking = ref<Booking | null>(null);
  // A booking already created on the API for this exact selection, so a retry
  // of the payment step reuses it instead of reserving seats twice.
  const pendingBooking = ref<StoredBookingState['pendingBooking']>(null);
  const loading = ref(false);
  const initialized = ref(false);

  // Getters
  const totalPassengers = computed(() => passengers.value.length);

  const adultCount = computed(() => passengers.value.filter((p) => p.type === 'adult').length);

  const childCount = computed(() => passengers.value.filter((p) => p.type === 'child').length);

  const infantCount = computed(() => passengers.value.filter((p) => p.type === 'infant').length);

  /** Seats selected so far (infants travel on a lap and do not take a seat). */
  const selectedSeatCount = computed(() => {
    let count = 0;
    selectedAccommodations.value.forEach((selection) => {
      count += selection.quantity;
    });
    return count;
  });

  /** Fare for one passenger, based on their accommodation class and type. */
  function getPassengerFare(passenger: PassengerForm): number {
    const acc = findAccommodationForClass(passenger.accommodation_class_id);
    return acc ? getFareForType(acc, passenger.type) : 0;
  }

  const subtotal = computed(() => passengers.value.reduce((total, p) => total + getPassengerFare(p), 0));

  const platformFee = computed(() => calculatePlatformFee(subtotal.value));

  const totalAmount = computed(() => Math.round((subtotal.value + platformFee.value) * 100) / 100);

  const isValidForPayment = computed(() => {
    if (!schedule.value) return false;
    if (passengers.value.length === 0) return false;
    if (!contactInfo.value.name || !contactInfo.value.email || !contactInfo.value.phone) return false;
    return passengers.value.every((p) => p.first_name && p.last_name);
  });

  // Actions
  function initialize() {
    if (initialized.value) return;
    initialized.value = true;

    const stored = SessionStorage.getItem<StoredBookingState>(BOOKING_STATE_KEY);
    if (stored) {
      schedule.value = stored.schedule;
      // Map keys are numbers; JSON turned them into strings
      selectedAccommodations.value = new Map(
        Object.entries(stored.selectedAccommodations || {}).map(([id, selection]) => [Number(id), selection])
      );
      passengers.value = stored.passengers || [];
      contactInfo.value = stored.contactInfo || { name: '', email: '', phone: '' };
      currentStep.value = stored.currentStep || 1;
      pendingBooking.value = stored.pendingBooking || null;
    }
  }

  function findAccommodationForClass(accommodationClassId: number): ScheduleAccommodation | null {
    for (const selection of selectedAccommodations.value.values()) {
      if (getAccommodationClassId(selection.accommodation) === accommodationClassId) {
        return selection.accommodation;
      }
    }
    return null;
  }

  function setSchedule(newSchedule: Schedule) {
    // A different sailing invalidates everything chosen for the previous one
    if (schedule.value && schedule.value.id !== newSchedule.id) {
      selectedAccommodations.value = new Map();
      passengers.value = [];
      pendingBooking.value = null;
    }
    schedule.value = newSchedule;
    saveState();
  }

  function selectAccommodation(accommodationId: number, accommodation: ScheduleAccommodation, quantity: number) {
    if (quantity <= 0) {
      selectedAccommodations.value.delete(accommodationId);
    } else {
      selectedAccommodations.value.set(accommodationId, { accommodation, quantity });
    }
    // Seat choices changed, so any booking already created no longer matches
    pendingBooking.value = null;
    saveState();
  }

  function setPassengers(newPassengers: PassengerForm[]) {
    passengers.value = newPassengers;
    saveState();
  }

  function updatePassenger(index: number, data: Partial<PassengerForm>) {
    if (passengers.value[index]) {
      passengers.value[index] = { ...passengers.value[index], ...data };
      saveState();
    }
  }

  function setContactInfo(info: { name: string; email: string; phone: string }) {
    contactInfo.value = info;
    saveState();
  }

  function setCurrentStep(step: number) {
    currentStep.value = step;
    saveState();
  }

  function setCurrentBooking(booking: Booking) {
    currentBooking.value = booking;
  }

  function setPendingBooking(reference: string, expiresAt: string) {
    pendingBooking.value = schedule.value ? { reference, scheduleId: schedule.value.id, expiresAt } : null;
    saveState();
  }

  function clearPendingBooking() {
    pendingBooking.value = null;
    saveState();
  }

  function saveState() {
    const state: StoredBookingState = {
      schedule: schedule.value,
      selectedAccommodations: Object.fromEntries(selectedAccommodations.value),
      passengers: passengers.value,
      contactInfo: contactInfo.value,
      currentStep: currentStep.value,
      pendingBooking: pendingBooking.value,
    };
    SessionStorage.set(BOOKING_STATE_KEY, state);
  }

  function reset() {
    schedule.value = null;
    selectedAccommodations.value = new Map();
    passengers.value = [];
    contactInfo.value = { name: '', email: '', phone: '' };
    currentStep.value = 1;
    currentBooking.value = null;
    pendingBooking.value = null;
    SessionStorage.remove(BOOKING_STATE_KEY);
  }

  return {
    // State
    schedule,
    selectedAccommodations,
    passengers,
    contactInfo,
    currentStep,
    currentBooking,
    pendingBooking,
    loading,
    // Getters
    totalPassengers,
    adultCount,
    childCount,
    infantCount,
    selectedSeatCount,
    subtotal,
    platformFee,
    totalAmount,
    isValidForPayment,
    // Actions
    initialize,
    findAccommodationForClass,
    getPassengerFare,
    setSchedule,
    selectAccommodation,
    setPassengers,
    updatePassenger,
    setContactInfo,
    setCurrentStep,
    setCurrentBooking,
    setPendingBooking,
    clearPendingBooking,
    reset,
  };
});
