import type { SiteCopy } from './types';

const de: SiteCopy = {
  meta: {
    title: 'Websites für Restaurants, Handwerker und Salons',
    description:
      'Websites für kleine Betriebe. Reservierungen, Tagesmenü, Bestellungen und Anfragen an einem Ort — Sie ändern alles per Handy, der Rest läuft von selbst. Ohne Provision, ohne Agentur.',
    ogLocale: 'de_DE',
  },
  nav: {
    links: [
      { label: 'Für wen', to: '#obory' },
      { label: 'Funktionen', to: '#funkce' },
      { label: 'Preise', to: '#cenik' },
      { label: 'Über mich', to: '#o-mne' },
    ],
    cta: 'Kostenlose Vorschau',
    mainMenu: 'Hauptmenü',
    openMenu: 'Menü öffnen',
    closeMenu: 'Menü schließen',
    language: 'Sprache',
  },
  hero: {
    badge: 'Websites für Restaurants, Handwerker und Salons',
    title: 'Eine Website, die für Sie ans Telefon geht.',
    text: 'Reservierungen, Tagesmenü, Bestellungen und Anfragen an einem Ort. Sie ändern alles in einer Minute per Handy, der Rest läuft von selbst. Ohne Lieferando, ohne Provision und ohne Agentur.',
    cta: 'Kostenlose Vorschau anfordern',
    secondary: 'Funktionen ansehen',
    stats: [
      { value: '3 Tage', label: 'bis zu Ihrer Vorschau' },
      { value: '2 Wochen', label: 'bis zum Start' },
      { value: '0 €', label: 'Lizenz und Provision' },
    ],
    mock: {
      domain: 'ihr-restaurant.de',
      label: 'TAGESMENÜ',
      title: 'Mittagsmenü',
      menu: [
        { name: 'Rinderbrühe mit Nudeln', price: '4,50 €' },
        { name: 'Lendenbraten mit Knödel', price: '14,90 €' },
        { name: 'Gebackener Käse mit Pommes', price: '12,50 €' },
      ],
      book: 'Tisch reservieren',
      admin: 'VERWALTUNG',
      edit: 'Menü bearbeiten',
      editItem: 'Lendenbraten in Rahmsoße',
      editPrice: '14,90 €',
      add: '+ Gericht hinzufügen',
      save: 'Speichern und veröffentlichen',
      notification: 'Neue Reservierung: 4 Personen, 19:00',
    },
  },
  services: {
    eyebrow: 'FÜR WEN',
    title: 'Ich baue nicht einfach „eine Website“. Ich baue, was Ihr Betrieb braucht.',
    items: [
      {
        title: 'Restaurants und Cafés',
        text: 'Tagesmenü per Handy, Online-Tischreservierung und eigene Bestellungen ohne Provision.',
      },
      {
        title: 'Handwerker',
        text: 'Fotos fertiger Aufträge, ein Anfrageformular und alle Anfragen an einem Ort.',
      },
      {
        title: 'Salons und Kosmetik',
        text: 'Online-Terminbuchung und SMS-Erinnerungen, damit Sie bei der Arbeit nicht ans Telefon müssen.',
      },
      {
        title: 'Dienstleister und Praxen',
        text: 'Preise, Öffnungszeiten und Kontakt, die Sie selbst aktualisieren. Schnell und einfach.',
      },
    ],
  },
  features: {
    eyebrow: 'FUNKTIONEN',
    title: 'Weniger telefonieren, mehr Zeit für die Arbeit',
    text: 'Jede Website läuft auf meinem eigenen System. Nichts dazukaufen, nichts mieten.',
    items: [
      {
        title: 'Bearbeiten per Handy',
        text: 'Menü, Preise, Fotos oder Öffnungszeiten ändern Sie in einer Minute selbst. Ohne Anruf beim Programmierer.',
      },
      {
        title: 'Reservierungen und Bestellungen',
        text: 'Kunden wählen den Termin selbst, Sie bekommen eine Benachrichtigung. Keine Provision an Dritte.',
      },
      {
        title: 'Automatische Erinnerungen',
        text: 'Am Vortag geht eine SMS oder E-Mail raus. Weniger Gäste, die nicht erscheinen.',
      },
      {
        title: 'Anfragen und Kontakte',
        text: 'Alle Anfragen und Kunden an einem Ort, mit Status und Notizen.',
      },
    ],
  },
  cms: {
    eyebrow: 'EIGENE VERWALTUNG',
    title: 'Eine Verwaltung für alles',
    text: 'Website-Inhalte, Reservierungen, Anfragen und Statistiken. Das System Web Pulse entwickle ich selbst — deshalb passe ich es an Ihren Betrieb an, und Sie zahlen keine Lizenz.',
    benefits: [
      'Übersichtlich und verständlich, auch im Dunkelmodus',
      'Mehrere Standorte oder Websites unter einem Konto',
      'Einweisung bei der Übergabe inklusive',
    ],
    imageAlt: 'Vorschau der Web-Pulse-Verwaltung',
  },
  process: {
    eyebrow: 'SO LÄUFT ES AB',
    title: 'Erst sehen Sie die Website. Dann entscheiden Sie.',
    steps: [
      {
        title: 'Kostenlose Vorschau in 3 Tagen',
        text: 'Ein kurzes Gespräch über Ihren Betrieb, dann zeige ich Ihnen, wie Ihre Website aussehen könnte. Unverbindlich.',
      },
      {
        title: 'Online in 2 Wochen',
        text: 'Wir stimmen Texte und Fotos ab, ich schalte die Website live und zeige Ihnen, wie Sie sie bearbeiten.',
      },
      {
        title: 'Betreuung danach',
        text: 'Backups, Updates und kleine Änderungen. Wenn Sie etwas brauchen, rufen Sie direkt mich an.',
      },
    ],
  },
  pricing: {
    eyebrow: 'PREISE',
    title: 'Klare Preise, keine Provision',
    note: 'Die Preise sind in tschechischen Kronen (CZK) angegeben.',
    plans: [
      {
        title: 'Website für Ihren Betrieb',
        price: 'ab 15.000 CZK',
        priceSuffix: '',
        text: 'Auftritt mit bis zu 5 Seiten und Verwaltung. Ideal für Selbstständige und kleinere Betriebe.',
        features: ['Konzept und Umsetzung', 'Bearbeiten per Handy', 'Fertig in 2 Wochen'],
        cta: 'Vorschau anfordern',
      },
      {
        title: 'Website mit Reservierungen',
        price: 'ab 60.000 CZK',
        priceSuffix: '',
        text: 'Alles aus der Website für Ihren Betrieb plus Online-Reservierungen oder Bestellungen und Erinnerungen.',
        features: [
          'Reservierungen und Bestellungen',
          'SMS- und E-Mail-Erinnerungen',
          '3 Monate kostenloser Support',
        ],
        cta: 'Vorschau anfordern',
        badge: 'Am häufigsten gewählt',
      },
      {
        title: 'Website-Betreuung',
        price: 'ab 3.500 CZK',
        priceSuffix: '/ Monat',
        text: 'Laufende Pflege Ihrer Website, egal wer sie gebaut hat.',
        features: ['Backups und Updates', 'Kleine Änderungen inklusive', 'Jederzeit kündbar'],
        cta: 'Betreuung anfragen',
      },
    ],
  },
  about: {
    eyebrow: 'ÜBER MICH',
    title: 'Martin Hanzl. Eine Person, volle Verantwortung.',
    text: 'Ich baue seit über 5 Jahren Websites und habe in einer Agentur angefangen. Ich sitze in Prag und arbeite auch remote. Sie sprechen direkt mit mir, nicht mit einem Vertriebler — und ich kenne Ihre Website bis zur letzten Zeile.',
    stats: [
      { value: '5+', label: 'Jahre Erfahrung' },
      { value: '60+', label: 'abgeschlossene Projekte' },
      { value: '48 h', label: 'Antwort auf Anfragen' },
    ],
  },
  contact: {
    title: 'Möchten Sie sehen, wie Ihre Website aussehen könnte?',
    text: 'Hinterlassen Sie mir Ihre Nummer. Ich melde mich innerhalb von 48 Stunden und schicke Ihnen in 3 Tagen eine kostenlose Vorschau.',
    successTitle: 'Danke, ich melde mich!',
    successText: 'Ich rufe Sie innerhalb von 48 Stunden an, um die Vorschau zu besprechen.',
    name: 'Name',
    namePlaceholder: 'Anna Müller',
    phone: 'Telefon',
    phonePlaceholder: '+49 …',
    email: 'E‑Mail',
    emailPlaceholder: 'ihre@email.de',
    business: 'Name des Betriebs oder Google-Maps-Link',
    businessPlaceholder: 'Restaurant Zur Linde',
    message: 'Was soll Ihnen die Website ersparen?',
    messagePlaceholder: 'Z. B. Telefonate wegen Reservierungen',
    submit: 'Kostenlose Vorschau anfordern',
    sending: 'Wird gesendet…',
    privacy: 'Kein Spam. Ich nutze Ihre Daten nur, um auf Ihre Anfrage zu antworten.',
    businessPrefix: 'Betrieb',
    errorTitle: 'Fehler',
    errorText:
      'Die Anfrage konnte nicht gesendet werden. Bitte versuchen Sie es erneut oder rufen Sie mich an.',
  },
  footer: {
    company: '© 2026 Martin Hanzl · Web Pulse · IČO 11634031 · Prag, Tschechien',
    links: [
      { label: 'Für wen', to: '#obory' },
      { label: 'Preise', to: '#cenik' },
      { label: 'Kontakt', to: '#kontakt' },
    ],
  },
};

export default de;
