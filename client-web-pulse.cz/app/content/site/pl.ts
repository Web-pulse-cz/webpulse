import type { SiteCopy } from './types';

const pl: SiteCopy = {
  meta: {
    title: 'Strony dla restauracji, fachowców i salonów',
    description:
      'Strony dla małych firm. Rezerwacje, menu dnia, zamówienia i zapytania w jednym miejscu — zmieniasz je z telefonu, reszta działa sama. Bez prowizji i bez agencji.',
    ogLocale: 'pl_PL',
  },
  nav: {
    links: [
      { label: 'Dla kogo', to: '#obory' },
      { label: 'Funkcje', to: '#funkce' },
      { label: 'Cennik', to: '#cenik' },
      { label: 'O mnie', to: '#o-mne' },
    ],
    cta: 'Darmowy podgląd',
    mainMenu: 'Menu główne',
    openMenu: 'Otwórz menu',
    closeMenu: 'Zamknij menu',
    language: 'Język',
  },
  hero: {
    badge: 'Strony dla restauracji, fachowców i salonów',
    title: 'Strona, która odbiera telefon za Ciebie.',
    text: 'Rezerwacje, menu dnia, zamówienia i zapytania w jednym miejscu. Zmieniasz je z telefonu w minutę, reszta działa sama. Bez Pyszne.pl, bez prowizji i bez agencji.',
    cta: 'Przygotuję darmowy podgląd',
    secondary: 'Zobacz funkcje',
    stats: [
      { value: '3 dni', label: 'do podglądu Twojej strony' },
      { value: '2 tygodnie', label: 'do uruchomienia' },
      { value: '0 zł', label: 'licencji i prowizji' },
    ],
    mock: {
      domain: 'twoja-restauracja.pl',
      label: 'MENU DNIA',
      title: 'Menu obiadowe',
      menu: [
        { name: 'Rosół wołowy z makaronem', price: '18 zł' },
        { name: 'Polędwica w sosie śmietanowym, knedle', price: '59 zł' },
        { name: 'Smażony ser z frytkami', price: '45 zł' },
      ],
      book: 'Zarezerwuj stolik',
      admin: 'PANEL',
      edit: 'Edytuj menu',
      editItem: 'Polędwica w sosie śmietanowym',
      editPrice: '59 zł',
      add: '+ Dodaj danie',
      save: 'Zapisz i opublikuj',
      notification: 'Nowa rezerwacja: 4 osoby, 19:00',
    },
  },
  services: {
    eyebrow: 'DLA KOGO',
    title: 'Nie robię „po prostu strony”. Robię to, czego potrzebuje Twoja firma.',
    items: [
      {
        title: 'Restauracje i kawiarnie',
        text: 'Menu dnia z telefonu, rezerwacje stolików online i własne zamówienia bez prowizji.',
      },
      {
        title: 'Fachowcy',
        text: 'Zdjęcia wykonanych zleceń, formularz zapytań i wszystkie zapytania w jednym miejscu.',
      },
      {
        title: 'Salony i kosmetyka',
        text: 'Rezerwacja wizyt online i przypomnienia SMS, żebyś nie musiał odbierać telefonu przy pracy.',
      },
      {
        title: 'Usługi i gabinety',
        text: 'Cennik, godziny otwarcia i kontakt, które aktualizujesz sam. Prosto i szybko.',
      },
    ],
  },
  features: {
    eyebrow: 'FUNKCJE',
    title: 'Mniej telefonów, więcej czasu na pracę',
    text: 'Każda strona działa na moim własnym systemie. Niczego nie dokupujesz, niczego nie wynajmujesz.',
    items: [
      {
        title: 'Edycja z telefonu',
        text: 'Menu, cennik, zdjęcia czy godziny otwarcia zmienisz sam w minutę. Bez dzwonienia do programisty.',
      },
      {
        title: 'Rezerwacje i zamówienia',
        text: 'Klient sam wybiera termin, a Ty dostajesz powiadomienie. Żadnych prowizji dla pośredników.',
      },
      {
        title: 'Automatyczne przypomnienia',
        text: 'Dzień wcześniej wychodzi SMS lub e-mail. Mniej osób, które nie przychodzą.',
      },
      {
        title: 'Zapytania i kontakty',
        text: 'Wszystkie zapytania i klienci w jednym miejscu, ze statusem i notatkami.',
      },
    ],
  },
  cms: {
    eyebrow: 'WŁASNY PANEL',
    title: 'Jeden panel do wszystkiego',
    text: 'Treść strony, rezerwacje, zapytania i statystyki. System Web Pulse rozwijam sam, więc dopasuję go do Twojej firmy, a Ty nie płacisz za licencję.',
    benefits: [
      'Przejrzyście i zrozumiale, także w trybie ciemnym',
      'Kilka lokali lub stron na jednym koncie',
      'Szkolenie przy przekazaniu w cenie',
    ],
    imageAlt: 'Podgląd panelu Web Pulse',
  },
  process: {
    eyebrow: 'JAK TO WYGLĄDA',
    title: 'Najpierw zobaczysz stronę. Potem zdecydujesz.',
    steps: [
      {
        title: 'Darmowy podgląd w 3 dni',
        text: 'Krótka rozmowa o Twojej firmie, a potem pokażę, jak mogłaby wyglądać Twoja strona. Bez zobowiązań.',
      },
      {
        title: 'Start w 2 tygodnie',
        text: 'Dopracujemy teksty i zdjęcia, uruchomię stronę i pokażę Ci, jak ją edytować.',
      },
      {
        title: 'Opiekuję się dalej',
        text: 'Kopie zapasowe, aktualizacje i drobne zmiany. Gdy czegoś potrzebujesz, dzwonisz prosto do mnie.',
      },
    ],
  },
  pricing: {
    eyebrow: 'CENNIK',
    title: 'Jasne ceny, zero prowizji',
    note: 'Ceny podane są w koronach czeskich (CZK).',
    plans: [
      {
        title: 'Strona dla firmy',
        price: 'od 15 000 CZK',
        priceSuffix: '',
        text: 'Wizytówka do 5 podstron z panelem. Idealna dla jednoosobowych firm i mniejszych lokali.',
        features: ['Projekt i wykonanie', 'Edycja z telefonu', 'Gotowe w 2 tygodnie'],
        cta: 'Chcę podgląd',
      },
      {
        title: 'Strona z rezerwacjami',
        price: 'od 60 000 CZK',
        priceSuffix: '',
        text: 'Wszystko ze strony dla firmy plus rezerwacje lub zamówienia online i przypomnienia.',
        features: [
          'Rezerwacje i zamówienia',
          'Przypomnienia SMS i e-mail',
          '3 miesiące wsparcia gratis',
        ],
        cta: 'Chcę podgląd',
        badge: 'Najczęstszy wybór',
      },
      {
        title: 'Opieka nad stroną',
        price: 'od 3 500 CZK',
        priceSuffix: '/ miesiąc',
        text: 'Stała opieka nad Twoją stroną, niezależnie od tego, kto ją zbudował.',
        features: [
          'Kopie zapasowe i aktualizacje',
          'Drobne zmiany w cenie',
          'Rezygnacja w każdej chwili',
        ],
        cta: 'Zapytaj o opiekę',
      },
    ],
  },
  about: {
    eyebrow: 'O MNIE',
    title: 'Martin Hanzl. Jedna osoba, pełna odpowiedzialność.',
    text: 'Tworzę strony od ponad 5 lat, zaczynałem w agencji. Mieszkam w Pradze i pracuję także zdalnie. Rozmawiasz bezpośrednio ze mną, nie z handlowcem — i znam Twoją stronę do ostatniej linijki.',
    stats: [
      { value: '5+', label: 'lat doświadczenia' },
      { value: '60+', label: 'ukończonych projektów' },
      { value: '48 h', label: 'odpowiedź na zapytanie' },
    ],
  },
  contact: {
    title: 'Chcesz zobaczyć, jak mogłaby wyglądać Twoja strona?',
    text: 'Zostaw mi numer. Odezwę się w ciągu 48 godzin, a w 3 dni wyślę Ci darmowy podgląd.',
    successTitle: 'Dziękuję, odezwę się!',
    successText: 'W ciągu 48 godzin zadzwonię i umówimy się na podgląd.',
    name: 'Imię',
    namePlaceholder: 'Anna Kowalska',
    phone: 'Telefon',
    phonePlaceholder: '+48 …',
    email: 'E‑mail',
    emailPlaceholder: 'twoj@email.pl',
    business: 'Nazwa firmy lub link do Google',
    businessPlaceholder: 'Restauracja Pod Lipą',
    message: 'Co strona powinna Ci zaoszczędzić?',
    messagePlaceholder: 'Np. telefony w sprawie rezerwacji',
    submit: 'Chcę darmowy podgląd',
    sending: 'Wysyłam…',
    privacy: 'Zero spamu. Użyję Twoich danych tylko do odpowiedzi na zapytanie.',
    businessPrefix: 'Firma',
    errorTitle: 'Błąd',
    errorText: 'Nie udało się wysłać zapytania. Spróbuj ponownie lub zadzwoń do mnie.',
  },
  footer: {
    company: '© 2026 Martin Hanzl · Web Pulse · IČO 11634031 · Praga, Czechy',
    links: [
      { label: 'Dla kogo', to: '#obory' },
      { label: 'Cennik', to: '#cenik' },
      { label: 'Kontakt', to: '#kontakt' },
    ],
  },
};

export default pl;
