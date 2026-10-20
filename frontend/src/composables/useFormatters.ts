import { format, parseISO, formatDistance, isValid } from 'date-fns';

/**
 * Parse a date value from the API into a Date, or null when it is missing or malformed.
 * Accepts ISO strings, plain `YYYY-MM-DD` dates and Date objects.
 */
export function toDate(value: string | Date | null | undefined): Date | null {
  if (!value) return null;
  const d = typeof value === 'string' ? parseISO(value) : value;
  return isValid(d) ? d : null;
}

/**
 * Normalise an API amount (number, numeric string or null) into a number.
 */
export function toAmount(value: number | string | null | undefined): number {
  if (value === null || value === undefined || value === '') return 0;
  const n = typeof value === 'number' ? value : parseFloat(value);
  return Number.isFinite(n) ? n : 0;
}

export function useFormatters() {
  function formatCurrency(amount: number | string | null | undefined, currency = 'PHP'): string {
    return new Intl.NumberFormat('en-PH', {
      style: 'currency',
      currency,
      minimumFractionDigits: 0,
      maximumFractionDigits: 2,
    }).format(toAmount(amount));
  }

  function formatDate(date: string | Date | null | undefined, formatStr = 'MMM dd, yyyy'): string {
    const d = toDate(date);
    return d ? format(d, formatStr) : '—';
  }

  /**
   * Format a time-of-day string (`HH:mm` or `HH:mm:ss`) as `h:mm AM/PM`.
   * Full ISO datetimes are accepted too.
   */
  function formatTime(time: string | null | undefined): string {
    if (!time) return '—';
    if (time.includes('T')) {
      const d = toDate(time);
      return d ? format(d, 'h:mm a') : '—';
    }
    const [hours, minutes] = time.split(':');
    const h = parseInt(hours, 10);
    if (Number.isNaN(h) || minutes === undefined) return time;
    const ampm = h >= 12 ? 'PM' : 'AM';
    const hour12 = h % 12 || 12;
    return `${hour12}:${minutes.slice(0, 2)} ${ampm}`;
  }

  function formatDateTime(dateTime: string | Date | null | undefined): string {
    const d = toDate(dateTime);
    return d ? format(d, 'MMM dd, yyyy h:mm a') : '—';
  }

  function formatRelative(date: string | Date | null | undefined): string {
    const d = toDate(date);
    return d ? formatDistance(d, new Date(), { addSuffix: true }) : '—';
  }

  function formatDuration(minutes: number | null | undefined): string {
    if (!minutes || minutes <= 0) return '—';
    const hours = Math.floor(minutes / 60);
    const mins = minutes % 60;
    if (hours > 0 && mins > 0) {
      return `${hours}h ${mins}m`;
    } else if (hours > 0) {
      return `${hours}h`;
    } else {
      return `${mins}m`;
    }
  }

  /**
   * Duration between two `HH:mm` times, rolling over midnight when needed.
   */
  function formatTimeRange(departure: string | null | undefined, arrival: string | null | undefined): string {
    if (!departure || !arrival) return '—';
    const [depH, depM] = departure.split(':').map(Number);
    const [arrH, arrM] = arrival.split(':').map(Number);
    if ([depH, depM, arrH, arrM].some((n) => Number.isNaN(n))) return '—';
    let minutes = arrH * 60 + arrM - (depH * 60 + depM);
    if (minutes < 0) minutes += 24 * 60;
    return formatDuration(minutes);
  }

  function formatPassengerCount(adults: number, children: number, infants: number): string {
    const parts = [];
    if (adults) parts.push(`${adults} Adult${adults > 1 ? 's' : ''}`);
    if (children) parts.push(`${children} Child${children > 1 ? 'ren' : ''}`);
    if (infants) parts.push(`${infants} Infant${infants > 1 ? 's' : ''}`);
    return parts.join(', ') || '0 Passengers';
  }

  /**
   * Philippine mobile numbers: 11 digits starting with 0, or 10 digits without the leading 0.
   */
  function formatPhone(phone: string | null | undefined): string {
    if (!phone) return '—';
    const cleaned = phone.replace(/\D/g, '');
    if (cleaned.length === 11 && cleaned.startsWith('0')) {
      return `${cleaned.slice(0, 4)} ${cleaned.slice(4, 7)} ${cleaned.slice(7)}`;
    }
    if (cleaned.length === 10) {
      return `0${cleaned.slice(0, 3)} ${cleaned.slice(3, 6)} ${cleaned.slice(6)}`;
    }
    if (cleaned.length === 12 && cleaned.startsWith('63')) {
      return `+63 ${cleaned.slice(2, 5)} ${cleaned.slice(5, 8)} ${cleaned.slice(8)}`;
    }
    return phone;
  }

  function formatStatus(status: string | null | undefined): string {
    if (!status) return '—';
    const labels: Record<string, string> = {
      pending: 'Pending',
      confirmed: 'Confirmed',
      cancelled: 'Cancelled',
      completed: 'Completed',
      expired: 'Expired',
      paid: 'Paid',
      refunded: 'Refunded',
      partial_refund: 'Partial Refund',
      failed: 'Failed',
      checked_in: 'Checked In',
      boarded: 'Boarded',
      no_show: 'No Show',
      scheduled: 'Scheduled',
      boarding: 'Boarding',
      departed: 'Departed',
      arrived: 'Arrived',
      delayed: 'Delayed',
      available: 'Available',
      limited: 'Limited',
      sold_out: 'Sold Out',
      closed: 'Closed',
      active: 'Active',
      inactive: 'Inactive',
      suspended: 'Suspended',
      maintenance: 'Maintenance',
      collected: 'Collected',
      paid_out: 'Paid Out',
    };
    return labels[status] || status.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  }

  function getStatusColor(status: string | null | undefined): string {
    const colors: Record<string, string> = {
      // Booking status
      pending: 'warning',
      confirmed: 'positive',
      cancelled: 'negative',
      completed: 'info',
      expired: 'grey-6',
      // Payment status
      paid: 'positive',
      refunded: 'purple',
      partial_refund: 'purple',
      failed: 'negative',
      // Schedule status
      scheduled: 'primary',
      boarding: 'orange',
      departed: 'info',
      arrived: 'positive',
      delayed: 'warning',
      // Boarding status
      checked_in: 'positive',
      boarded: 'info',
      no_show: 'negative',
      // Accommodation status
      available: 'positive',
      limited: 'warning',
      sold_out: 'negative',
      closed: 'grey-6',
      // Generic
      active: 'positive',
      inactive: 'grey-6',
      suspended: 'warning',
      maintenance: 'warning',
      collected: 'positive',
    };
    return (status && colors[status]) || 'grey-6';
  }

  function getPassengerTypeColor(type: string | null | undefined): string {
    const colors: Record<string, string> = {
      adult: 'primary',
      child: 'secondary',
      infant: 'accent',
    };
    return (type && colors[type]) || 'grey-6';
  }

  function getPassengerTypeIcon(type: string | null | undefined): string {
    const icons: Record<string, string> = {
      adult: 'mdi-account',
      child: 'mdi-human-child',
      infant: 'mdi-baby-face-outline',
    };
    return (type && icons[type]) || 'mdi-account';
  }

  return {
    toDate,
    toAmount,
    formatCurrency,
    formatDate,
    formatTime,
    formatDateTime,
    formatRelative,
    formatDuration,
    formatTimeRange,
    formatPassengerCount,
    formatPhone,
    formatStatus,
    getStatusColor,
    getPassengerTypeColor,
    getPassengerTypeIcon,
  };
}
