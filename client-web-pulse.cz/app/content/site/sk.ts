import type { SiteCopy } from './types';

const sk: SiteCopy = {
  meta: {
    title: 'Weby pre reštaurácie, remeselníkov a salóny',
    description:
      'Weby pre malé podniky. Rezervácie, denné menu, objednávky aj dopyty na jednom mieste — meníte ich z mobilu, zvyšok beží sám. Bez provízií a bez agentúry.',
    ogLocale: 'sk_SK',
  },
  nav: {
    links: [
      { label: 'Pre koho', to: '#obory' },
      { label: 'Čo web vie', to: '#funkce' },
      { label: 'Cenník', to: '#cenik' },
      { label: 'O mne', to: '#o-mne' },
    ],
    cta: 'Chcem ukážku zdarma',
    mainMenu: 'Hlavné menu',
    openMenu: 'Otvoriť menu',
    closeMenu: 'Zavrieť menu',
    language: 'Jazyk',
  },
  hero: {
    badge: 'Weby pre reštaurácie, remeselníkov a salóny',
    title: 'Web, ktorý za vás dvíha telefón.',
    text: 'Rezervácie, denné menu, objednávky aj dopyty na jednom mieste. Meníte ich z mobilu za minútu, zvyšok beží sám. Bez Woltu, bez provízií a bez agentúry.',
    cta: 'Pripravím vám ukážku zdarma',
    secondary: 'Čo web vie',
    stats: [
      { value: '3 dni', label: 'ukážka vášho webu' },
      { value: '2 týždne', label: 'do spustenia' },
      { value: '0 €', label: 'licencie a provízie' },
    ],
    mock: {
      domain: 'vasa-restauracia.sk',
      label: 'DENNÉ MENU',
      title: 'Obedové menu',
      menu: [
        { name: 'Hovädzí vývar s rezancami', price: '2,20 €' },
        { name: 'Sviečková na smotane, knedľa', price: '8,90 €' },
        { name: 'Vyprážaný syr, hranolky', price: '7,90 €' },
      ],
      book: 'Rezervovať stôl',
      admin: 'ADMINISTRÁCIA',
      edit: 'Upraviť menu',
      editItem: 'Sviečková na smotane',
      editPrice: '8,90 €',
      add: '+ Pridať jedlo',
      save: 'Uložiť a zverejniť',
      notification: 'Nová rezervácia: 4 osoby, 19:00',
    },
  },
  services: {
    eyebrow: 'PRE KOHO',
    title: 'Nestavám „web“. Stavám to, čo váš podnik potrebuje.',
    items: [
      {
        title: 'Reštaurácie a kaviarne',
        text: 'Denné menu z mobilu, online rezervácie stolov a vlastné objednávky bez provízie.',
      },
      {
        title: 'Remeselníci',
        text: 'Fotky hotových zákaziek, dopytový formulár a prehľad dopytov na jednom mieste.',
      },
      {
        title: 'Salóny a kozmetika',
        text: 'Online objednávanie termínov a SMS pripomienky, aby ste nemuseli dvíhať telefón pri práci.',
      },
      {
        title: 'Služby a ambulancie',
        text: 'Cenník, otváracie hodiny a kontakt, ktoré si sami aktualizujete. Jednoducho a rýchlo.',
      },
    ],
  },
  features: {
    eyebrow: 'ČO WEB VIE',
    title: 'Menej telefonovania, viac času na prácu',
    text: 'Každý web stojí na mojom vlastnom systéme. Nič nedokupujete, nič neprenajímate.',
    items: [
      {
        title: 'Úpravy z mobilu',
        text: 'Menu, cenník, fotky alebo otváracie hodiny zmeníte sami za minútu. Bez volania programátorovi.',
      },
      {
        title: 'Rezervácie a objednávky',
        text: 'Zákazník si vyberie termín sám, vám príde upozornenie. Žiadne provízie tretím stranám.',
      },
      {
        title: 'Automatické pripomienky',
        text: 'Deň vopred odíde SMS alebo e-mail. Menej ľudí, ktorí neprídu.',
      },
      {
        title: 'Dopyty a kontakty',
        text: 'Všetky dopyty a zákazníci na jednom mieste, so stavom a poznámkami.',
      },
    ],
  },
  cms: {
    eyebrow: 'VLASTNÁ ADMINISTRÁCIA',
    title: 'Jedna administrácia na všetko',
    text: 'Obsah webu, rezervácie, dopyty aj štatistiky. Systém Web Pulse vyvíjam sám, takže ho prispôsobím vašej prevádzke a neplatíte zaň licenciu.',
    benefits: [
      'Zrozumiteľne a prehľadne, aj v tmavom režime',
      'Viac prevádzok alebo webov pod jedným účtom',
      'Zaškolenie pri odovzdaní v cene',
    ],
    imageAlt: 'Ukážka administrácie Web Pulse',
  },
  process: {
    eyebrow: 'AKO TO PREBIEHA',
    title: 'Najprv uvidíte web. Potom sa rozhodnete.',
    steps: [
      {
        title: 'Ukážka zdarma do 3 dní',
        text: 'Krátky hovor o vašom podniku a pripravím, ako by váš web mohol vyzerať. Nezáväzne.',
      },
      {
        title: 'Spustenie do 2 týždňov',
        text: 'Doladíme texty a fotky, web spustím a ukážem vám, ako si ho upravovať.',
      },
      {
        title: 'Starám sa ďalej',
        text: 'Zálohy, aktualizácie a drobné úpravy. Keď niečo potrebujete, voláte priamo mne.',
      },
    ],
  },
  pricing: {
    eyebrow: 'CENNÍK',
    title: 'Jasné ceny, žiadne provízie',
    note: 'Ceny sú uvedené v českých korunách (CZK).',
    plans: [
      {
        title: 'Web pre podnik',
        price: 'od 15 000 CZK',
        priceSuffix: '',
        text: 'Prezentácia do 5 stránok s administráciou. Ideálna pre živnostníkov a menšie prevádzky.',
        features: ['Návrh aj realizácia', 'Úpravy z mobilu', 'Hotovo do 2 týždňov'],
        cta: 'Chcem ukážku',
      },
      {
        title: 'Web s rezerváciami',
        price: 'od 60 000 CZK',
        priceSuffix: '',
        text: 'Všetko z webu pre podnik plus online rezervácie alebo objednávky a pripomienky.',
        features: [
          'Rezervácie a objednávky',
          'SMS a e-mailové pripomienky',
          '3 mesiace podpory zdarma',
        ],
        cta: 'Chcem ukážku',
        badge: 'Najčastejšia voľba',
      },
      {
        title: 'Správa webu',
        price: 'od 3 500 CZK',
        priceSuffix: '/ mesiac',
        text: 'Priebežná starostlivosť o váš web, nech ho staval ktokoľvek.',
        features: ['Zálohy a aktualizácie', 'Drobné úpravy v cene', 'Výpoveď kedykoľvek'],
        cta: 'Dopytovať správu',
      },
    ],
  },
  about: {
    eyebrow: 'O MNE',
    title: 'Martin Hanzl. Jeden človek, plná zodpovednosť.',
    text: 'Weby robím viac ako 5 rokov, začínal som v agentúre. Sídlim v Prahe a pracujem aj na diaľku. Voláte priamo mne, nie obchodníkovi, a ja viem, ako váš web funguje do posledného riadku.',
    stats: [
      { value: '5+', label: 'rokov praxe' },
      { value: '60+', label: 'dokončených projektov' },
      { value: '48 h', label: 'odpoveď na dopyt' },
    ],
  },
  contact: {
    title: 'Chcete vidieť, ako by mohol vyzerať váš web?',
    text: 'Nechajte mi číslo. Ozvem sa do 48 hodín a do 3 dní vám pošlem ukážku zdarma.',
    successTitle: 'Ďakujem, ozvem sa!',
    successText: 'Do 48 hodín vám zavolám a dohodneme sa na ukážke.',
    name: 'Meno',
    namePlaceholder: 'Jana Nováková',
    phone: 'Telefón',
    phonePlaceholder: '+421 …',
    email: 'E‑mail',
    emailPlaceholder: 'vas@email.sk',
    business: 'Názov podniku alebo odkaz na Google',
    businessPlaceholder: 'Reštaurácia Pod Lipou',
    message: 'Čo by vám mal web ušetriť?',
    messagePlaceholder: 'Napr. telefonovanie kvôli rezerváciám',
    submit: 'Chcem ukážku zdarma',
    sending: 'Odosielam…',
    privacy: 'Žiadny spam. Údaje použijem len na odpoveď na dopyt.',
    businessPrefix: 'Podnik',
    errorTitle: 'Chyba',
    errorText: 'Dopyt sa nepodarilo odoslať. Skúste to prosím znova alebo mi zavolajte.',
  },
  footer: {
    company: '© 2026 Martin Hanzl · Web Pulse · IČO 11634031 · Praha',
    links: [
      { label: 'Pre koho', to: '#obory' },
      { label: 'Cenník', to: '#cenik' },
      { label: 'Kontakt', to: '#kontakt' },
    ],
  },
};

export default sk;
