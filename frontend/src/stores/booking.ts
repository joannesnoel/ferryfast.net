import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { SessionStorage } from 'quasar';
import type { Schedule, ScheduleAccommodation, PassengerForm, Booking } from '@/types';

const BOOKING_STATE_KEY = 'ferry_booking_state';

interface BookingState {
  schedule: Schedule | null;
  selectedAccommodations: Map<number, { accommodation: ScheduleAccommodation; quantity: number }>;
  passengers: PassengerForm[];
  contactInfo: {
    name: string;
    email: string;
    phone: string;
  };
  currentStep: number;
}

export const useBookingStore = defineStore('booking', () => {
  // State
  const schedule = ref<Schedule | null>(null);
  const selectedAccommodations = ref<
    Map<number, { accommodation: ScheduleAccommodation; quantity: number }>
  >(new Map());
  const passengers = ref<PassengerForm[]>([]);
  const contactInfo = ref({
    name: '',
    email: '',
    phone: '',
  });
  const currentStep = ref(1);
  const currentBooking = ref<Booking | null>(null);
  const loading = ref(false);

  // Getters
  const totalPassengers = computed(() => passengers.value.length);

  const adultCount = computed(() => passengers.value.filter((p) => p.type === 'adult').length);

  const childCount = computed(() => passengers.value.filter((p) => p.type === 'child').length);

  const infantCount = computed(() => passengers.value.filter((p) => p.type === 'infant').length);

  const subtotal = computed(() => {
    // Calculate total based on passenger types and their accommodation assignments
    let total = 0;
    
    passengers.value.forEach((passenger) => {
      // Find the accommodation for this passenger
      for (const [, selection] of selectedAccommodations.value) {
        const acc = selection.accommodation;
        const accClassId = acc.vessel_accommodation?.accommodation_class_id || acc.accommodation_class?.id;
        
        if (accClassId === passenger.accommodation_class_id) {
          // Get price based on passenger type
          let price = 0;
          if (passenger.type === 'adult') {
            price = parseFloat(String(acc.adult_price || acc.price)) || 0;
          } else if (passenger.type === 'child') {
            price = parseFloat(String(acc.child_price)) || (parseFloat(String(acc.adult_price || acc.price)) * 0.5) || 0;
          } else if (passenger.type === 'infant') {
            price = parseFloat(String(acc.infant_price)) || 0;
          }
          total += price;
          break;
        }
      }
    });
    
    return total;
  });

  const isValidForPayment = computed(() => {
    // Check all required fields
    if (!schedule.value) return false;
    if (passengers.value.length === 0) return false;
    if (!contactInfo.value.name || !contactInfo.value.email || !contactInfo.value.phone)
      return false;

    // Check all adult passengers have ID
    const adultsWithoutId = passengers.value.filter(
      (p) => p.type === 'adult' && (!p.id_type || !p.id_number)
    );
    if (adultsWithoutId.length > 0) return false;

    return true;
  });

  // Actions
  function initialize() {
    const stored = SessionStorage.getItem<BookingState>(BOOKING_STATE_KEY);
    if (stored) {
      schedule.value = stored.schedule;
      selectedAccommodations.value = new Map(Object.entries(stored.selectedAccommodations || {}));
      passengers.value = stored.passengers || [];
      contactInfo.value = stored.contactInfo || { name: '', email: '', phone: '' };
      currentStep.value = stored.currentStep || 1;
    }
  }

  function setSchedule(newSchedule: Schedule) {
    schedule.value = newSchedule;
    saveState();
  }

  function selectAccommodation(
    accommodationId: number,
    accommodation: ScheduleAccommodation,
    quantity: number
  ) {
    if (quantity <= 0) {
      selectedAccommodations.value.delete(accommodationId);
    } else {
      selectedAccommodations.value.set(accommodationId, { accommodation, quantity });
    }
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

  function nextStep() {
    currentStep.value++;
    saveState();
  }

  function prevStep() {
    if (currentStep.value > 1) {
      currentStep.value--;
      saveState();
    }
  }

  function setCurrentBooking(booking: Booking) {
    currentBooking.value = booking;
  }

  function saveState() {
    const state: BookingState = {
      schedule: schedule.value,
      selectedAccommodations: Object.fromEntries(selectedAccommodations.value) as unknown as Map<
        number,
        { accommodation: ScheduleAccommodation; quantity: number }
      >,
      passengers: passengers.value,
      contactInfo: contactInfo.value,
      currentStep: currentStep.value,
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
    loading,
    // Getters
    totalPassengers,
    adultCount,
    childCount,
    infantCount,
    subtotal,
    isValidForPayment,
    // Actions
    initialize,
    setSchedule,
    selectAccommodation,
    setPassengers,
    updatePassenger,
    setContactInfo,
    setCurrentStep,
    nextStep,
    prevStep,
    setCurrentBooking,
    reset,
  };
});
