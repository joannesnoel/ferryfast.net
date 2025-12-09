export function useValidation() {
  const required = (message = 'This field is required') => {
    return (val: unknown) => !!val || message;
  };

  const email = (message = 'Please enter a valid email') => {
    return (val: string) => !val || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val) || message;
  };

  const minLength = (min: number, message?: string) => {
    return (val: string) =>
      !val || val.length >= min || message || `Must be at least ${min} characters`;
  };

  const maxLength = (max: number, message?: string) => {
    return (val: string) =>
      !val || val.length <= max || message || `Must be no more than ${max} characters`;
  };

  const phone = (message = 'Please enter a valid phone number') => {
    return (val: string) => !val || /^[\d\s+()-]{10,}$/.test(val) || message;
  };

  const numeric = (message = 'Must be a number') => {
    return (val: string) => !val || /^\d+$/.test(val) || message;
  };

  const alphanumeric = (message = 'Must contain only letters and numbers') => {
    return (val: string) => !val || /^[a-zA-Z0-9]+$/.test(val) || message;
  };

  const date = (message = 'Please enter a valid date') => {
    return (val: string) => !val || !isNaN(Date.parse(val)) || message;
  };

  const futureDate = (message = 'Date must be in the future') => {
    return (val: string) => !val || new Date(val) > new Date() || message;
  };

  const pastDate = (message = 'Date must be in the past') => {
    return (val: string) => !val || new Date(val) < new Date() || message;
  };

  const age = (minAge: number, maxAge?: number) => {
    return (val: string) => {
      if (!val) return true;
      const birthDate = new Date(val);
      const today = new Date();
      let calculatedAge = today.getFullYear() - birthDate.getFullYear();
      const monthDiff = today.getMonth() - birthDate.getMonth();
      if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
        calculatedAge--;
      }
      if (calculatedAge < minAge) return `Must be at least ${minAge} years old`;
      if (maxAge !== undefined && calculatedAge > maxAge)
        return `Must be no more than ${maxAge} years old`;
      return true;
    };
  };

  const match = (otherValue: () => string, message = 'Values do not match') => {
    return (val: string) => val === otherValue() || message;
  };

  const idNumber = (message = 'Please enter a valid ID number') => {
    return (val: string) => !val || val.length >= 5 || message;
  };

  return {
    required,
    email,
    minLength,
    maxLength,
    phone,
    numeric,
    alphanumeric,
    date,
    futureDate,
    pastDate,
    age,
    match,
    idNumber,
  };
}
