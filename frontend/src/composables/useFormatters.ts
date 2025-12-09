import { format, parseISO, formatDistance } from 'date-fns';

export function useFormatters() {
  function formatCurrency(amount: number, currency = 'PHP'): string {
    return new Intl.NumberFormat('en-PH', {
      style: 'currency',
      currency,
      minimumFractionDigits: 0,
      maximumFractionDigits: 2,
    }).format(amount);
  }

  function formatDate(date: string | Date, formatStr = 'MMM dd, yyyy'): string {
    const d = typeof date === 'string' ? parseISO(date) : date;
    return format(d, formatStr);
  }

  function formatTime(time: string): string {
    // Handle HH:mm:ss or HH:mm format
    const [hours, minutes] = time.split(':');
    const h = parseInt(hours);
    const ampm = h >= 12 ? 'PM' : 'AM';
    const hour12 = h % 12 || 12;
    return `${hour12}:${minutes} ${ampm}`;
  }

  function formatDateTime(dateTime: string): string {
    return format(parseISO(dateTime), 'MMM dd, yyyy hh:mm a');
  }

  function formatRelative(date: string | Date): string {
    const d = typeof date === 'string' ? parseISO(date) : date;
    return formatDistance(d, new Date(), { addSuffix: true });
  }

  function formatDuration(minutes: number): string {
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

  function formatPassengerCount(adults: number, children: number, infants: number): string {
    const parts = [];
    if (adults) parts.push(`${adults} Adult${adults > 1 ? 's' : ''}`);
    if (children) parts.push(`${children} Child${children > 1 ? 'ren' : ''}`);
    if (infants) parts.push(`${infants} Infant${infants > 1 ? 's' : ''}`);
    return parts.join(', ') || '0 Passengers';
  }

  function getStatusColor(status: string): string {
    const colors: Record<string, string> = {
      // Booking status
      pending: 'warning',
      confirmed: 'positive',
      cancelled: 'negative',
      completed: 'info',
      expired: 'grey',
      // Payment status
      paid: 'positive',
      refunded: 'purple',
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
      closed: 'grey',
    };
    return colors[status] || 'grey';
  }

  function getPassengerTypeColor(type: string): string {
    const colors: Record<string, string> = {
      adult: 'primary',
      child: 'positive',
      infant: 'pink',
    };
    return colors[type] || 'grey';
  }

  return {
    formatCurrency,
    formatDate,
    formatTime,
    formatDateTime,
    formatRelative,
    formatDuration,
    formatPassengerCount,
    getStatusColor,
    getPassengerTypeColor,
  };
}
