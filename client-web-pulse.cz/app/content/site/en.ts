import type { SiteCopy } from './types';

const en: SiteCopy = {
  meta: {
    title: 'Websites for restaurants, tradespeople and salons',
    description:
      'Websites for small businesses. Bookings, daily menus, orders and enquiries in one place — update them from your phone, the rest runs itself. No commission, no agency.',
    ogLocale: 'en_GB',
  },
  nav: {
    links: [
      { label: 'Who it’s for', to: '#obory' },
      { label: 'Features', to: '#funkce' },
      { label: 'Pricing', to: '#cenik' },
      { label: 'About me', to: '#o-mne' },
    ],
    cta: 'Get a free preview',
    mainMenu: 'Main menu',
    openMenu: 'Open menu',
    closeMenu: 'Close menu',
    language: 'Language',
  },
  hero: {
    badge: 'Websites for restaurants, tradespeople and salons',
    title: 'A website that answers the phone for you.',
    text: 'Bookings, daily menus, orders and enquiries in one place. Change them from your phone in a minute — the rest runs itself. No Deliveroo, no commission and no agency.',
    cta: 'Get your free preview',
    secondary: 'See the features',
    stats: [
      { value: '3 days', label: 'to your preview' },
      { value: '2 weeks', label: 'to launch' },
      { value: '£0', label: 'licences and commission' },
    ],
    mock: {
      domain: 'your-restaurant.co.uk',
      label: 'TODAY’S MENU',
      title: 'Lunch menu',
      menu: [
        { name: 'Beef broth with noodles', price: '£4.50' },
        { name: 'Braised beef in cream sauce', price: '£14.90' },
        { name: 'Fried cheese with chips', price: '£12.50' },
      ],
      book: 'Book a table',
      admin: 'ADMIN',
      edit: 'Edit menu',
      editItem: 'Braised beef in cream sauce',
      editPrice: '£14.90',
      add: '+ Add a dish',
      save: 'Save and publish',
      notification: 'New booking: 4 people, 7 pm',
    },
  },
  services: {
    eyebrow: 'WHO IT’S FOR',
    title: 'I don’t just build “a website”. I build what your business needs.',
    items: [
      {
        title: 'Restaurants and cafés',
        text: 'Daily menu from your phone, online table bookings and your own commission-free orders.',
      },
      {
        title: 'Tradespeople',
        text: 'Photos of finished jobs, an enquiry form and all your enquiries in one place.',
      },
      {
        title: 'Salons and beauty',
        text: 'Online appointment booking and SMS reminders, so you don’t have to answer the phone mid-treatment.',
      },
      {
        title: 'Services and clinics',
        text: 'Prices, opening hours and contact details you update yourself. Quick and simple.',
      },
    ],
  },
  features: {
    eyebrow: 'FEATURES',
    title: 'Less time on the phone, more time for your work',
    text: 'Every website runs on my own system. Nothing extra to buy, nothing to rent.',
    items: [
      {
        title: 'Edit from your phone',
        text: 'Change the menu, prices, photos or opening hours yourself in a minute. No need to call a developer.',
      },
      {
        title: 'Bookings and orders',
        text: 'Customers pick a time themselves and you get a notification. No commission to third parties.',
      },
      {
        title: 'Automatic reminders',
        text: 'An SMS or email goes out the day before. Fewer no-shows.',
      },
      {
        title: 'Enquiries and contacts',
        text: 'Every enquiry and customer in one place, with status and notes.',
      },
    ],
  },
  cms: {
    eyebrow: 'MY OWN ADMIN SYSTEM',
    title: 'One admin panel for everything',
    text: 'Website content, bookings, enquiries and statistics. I develop the Web Pulse system myself, so I can tailor it to how your business works — and you pay no licence fee.',
    benefits: [
      'Clear and easy to use, with dark mode too',
      'Several locations or websites under one account',
      'Training at handover included',
    ],
    imageAlt: 'Preview of the Web Pulse admin panel',
  },
  process: {
    eyebrow: 'HOW IT WORKS',
    title: 'See your website first. Then decide.',
    steps: [
      {
        title: 'Free preview within 3 days',
        text: 'A short call about your business, then I’ll show you how your website could look. No obligation.',
      },
      {
        title: 'Live within 2 weeks',
        text: 'We fine-tune the copy and photos, I launch the site and show you how to edit it.',
      },
      {
        title: 'Ongoing care',
        text: 'Backups, updates and small changes. Whenever you need something, you call me directly.',
      },
    ],
  },
  pricing: {
    eyebrow: 'PRICING',
    title: 'Clear prices, no commission',
    note: 'Prices are in Czech koruna (CZK).',
    plans: [
      {
        title: 'Business website',
        price: 'from CZK 15,000',
        priceSuffix: '',
        text: 'A site of up to 5 pages with an admin panel. Ideal for sole traders and smaller businesses.',
        features: ['Design and build', 'Edit from your phone', 'Ready within 2 weeks'],
        cta: 'Get a preview',
      },
      {
        title: 'Website with bookings',
        price: 'from CZK 60,000',
        priceSuffix: '',
        text: 'Everything in the business website plus online bookings or orders and reminders.',
        features: ['Bookings and orders', 'SMS and email reminders', '3 months of free support'],
        cta: 'Get a preview',
        badge: 'Most popular',
      },
      {
        title: 'Website care',
        price: 'from CZK 3,500',
        priceSuffix: '/ month',
        text: 'Ongoing care for your website, whoever built it.',
        features: ['Backups and updates', 'Small changes included', 'Cancel any time'],
        cta: 'Ask about care',
      },
    ],
  },
  about: {
    eyebrow: 'ABOUT ME',
    title: 'Martin Hanzl. One person, full responsibility.',
    text: 'I’ve been building websites for over 5 years and started out at an agency. I’m based in Prague and also work remotely. You call me directly, not a salesperson — and I know how your website works down to the last line.',
    stats: [
      { value: '5+', label: 'years of experience' },
      { value: '60+', label: 'completed projects' },
      { value: '48 h', label: 'reply to enquiries' },
    ],
  },
  contact: {
    title: 'Want to see how your website could look?',
    text: 'Leave me your number. I’ll get back to you within 48 hours and send you a free preview within 3 days.',
    successTitle: 'Thank you, I’ll be in touch!',
    successText: 'I’ll call you within 48 hours to arrange your preview.',
    name: 'Name',
    namePlaceholder: 'Jane Smith',
    phone: 'Phone',
    phonePlaceholder: '+44 …',
    email: 'Email',
    emailPlaceholder: 'you@email.co.uk',
    business: 'Business name or Google Maps link',
    businessPlaceholder: 'The Linden Tree Bistro',
    message: 'What should your website save you?',
    messagePlaceholder: 'E.g. phone calls about bookings',
    submit: 'Get a free preview',
    sending: 'Sending…',
    privacy: 'No spam. I’ll only use your details to reply to your enquiry.',
    businessPrefix: 'Business',
    errorTitle: 'Error',
    errorText: 'Your enquiry couldn’t be sent. Please try again or give me a call.',
  },
  footer: {
    company: '© 2026 Martin Hanzl · Web Pulse · Company ID (IČO) 11634031 · Prague',
    links: [
      { label: 'Who it’s for', to: '#obory' },
      { label: 'Pricing', to: '#cenik' },
      { label: 'Contact', to: '#kontakt' },
    ],
  },
};

export default en;
