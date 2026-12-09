import type { SiteCopy } from './types';

const cs: SiteCopy = {
  meta: {
    title: 'Weby pro restaurace, řemeslníky a salony',
    description:
      'Weby pro malé podniky v Praze. Rezervace, denní menu, objednávky i poptávky na jednom místě — měníte je z mobilu, zbytek běží sám. Bez provizí a bez agentury.',
    ogLocale: 'cs_CZ',
  },
  nav: {
    links: [
      { label: 'Pro koho', to: '#obory' },
      { label: 'Co web umí', to: '#funkce' },
      { label: 'Ceník', to: '#cenik' },
      { label: 'O mně', to: '#o-mne' },
    ],
    cta: 'Chci ukázku zdarma',
    mainMenu: 'Hlavní menu',
    openMenu: 'Otevřít menu',
    closeMenu: 'Zavřít menu',
    language: 'Jazyk',
  },
  hero: {
    badge: 'Weby pro restaurace, řemeslníky a salony v Praze',
    title: 'Web, který za vás zvedá telefon.',
    text: 'Rezervace, denní menu, objednávky i poptávky na jednom místě. Měníte je z mobilu za minutu, zbytek běží sám. Bez Woltu, bez provizí a bez agentury.',
    cta: 'Připravím vám ukázku zdarma',
    secondary: 'Co web umí',
    stats: [
      { value: '3 dny', label: 'ukázka vašeho webu' },
      { value: '2 týdny', label: 'do spuštění' },
      { value: '0 Kč', label: 'licence a provize' },
    ],
    mock: {
      domain: 'vase-restaurace.cz',
      label: 'DENNÍ MENU',
      title: 'Polední menu',
      menu: [
        { name: 'Hovězí vývar s nudlemi', price: '45 Kč' },
        { name: 'Svíčková na smetaně, knedlík', price: '189 Kč' },
        { name: 'Smažený sýr, hranolky', price: '165 Kč' },
      ],
      book: 'Rezervovat stůl',
      admin: 'ADMINISTRACE',
      edit: 'Upravit menu',
      editItem: 'Svíčková na smetaně',
      editPrice: '189 Kč',
      add: '+ Přidat jídlo',
      save: 'Uložit a zveřejnit',
      notification: 'Nová rezervace: 4 osoby, 19:00',
    },
  },
  services: {
    eyebrow: 'PRO KOHO',
    title: 'Nestavím „web“. Stavím to, co váš podnik potřebuje.',
    items: [
      {
        title: 'Restaurace a kavárny',
        text: 'Denní menu z mobilu, online rezervace stolů a vlastní objednávky bez provize.',
      },
      {
        title: 'Řemeslníci',
        text: 'Fotky hotových zakázek, poptávkový formulář a přehled poptávek na jednom místě.',
      },
      {
        title: 'Salony a kosmetika',
        text: 'Online objednávání termínů a SMS připomínky, abyste nemuseli zvedat telefon při práci.',
      },
      {
        title: 'Služby a ordinace',
        text: 'Ceník, otevírací doba a kontakt, které si sami aktualizujete. Jednoduše a rychle.',
      },
    ],
  },
  features: {
    eyebrow: 'CO WEB UMÍ',
    title: 'Méně telefonování, víc času na práci',
    text: 'Každý web stojí na mém vlastním systému. Nic nedokupujete, nic nepronajímáte.',
    items: [
      {
        title: 'Úpravy z mobilu',
        text: 'Menu, ceník, fotky nebo otevírací dobu změníte sami za minutu. Bez volání programátorovi.',
      },
      {
        title: 'Rezervace a objednávky',
        text: 'Zákazník si vybere termín sám, vám přijde upozornění. Žádné provize třetím stranám.',
      },
      {
        title: 'Automatické připomínky',
        text: 'Den předem odejde SMS nebo e-mail. Méně lidí, kteří nedorazí.',
      },
      {
        title: 'Poptávky a kontakty',
        text: 'Všechny poptávky a zákazníci na jednom místě, se stavem a poznámkami.',
      },
    ],
  },
  cms: {
    eyebrow: 'VLASTNÍ ADMINISTRACE',
    title: 'Jedna administrace na všechno',
    text: 'Obsah webu, rezervace, poptávky i statistiky. Systém Web Pulse vyvíjím sám, takže ho přizpůsobím vašemu provozu a neplatíte za něj licenci.',
    benefits: [
      'Česky, srozumitelně, i v tmavém režimu',
      'Více poboček nebo webů pod jedním účtem',
      'Zaškolení při předání v ceně',
    ],
    imageAlt: 'Ukázka administrace Web Pulse',
  },
  process: {
    eyebrow: 'JAK TO PROBÍHÁ',
    title: 'Nejdřív uvidíte web. Pak se rozhodnete.',
    steps: [
      {
        title: 'Ukázka zdarma do 3 dnů',
        text: 'Krátký hovor o vašem podniku a připravím, jak by váš web mohl vypadat. Nezávazně.',
      },
      {
        title: 'Spuštění do 2 týdnů',
        text: 'Doladíme texty a fotky, web spustím a ukážu vám, jak si ho upravovat.',
      },
      {
        title: 'Starám se dál',
        text: 'Zálohy, aktualizace a drobné úpravy. Když něco potřebujete, voláte rovnou mně.',
      },
    ],
  },
  pricing: {
    eyebrow: 'CENÍK',
    title: 'Jasné ceny, žádné provize',
    plans: [
      {
        title: 'Web pro podnik',
        price: 'od 15 000 Kč',
        priceSuffix: '',
        text: 'Prezentace do 5 stránek s administrací. Ideální pro živnostníky a menší provozy.',
        features: ['Návrh i realizace', 'Úpravy z mobilu', 'Hotovo do 2 týdnů'],
        cta: 'Chci ukázku',
      },
      {
        title: 'Web s rezervacemi',
        price: 'od 60 000 Kč',
        priceSuffix: '',
        text: 'Vše z webu pro podnik plus online rezervace nebo objednávky a připomínky.',
        features: [
          'Rezervace a objednávky',
          'SMS a e-mailové připomínky',
          '3 měsíce podpory zdarma',
        ],
        cta: 'Chci ukázku',
        badge: 'Nejčastější volba',
      },
      {
        title: 'Správa webu',
        price: 'od 3 500 Kč',
        priceSuffix: '/ měsíc',
        text: 'Průběžná péče o váš web, ať ho stavěl kdokoli.',
        features: ['Zálohy a aktualizace', 'Drobné úpravy v ceně', 'Výpověď kdykoli'],
        cta: 'Poptat správu',
      },
    ],
  },
  about: {
    eyebrow: 'O MNĚ',
    title: 'Martin Hanzl. Jeden člověk, plná odpovědnost.',
    text: 'Weby dělám přes 5 let, začínal jsem v agentuře. Dnes pomáhám malým podnikům v Praze. Voláte přímo mně, ne obchodníkovi, a já vím, jak váš web funguje do posledního řádku.',
    stats: [
      { value: '5+', label: 'let praxe' },
      { value: '60+', label: 'dokončených projektů' },
      { value: '48 h', label: 'odpověď na poptávku' },
    ],
  },
  contact: {
    title: 'Chcete vidět, jak by mohl vypadat váš web?',
    text: 'Nechte mi číslo. Ozvu se do 48 hodin a do 3 dnů vám pošlu ukázku zdarma.',
    successTitle: 'Děkuji, ozvu se!',
    successText: 'Do 48 hodin vám zavolám a domluvíme se na ukázce.',
    name: 'Jméno',
    namePlaceholder: 'Jana Nováková',
    phone: 'Telefon',
    phonePlaceholder: '+420 …',
    email: 'E‑mail',
    emailPlaceholder: 'vas@email.cz',
    business: 'Název podniku nebo odkaz na Google',
    businessPlaceholder: 'Restaurace U Lípy',
    message: 'Co by vám web měl ušetřit?',
    messagePlaceholder: 'Např. telefonování kvůli rezervacím',
    submit: 'Chci ukázku zdarma',
    sending: 'Odesílám…',
    privacy: 'Žádný spam. Údaje použiju jen k odpovědi na poptávku.',
    businessPrefix: 'Podnik',
    errorTitle: 'Chyba',
    errorText: 'Poptávku se nepodařilo odeslat. Zkuste to prosím znovu, nebo mi zavolejte.',
  },
  footer: {
    company: '© 2026 Martin Hanzl · Web Pulse · IČO 11634031 · Praha',
    links: [
      { label: 'Pro koho', to: '#obory' },
      { label: 'Ceník', to: '#cenik' },
      { label: 'Kontakt', to: '#kontakt' },
    ],
  },
};

export default cs;
