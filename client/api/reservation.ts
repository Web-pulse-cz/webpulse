export interface ReservationSettings {
  online_enabled: boolean;
  max_party_size: number;
  booking_horizon_days: number;
  slot_interval_minutes: number;
  closed_dates: string[];
}

export interface ReservationSlot {
  time: string;
  available: boolean;
}

export interface ReservationAvailability {
  date: string;
  closed: boolean;
  open?: string | null;
  close?: string | null;
  note?: string | null;
  slots: ReservationSlot[];
  message?: string;
}

export interface ReservationPayload {
  date: string;
  time_from: string;
  guests_count: number;
  guest_first_name: string;
  guest_last_name?: string | null;
  guest_phone_prefix?: string;
  guest_phone: string;
  guest_email?: string | null;
  note?: string | null;
  website?: string;
}

export interface PublicReservation {
  id: number;
  date: string;
  time_from: string;
  time_to: string | null;
  guest_first_name: string;
  guest_last_name: string | null;
  guests_count: number;
  status: string;
  can_cancel: boolean;
}

// Online rezervace stolu: volná místa, odeslání a zrušení přes odkaz z e-mailu.
export function useReservationApi(
  wrap: <T>(fn: (...args: unknown[]) => Promise<T>) => (...args: unknown[]) => Promise<T>,
) {
  const client = useSanctumClient();
  const runtimeConfig = useRuntimeConfig();
  const headers = () => ({
    'Content-Type': 'application/json',
    Accept: 'application/json',
    'X-Site-Hash': runtimeConfig.public.siteHash as string,
  });

  const settings = wrap(async (locale: string): Promise<ReservationSettings> => {
    return await client(`/api/restaurant/reservation/settings/${locale}`, {
      method: 'GET',
      headers: headers(),
    });
  });

  const availability = wrap(
    async (date: string, guests: number, locale: string): Promise<ReservationAvailability> => {
      return await client(`/api/restaurant/reservation/availability/${locale}`, {
        method: 'GET',
        query: { date, guests },
        headers: headers(),
      });
    },
  );

  const store = wrap(
    async (payload: ReservationPayload, locale: string): Promise<PublicReservation> => {
      return await client(`/api/restaurant/reservation/${locale}`, {
        method: 'POST',
        body: JSON.stringify(payload),
        headers: headers(),
      });
    },
  );

  const showByToken = wrap(async (token: string, locale: string): Promise<PublicReservation> => {
    return await client(`/api/restaurant/reservation/cancel/${token}/${locale}`, {
      method: 'GET',
      headers: headers(),
    });
  });

  const cancel = wrap(async (token: string, locale: string): Promise<PublicReservation> => {
    return await client(`/api/restaurant/reservation/cancel/${token}/${locale}`, {
      method: 'POST',
      headers: headers(),
    });
  });

  return { settings, availability, store, showByToken, cancel };
}
