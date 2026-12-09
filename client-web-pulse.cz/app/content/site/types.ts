// Texty úvodní stránky web-pulse.cz v jednotlivých jazycích.
// Marketingové texty jsou tady (a ne v i18n zprávách), protože obsahují
// pole, odkazy a znaky jako @ nebo |, které by vue-i18n bral jako syntaxi.
export interface SiteCopy {
  meta: { title: string; description: string; ogLocale: string };
  nav: {
    links: { label: string; to: string }[];
    cta: string;
    mainMenu: string;
    openMenu: string;
    closeMenu: string;
    language: string;
  };
  hero: {
    badge: string;
    title: string;
    text: string;
    cta: string;
    secondary: string;
    stats: { value: string; label: string }[];
    mock: {
      domain: string;
      label: string;
      title: string;
      menu: { name: string; price: string }[];
      book: string;
      admin: string;
      edit: string;
      editItem: string;
      editPrice: string;
      add: string;
      save: string;
      notification: string;
    };
  };
  services: {
    eyebrow: string;
    title: string;
    items: { title: string; text: string }[];
  };
  features: {
    eyebrow: string;
    title: string;
    text: string;
    items: { title: string; text: string }[];
  };
  cms: {
    eyebrow: string;
    title: string;
    text: string;
    benefits: string[];
    imageAlt: string;
  };
  process: {
    eyebrow: string;
    title: string;
    steps: { title: string; text: string }[];
  };
  pricing: {
    eyebrow: string;
    title: string;
    note?: string;
    plans: {
      title: string;
      price: string;
      priceSuffix: string;
      text: string;
      features: string[];
      cta: string;
      badge?: string;
    }[];
  };
  about: {
    eyebrow: string;
    title: string;
    text: string;
    stats: { value: string; label: string }[];
  };
  contact: {
    title: string;
    text: string;
    successTitle: string;
    successText: string;
    name: string;
    namePlaceholder: string;
    phone: string;
    phonePlaceholder: string;
    email: string;
    emailPlaceholder: string;
    business: string;
    businessPlaceholder: string;
    message: string;
    messagePlaceholder: string;
    submit: string;
    sending: string;
    privacy: string;
    businessPrefix: string;
    errorTitle: string;
    errorText: string;
  };
  footer: {
    company: string;
    links: { label: string; to: string }[];
  };
}
